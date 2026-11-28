<?php

namespace App\Console\Commands;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Prépare le serveur de démonstration (staging) remis au LIF-BCEAO :
 * trois clients fictifs couvrant les parcours à montrer, et un accès
 * back-office en lecture pour l'évaluateur.
 *
 * Jamais en production : ces comptes ont un code secret connu et un
 * historique fabriqué. Les pièces d'identité sont des images « SPECIMEN »
 * générées ici, sans aucune donnée réelle.
 */
class SeedDemoData extends Command
{
    protected $signature = 'demo:seed {--support-email= : Crée un accès back-office « support » pour l\'évaluateur}';

    protected $description = 'Crée les clients de démonstration (hors production uniquement)';

    public const PIN = '135790';

    /** @var array<string, array{first_name: string, last_name: string}> */
    public const CLIENTS = [
        '+221700000001' => ['first_name' => 'Awa', 'last_name' => 'Diop'],
        '+221700000002' => ['first_name' => 'Moussa', 'last_name' => 'Ndiaye'],
        '+221700000003' => ['first_name' => 'Fatou', 'last_name' => 'Sarr'],
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusé : les données de démonstration ne sont jamais créées en production (APP_ENV=production).');

            return self::FAILURE;
        }

        $existing = Account::whereIn('phone_number', array_keys(self::CLIENTS))->pluck('phone_number');
        if ($existing->isNotEmpty()) {
            $this->warn('Clients de démonstration déjà présents ('.$existing->implode(', ').') : rien n\'a été modifié.');
        } else {
            DB::transaction(fn () => $this->seedClients());
            $this->info('Clients de démonstration créés.');
        }

        $this->table(
            ['Téléphone', 'Client', 'Situation'],
            [
                ['+221700000001', 'Awa Diop', 'KYC vérifié, solde, poche « Loyer », historique'],
                ['+221700000002', 'Moussa Ndiaye', 'KYC vérifié, demande de passage au palier 2'],
                ['+221700000003', 'Fatou Sarr', 'Dossier KYC en attente de validation'],
            ],
        );
        $this->line('Code secret des trois clients : '.self::PIN);

        if ($email = $this->option('support-email')) {
            $this->seedSupportUser($email);
        }

