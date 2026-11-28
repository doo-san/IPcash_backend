<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\EnsureAdminTwoFactor;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Columns\IconColumn;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        // Asset CSS simple (pas un thème Filament complet — celui-ci exige
        // Tailwind v3, or ce projet utilise déjà Tailwind v4 pour
        // resources/css/app.css) : distingue visuellement la barre latérale
        // de la zone de contenu. Voir le commentaire dans le fichier CSS.
        // `php artisan filament:assets` copie ce fichier vers /public à
        // chaque déploiement/changement.
        FilamentAsset::register([
            Css::make('admin-sidebar', resource_path('css/filament/admin-sidebar.css')),
            Css::make('admin-login', resource_path('css/filament/admin-login.css')),
        ]);

        // Colonnes oui/non : « non » est souvent l'état normal (compte non
        // verrouillé, aucune anomalie) ; un rond rouge barré le faisait
        // passer pour une erreur. Neutre, avec une infobulle « Oui »/« Non »
        // pour ne pas reposer sur la seule forme de l'icône.
        IconColumn::configureUsing(fn (IconColumn $column) => $column
            ->falseIcon('heroicon-o-minus-circle')
            ->falseColor('gray')
            ->tooltip(fn ($state) => is_bool($state) ? ($state ? 'Oui' : 'Non') : null));
    }

    /**
     * Décale les nuances 600/700 d'un cran (600 ← 700, 700 ← 800) : le
     * texte et les boutons pleins gagnent le contraste AA, les fonds
     * clairs (50–100) gardent la teinte de marque.
     *
     * @param  array<int, string>  $palette
     * @return array<int, string>
     */
    private static function darkened(array $palette): array
    {
        $palette[600] = $palette[700];
        $palette[700] = $palette[800];

        return $palette;
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('IPCash Admin')
            // Logo IPCash — même paire de fichiers que `IpWordmark` côté
            // Flutter (`Color` sur fond clair, `light` tout blanc sur fond
            // sombre). Remplace le nom textuel dans la barre latérale et
            // sur l'écran de connexion (les deux utilisent `brandLogo`).
            ->brandLogo(asset('images/ipcash-logo.svg'))
            ->darkModeBrandLogo(asset('images/ipcash-logo-dark.svg'))
            ->brandLogoHeight('5rem')
            ->colors([
                // Vert IPCash (`IpColors.green` côté Flutter) plutôt que la
                // couleur par défaut de Filament, pour une identité visuelle
                // cohérente entre l'app mobile et l'admin. Filament écrit le
                // texte coloré et le fond des boutons avec la nuance 600 :
                // celle dérivée de #00A05B (et les verts/ambres par défaut)
                // tombent sous 4,5:1 sur blanc. On les fonce d'un cran pour
                // passer le contraste AA sans changer la teinte.
                'primary' => self::darkened(Color::hex('#00A05B')),
                'success' => self::darkened(Color::Green),
                'warning' => self::darkened(Color::Amber),
                // Ardoise plutôt que le gris par défaut de Filament — un
                // neutre plus froid/soutenu pour le texte secondaire, les
                // bordures et la barre latérale.
                'gray' => Color::Slate,
            ])
            // Recherche globale (barre en haut de chaque page) : retrouver
            // un client par téléphone ou par nom, une opération par
            // référence, pendant un appel, depuis n'importe quel écran.
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            // Ordre et icônes explicites plutôt que l'ordre alphabétique
            // par défaut (qui plaçait « Audit » avant « Clients ») — du
            // plus consulté au moins consulté. Les groupes de config/
            // contenu, feuilletés bien moins souvent, démarrent repliés
            // pour une barre latérale plus courte et plus lisible au
            // quotidien.
            ->navigationGroups([
                NavigationGroup::make('Clients')
                    ->icon('heroicon-o-user-group'),
                NavigationGroup::make('Argent')
                    ->icon('heroicon-o-banknotes'),
                // Messages des clients (assistant, formulaire de contact) et
                // contenus d'aide : ce que consulte le support pendant un appel.
                NavigationGroup::make('Support')
                    ->icon('heroicon-o-chat-bubble-left-right'),
                NavigationGroup::make('Site public')
                    ->icon('heroicon-o-globe-alt')
                    ->collapsed(),
                // L'ancienne « Configuration » (13 entrées) est découpée par
                // nature : ce qui fixe un prix, les partenaires du catalogue,
                // puis les réglages techniques.
                NavigationGroup::make('Tarifs')
                    ->icon('heroicon-o-receipt-percent')
                    ->collapsed(),
                NavigationGroup::make('Partenaires')
                    ->icon('heroicon-o-building-office-2')
                    ->collapsed(),
                NavigationGroup::make('Configuration')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
                NavigationGroup::make('Audit')
                    ->icon('heroicon-o-shield-check')
                    ->collapsed(),
            ])
            // Barre latérale réductible en icônes seules sur ordinateur —
            // plus d'espace pour le contenu une fois l'admin pris en main,
            // comme la plupart des back-offices modernes.
            ->sidebarCollapsibleOnDesktop()
            // Lien d'évitement pour la navigation au clavier : saute la barre
            // latérale (30 entrées) jusqu'au contenu de la page.
            ->renderHook(PanelsRenderHook::BODY_START, fn () => new HtmlString(
                '<a href="#ip-content" class="ip-skip-link">Aller au contenu</a>'
            ))
            ->renderHook(PanelsRenderHook::CONTENT_START, fn () => new HtmlString(
                '<span id="ip-content" tabindex="-1"></span>'
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            // Auto-découverte suffit désormais : les widgets métier
            // (`app/Filament/Widgets/`) remplacent les deux widgets
            // d'exemple Filament (compte connecté, version du framework —
            // sans intérêt pour un tableau de bord admin réel).
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureAdminTwoFactor::class,
            ]);
    }
}
