<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Remplace le texte d'attente des pages « Confidentialité » et « Conditions
// d'utilisation » par une version provisoire fidèle au produit. Ne touche
// qu'aux pages encore au texte d'attente : une page déjà rédigée dans
// l'admin (Pages légales) n'est jamais écrasée. Textes à faire valider par
// un juriste avant l'ouverture du service.
return new class extends Migration
{
    private const PLACEHOLDER = '%sera communiqué avant le lancement%';

    public function up(): void
    {
        foreach (['confidentialite' => $this->privacy(), 'conditions-utilisation' => $this->terms()] as $slug => $content) {
            DB::table('legal_pages')
                ->where('slug', $slug)
                ->where('content', 'like', self::PLACEHOLDER)
                ->update(['content' => $content, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (['confidentialite' => $this->privacy(), 'conditions-utilisation' => $this->terms()] as $slug => $content) {
            DB::table('legal_pages')
                ->where('slug', $slug)
                ->where('content', $content)
                ->update(['content' => '<p>Le contenu de cette page sera communiqué avant le lancement public d\'IPCash.</p>']);
        }
    }

    private function privacy(): string
    {
        return <<<'HTML'
<p><em>Version provisoire, en cours de validation, applicable à l'ouverture du service.</em></p>
<h2>Qui traite vos données</h2>
<p>Les données personnelles liées à IPCash sont traitées par INTERPREST SARL, éditeur de l'application et de ce site. IPCash est candidat au Laboratoire d'innovation financière de la BCEAO et n'est pas encore ouvert au public.</p>
<h2>Les données que nous collectons</h2>
<ul>
<li><strong>Votre compte :</strong> numéro de téléphone, prénom, nom, adresse e-mail si vous la donnez, langue choisie.</li>
<li><strong>La vérification de votre identité :</strong> photos du recto et du verso de votre pièce d'identité, selfie, et résultat de leur vérification.</li>
<li><strong>Vos opérations :</strong> montants, dates, références, bénéficiaires, soldes de votre compte, de vos poches et de vos sous-comptes en devises.</li>
<li><strong>La sécurité :</strong> votre code secret, conservé uniquement sous forme chiffrée, les appareils connectés à votre compte et le journal des actions de notre équipe sur votre compte.</li>
<li><strong>Vos échanges avec nous :</strong> messages envoyés au support depuis l'application et messages envoyés par le formulaire de contact du site (nom, e-mail, sujet, message).</li>
<li><strong>Les rapports d'erreur techniques :</strong> ils ne contiennent ni code secret, ni numéro de carte, ni numéro de pièce d'identité.</li>
</ul>
<h2>Pourquoi nous les utilisons</h2>
<ul>
<li>Ouvrir et gérer votre compte.</li>
<li>Vérifier votre identité avant tout mouvement d'argent, comme l'exige la réglementation contre le blanchiment de capitaux et le financement du terrorisme.</li>
<li>Exécuter vos opérations et vous en montrer le statut.</li>
<li>Prévenir la fraude et sécuriser votre compte.</li>
<li>Répondre à vos questions et à vos réclamations.</li>
<li>Respecter nos obligations légales et réglementaires.</li>
</ul>
<h2>Qui y a accès</h2>
<ul>
<li>Les membres de notre équipe habilités, chacun selon son rôle ; leurs actions sont journalisées.</li>
<li>Les opérateurs mobile money, lorsque vous faites un dépôt ou un retrait : ils reçoivent le numéro concerné et le montant.</li>
<li>Nos prestataires techniques (hébergement, stockage des fichiers, assistance automatisée du support, suivi des erreurs), tenus à la confidentialité et limités à ce qui est nécessaire à leur mission.</li>
<li>Les autorités habilitées, lorsque la loi l'exige.</li>
</ul>
<p>Nous ne vendons pas vos données.</p>
<h2>Où elles sont hébergées</h2>
<p>Le lieu d'hébergement des données sera précisé ici avant l'ouverture du service. Si certaines données doivent être transférées hors du Sénégal, ce transfert se fera dans les conditions prévues par la loi n° 2008-12 du 25 janvier 2008 sur la protection des données à caractère personnel.</p>
<h2>Combien de temps nous les gardons</h2>
<ul>
<li>Tant que votre compte est ouvert, les données nécessaires à son fonctionnement.</li>
<li>Après la clôture du compte, les données d'identité, les pièces justificatives et l'historique des opérations sont conservés pendant la durée imposée par la réglementation contre le blanchiment de capitaux, puis supprimés.</li>
<li>Les messages envoyés par le formulaire de contact, le temps nécessaire pour traiter votre demande.</li>
</ul>
<h2>Comment nous les protégeons</h2>
<p>Les pièces d'identité sont stockées dans un espace privé et ne s'affichent à notre équipe que par des liens temporaires. Votre code secret n'est jamais conservé en clair. Les accès de notre équipe sont protégés par une double authentification et chaque décision sur un compte est tracée.</p>
<h2>Vos droits</h2>
<p>Vous pouvez demander à accéder à vos données, à les faire corriger, à vous opposer à certains traitements ou à les faire supprimer, dans les limites des obligations de conservation légales. Écrivez-nous depuis la page Contact. Vous pouvez aussi saisir la Commission de Protection des Données Personnelles (CDP) du Sénégal.</p>
HTML;
    }

    private function terms(): string
    {
        return <<<'HTML'
<p><em>Version provisoire, en cours de validation, applicable à l'ouverture du service.</em></p>
<h2>Objet</h2>
<p>Ces conditions encadrent l'utilisation de l'application IPCash, éditée par INTERPREST SARL. IPCash est candidat au Laboratoire d'innovation financière de la BCEAO et n'est pas encore ouvert au public. Les services de paiement ne seront proposés que dans le cadre autorisé par la réglementation de l'UMOA.</p>
<h2>Ouverture du compte</h2>
<p>Le compte s'ouvre avec votre numéro de téléphone, confirmé par un code reçu par SMS, et un code secret à 6 chiffres que vous choisissez. Aucun mouvement d'argent n'est possible avant la vérification de votre identité : photos de votre pièce d'identité et selfie, examinés par notre équipe.</p>
<h2>Votre code secret</h2>
<p>Votre code secret est personnel. Ne le communiquez à personne : IPCash ne vous le demandera jamais, ni par téléphone, ni par message. En cas de perte ou de vol de votre téléphone, bloquez votre compte ou contactez le support sans attendre.</p>
<h2>Vos opérations</h2>
<ul>
<li>Une opération a toujours l'un de ces statuts : en cours, confirmée ou échouée. Elle n'est présentée comme réussie qu'une fois confirmée.</li>
<li>Un délai de réponse dépassé n'est pas un échec : l'opération reste en cours jusqu'à sa confirmation ou son échec.</li>
<li>Une même opération envoyée deux fois, par exemple après une coupure de réseau, n'est débitée qu'une fois.</li>
</ul>
<h2>Frais</h2>
<p>L'ouverture du compte et les dépôts sont gratuits. Les frais éventuels d'une autre opération sont affichés avant que vous la confirmiez.</p>
<h2>Plafonds</h2>
<p>Chaque compte a un solde maximum et un plafond d'opérations par mois, fixés par palier dans la limite de la réglementation de la BCEAO. Les plafonds de votre compte sont visibles dans l'application.</p>
<h2>Services à venir</h2>
<p>Les services présentés comme « bientôt » ne sont pas disponibles. Ils dépendent de partenaires dont les accords ne sont pas conclus, et ne seront ouverts qu'une fois ces accords signés.</p>
<h2>Blocage et clôture</h2>
<p>Vous pouvez clôturer votre compte depuis l'application une fois votre solde vidé. Pour protéger votre compte ou en cas de risque, IPCash peut le bloquer temporairement. Les données conservées après la clôture sont décrites dans la politique de confidentialité.</p>
<h2>Réclamations</h2>
<p>Pour toute réclamation, écrivez-nous depuis l'application ou depuis la page Contact du site.</p>
<h2>Droit applicable</h2>
<p>Ces conditions sont soumises au droit sénégalais.</p>
HTML;
    }
};