        return self::SUCCESS;
    }

    private function seedClients(): void
    {
        $awa = $this->client('+221700000001', 'verified');
        $moussa = $this->client('+221700000002', 'verified');
        $fatou = $this->client('+221700000003', 'pending');

        // Awa : dépôt, transfert à Moussa, versement en poche.
        $this->record($awa, TransactionType::CashIn, 150000, 'Dépôt Wave', daysAgo: 12);
        $this->transfer($awa, $moussa, 25000, 'Participation tontine', daysAgo: 9);
        $pocket = $awa->pockets()->create(['name' => 'Loyer', 'balance_xof' => 0]);
        $awa->decrement('balance_xof', 30000);
        $pocket->increment('balance_xof', 30000);
        $awa->transactions()->forceCreate([
            'pocket_id' => $pocket->id,
            'type' => TransactionType::PocketTransferIn,
            'status' => 'completed',
            'amount_xof' => 30000,
            'reference' => 'DEMO-'.strtoupper(Str::random(8)),
            'main_balance_after_xof' => $awa->balance_xof,
            'pocket_balance_after_xof' => $pocket->balance_xof,
            'pocket_name' => $pocket->name,
            'created_at' => now()->subDays(5),
        ]);

        // Moussa : un dépôt et une demande de déplafonnement à traiter.
        $this->record($moussa, TransactionType::CashIn, 60000, 'Dépôt Orange Money', daysAgo: 7);
        $moussa->forceFill([
            'limit_upgrade_requested_tier' => 2,
            'limit_upgrade_requested_at' => now()->subDays(2),
        ])->save();

        // Fatou : dossier KYC soumis, à valider en direct pendant la démo.
        $fatou->kycDocuments()->create([
            'document_type' => 'nationalId',
            'front_path' => $this->specimen($fatou, 'recto', 'CARTE D IDENTITE - RECTO'),
            'back_path' => $this->specimen($fatou, 'verso', 'CARTE D IDENTITE - VERSO'),
            'selfie_path' => $this->specimen($fatou, 'selfie', 'SELFIE'),
            'has_client_side_anomaly' => false,
            'status' => 'pending',
            'submitted_at' => now()->subHours(3),
        ]);
    }

    private function client(string $phone, string $kycStatus): Account
    {
        $account = Account::create(['phone_number' => $phone] + self::CLIENTS[$phone]);
        $account->forceFill([
            'kyc_status' => $kycStatus,
            'pin_hash' => Hash::make(self::PIN),
            'limit_tier' => 1,
        ])->save();

        return $account;
    }

    private function record(Account $account, TransactionType $type, int $amountXof, string $note, int $daysAgo): void
    {
        $account->increment('balance_xof', $amountXof);
        $account->transactions()->forceCreate([
            'type' => $type,
            'status' => 'completed',
            'amount_xof' => $amountXof,
            'fee_xof' => 0,
            'note' => $note,
            'reference' => 'DEMO-'.strtoupper(Str::random(8)),
            'created_at' => now()->subDays($daysAgo),
        ]);
    }

    private function transfer(Account $from, Account $to, int $amountXof, string $note, int $daysAgo): void
    {
        $reference = 'DEMO-'.strtoupper(Str::random(8));
        $from->decrement('balance_xof', $amountXof);
        $to->increment('balance_xof', $amountXof);

        $from->transactions()->forceCreate([
            'type' => TransactionType::TransferOut,
            'status' => 'completed',
            'amount_xof' => -$amountXof,
            'fee_xof' => 0,
            'counterparty_name' => $to->fullName(),
            'counterparty_phone_number' => $to->phone_number,
            'note' => $note,
            'reference' => $reference,
            'created_at' => now()->subDays($daysAgo),
        ]);
        $to->transactions()->forceCreate([
            'type' => TransactionType::TransferIn,
            'status' => 'completed',
            'amount_xof' => $amountXof,
            'counterparty_name' => $from->fullName(),
            'counterparty_phone_number' => $from->phone_number,
            'note' => $note,
            'reference' => "{$reference}-R",
            'created_at' => now()->subDays($daysAgo),
        ]);
    }

    // Image neutre marquée SPECIMEN : aucune vraie pièce d'identité
    // n'est jamais versée sur le serveur de démonstration.
    private function specimen(Account $account, string $side, string $label): string
    {
        $image = imagecreatetruecolor(860, 540);
        imagefill($image, 0, 0, imagecolorallocate($image, 236, 240, 238));
        $ink = imagecolorallocate($image, 60, 72, 66);
        $accent = imagecolorallocate($image, 0, 102, 58);
        imagerectangle($image, 20, 20, 839, 519, $accent);
        imagestring($image, 5, 60, 70, $label, $ink);
        imagestring($image, 5, 60, 120, 'IPCASH - DOCUMENT DE DEMONSTRATION', $ink);
        imagestring($image, 5, 60, 170, 'Titulaire fictif : '.$account->first_name.' '.$account->last_name, $ink);
        imagestring($image, 5, 60, 440, 'SPECIMEN - SANS VALEUR', $accent);

        ob_start();
        imagejpeg($image, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($image);

        $path = "demo/{$account->id}/{$side}.jpg";
        Storage::disk('kyc')->put($path, $bytes);

        return $path;
    }

    private function seedSupportUser(string $email): void
    {
        if (User::where('email', $email)->exists()) {
            $this->warn("L'accès {$email} existe déjà : mot de passe inchangé.");

            return;
        }

        $password = Str::password(16);
        $user = User::create(['name' => 'Évaluateur LIF-BCEAO', 'email' => $email, 'password' => $password]);
        $user->assignRole(Role::findOrCreate('support'));

        $this->info("Accès back-office créé pour {$email} (rôle support, consultation sans décision).");
        $this->line("Mot de passe, affiché une seule fois : {$password}");
        $this->line('La double authentification sera demandée à la première connexion.');
    }
}
