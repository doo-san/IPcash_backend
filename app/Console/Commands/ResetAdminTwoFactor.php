<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

// Secours pour un membre du staff qui a perdu son téléphone : efface sa
// double authentification, qu'il reconfigurera à sa prochaine connexion.
class ResetAdminTwoFactor extends Command
{
    protected $signature = 'admin:reset-two-factor {email}';

    protected $description = 'Réinitialise la double authentification d\'un compte du back-office';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if ($user === null) {
            $this->error('Aucun compte avec cet email.');

            return self::FAILURE;
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->info("Double authentification réinitialisée pour {$user->email}.");

        return self::SUCCESS;
    }
}
