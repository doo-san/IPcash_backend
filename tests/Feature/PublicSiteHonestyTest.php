<?php

namespace Tests\Feature;

use App\Models\LegalPage;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Le site public ne promet que ce qui existe : statut du service affiché,
// badges des magasins non cliquables tant que l'app n'est pas publiée,
// aucun lien vers le back-office, aucune mention inventée, et les règles de
// design du site (pas d'emoji ni de tiret long dans le texte).
class PublicSiteHonestyTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['/', '/fonctionnalites', '/securite', '/a-propos', '/contact', '/mentions-legales'];

    private function set(string $key, string $value): void
    {
        SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public function test_the_faq_and_the_legal_notice_say_the_service_is_not_open_yet(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('IPCash est-il déjà disponible ?')
            ->assertSee("n'est pas encore ouvert au public", false);

        $this->get('/mentions-legales')
            ->assertOk()
            ->assertSee("candidat au Laboratoire d'innovation financière de la BCEAO")
            ->assertSee('pas encore ouvert au public');
    }

    public function test_no_page_links_customers_to_the_staff_back_office(): void
    {
        foreach (self::PAGES as $page) {
            $this->get($page)->assertDontSee('href="/admin"', false)->assertDontSee('Se connecter');
        }
    }

    public function test_store_badges_say_soon_until_a_store_link_is_set(): void
    {
        $this->get('/')
            ->assertSee('Bientôt sur')
            ->assertDontSee('Disponible sur')
            ->assertDontSee('Télécharger dans');

        $this->set('store_google_play', 'https://play.google.com/store/apps/details?id=sn.interprest.ipcash');

        $this->get('/')
            ->assertSee('href="https://play.google.com/store/apps/details?id=sn.interprest.ipcash"', false)
            ->assertSee('Disponible sur');
    }

    public function test_operator_logos_are_captioned_as_planned_and_mixx_is_not_shown(): void
    {
        $this->get('/')
            ->assertSee('Opérateurs mobile money prévus')
            ->assertDontSee('alt="Mixx by Yas"', false)
            ->assertDontSee('sont pris en charge pour les dépôts');
    }

    public function test_pages_follow_the_site_copy_rules(): void
    {
        foreach (self::PAGES as $page) {
            $html = $this->get($page)->getContent();
            $text = strip_tags(preg_replace('/<(script|style)\b.*?<\/\1>/s', '', $html));

            $this->assertStringNotContainsString('—', $text, "Tiret long sur {$page}");
            $this->assertStringNotContainsString('–', $text, "Tiret moyen sur {$page}");
            $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}]/u', $text, "Emoji sur {$page}");
            $this->assertStringNotContainsStringIgnoringCase('néobanque', $text, "« néobanque » sur {$page}");
            $this->assertStringNotContainsStringIgnoringCase('super-app', $text, "« super-app » sur {$page}");
        }
    }

    public function test_the_legal_notice_flags_missing_company_details_instead_of_inventing_them(): void
    {
        $this->get('/mentions-legales')
            ->assertOk()
            ->assertSee('INTERPREST SARL')
            ->assertSee('RCCM')
            ->assertSee("Communiqué avant l'ouverture du service");

        $this->set('company_rccm', 'SN-DKR-2026-B-00000');

        $this->get('/mentions-legales')->assertSee('SN-DKR-2026-B-00000');
    }

    public function test_privacy_and_terms_are_drafted_not_placeholders(): void
    {
        foreach (['confidentialite', 'conditions-utilisation'] as $slug) {
            $content = LegalPage::where('slug', $slug)->value('content');

            $this->assertStringNotContainsString('sera communiqué avant le lancement', $content);
            $this->get("/legal/{$slug}")->assertOk()->assertSee('Version provisoire');
        }
    }

    public function test_the_contact_form_explains_errors_in_french_and_marks_the_field(): void
    {
        $this->from('/contact')->post('/contact', ['name' => '', 'email' => 'pas-un-email', 'subject' => 'x', 'message' => 'x'])
            ->assertRedirect('/contact');

        $this->get('/contact')
            ->assertSee('Ce champ est obligatoire.')
            ->assertSee("Cette adresse e-mail n'est pas valide")
            ->assertSee('aria-invalid="true" aria-describedby="name-error"', false)
            ->assertSee('politique de confidentialité');
    }

    public function test_the_contact_page_shows_direct_channels_only_when_set(): void
    {
        $this->get('/contact')->assertDontSee('Nous joindre directement');

        $this->set('contact_email', 'contact@exemple.sn');

        $this->get('/contact')
            ->assertSee('Nous joindre directement')
            ->assertSee('href="mailto:contact@exemple.sn"', false);
    }
}
