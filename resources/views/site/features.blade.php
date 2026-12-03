<x-site-layout :title="site_setting('seo_features_title')" :description="site_setting('seo_features_description')">

    @php
        $icons = [
            'swap' => '<path d="M7 7h11l-3-3M18 7l-3 3"/><path d="M17 17H6l3 3M6 17l3-3"/>',
            'phone' => '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
            'exchange' => '<path d="M4 12a8 8 0 0 1 14-5l2 2"/><path d="M20 5v4h-4"/><path d="M20 12a8 8 0 0 1-14 5l-2-2"/><path d="M4 19v-4h4"/>',
            'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M7 15h4"/>',
            'wallet' => '<path d="M3 8a2 2 0 0 1 2-2h13a1 1 0 0 1 1 1v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z"/><path d="M16 13h2"/><path d="M3 8V6a2 2 0 0 1 2-2h9"/>',
            'qr' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3m4 0h.01M14 18h7m-7 3h3m4-3v3"/>',
            'signal' => '<path d="M4 18h.01M9 18v-4M14 18v-8M19 18V6"/>',
            'shield' => '<path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3Z"/><path d="M9 12l2 2 4-4"/>',
        ];
        $iconSvg = fn (string $key, int $size = 22) => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$key].'</svg>';
        $soon = '<span class="soon-tag">Bientôt</span>';
        $sections = [
            ['id' => 'transfert', 'label' => 'Transfert', 'icon' => 'swap', 'color' => 'var(--green)'],
            ['id' => 'mobile-money', 'label' => 'Mobile money', 'icon' => 'phone', 'color' => 'var(--ink)'],
            ['id' => 'ipchange', 'label' => 'IPchange', 'icon' => 'exchange', 'color' => 'var(--green-deep)'],
            ['id' => 'carte', 'label' => 'Carte', 'icon' => 'card', 'color' => 'var(--ink)'],
            ['id' => 'epargne', 'label' => 'Épargne', 'icon' => 'wallet', 'color' => 'var(--green)'],
            ['id' => 'factures', 'label' => 'Factures & QR', 'icon' => 'qr', 'color' => 'var(--ink)'],
            ['id' => 'credit-esim', 'label' => 'Crédit & eSIM', 'icon' => 'signal', 'color' => 'var(--green-deep)'],
            ['id' => 'assurance', 'label' => 'Assurance', 'icon' => 'shield', 'color' => 'var(--ink)'],
        ];
    @endphp

    <section class="page-hero">
        <div class="wrap reveal">
            <h1>{{ site_content('features', 'hero_title') }}</h1>
            <p class="lede">{{ site_content('features', 'hero_subtitle') }}</p>
        </div>
    </section>

    <div class="wrap reveal">
        <nav class="feature-nav" aria-label="Aller à une fonctionnalité">
            @foreach ($sections as $s)
                <a href="#{{ $s['id'] }}">
                    <span class="feature-nav-icon" style="background:{{ $s['color'] }};">{!! $iconSvg($s['icon'], 16) !!}</span>
                    {{ $s['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    <section>
        <div class="wrap">

            <div class="deep-dive" id="transfert">
                <div class="reveal">
                    <h2>Envoyez de l'argent en quelques secondes</h2>
                    <p class="desc">Choisissez un contact IPCash ou saisissez un numéro de téléphone : l'argent arrive instantanément, confirmé par votre code PIN ou votre empreinte.</p>
                    <ul class="check-list">
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Frais et total affichés avant de confirmer</li>
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Historique complet et reçu partageable</li>
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Confirmation par PIN ou biométrie</li>
                    </ul>
                </div>
                <div class="deep-visual tile-green reveal-scale">
                    @include('partials.site-ui.receipt', ['title' => 'Transfert à Awa Diop', 'amount' => '15 000 F', 'rows' => ['Destinataire' => 'Awa Diop', 'Frais' => '150 F', 'Total débité' => '15 150 F'], 'steps' => ['10:21:04', '10:21:05']])
                </div>
            </div>

            <div class="deep-dive reverse" id="mobile-money">
                <div class="reveal">
                    <h2>Dépôts et retraits Orange Money &amp; Wave {!! $soon !!}</h2>
                    <p class="desc">Rechargez votre solde IPCash depuis votre compte Orange Money ou Wave, ou retirez vers l'un de ces opérateurs, sans passer par un point de vente. Prévu à l'ouverture, selon les accords en cours avec les opérateurs.</p>
                    <ul class="check-list">
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Confirmation directe depuis votre app mobile money</li>
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Suivi en temps réel du statut</li>
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Dépôts sans frais, frais de retrait annoncés avant confirmation</li>
                    </ul>
                </div>
                <div class="deep-visual tile-ink reveal-scale">
                    @include('partials.site-ui.receipt', ['title' => 'Dépôt depuis Orange Money', 'amount' => '30 000 F', 'rows' => ['Débité d\'Orange Money' => '30 000 F', 'Frais' => '0 F', 'Crédité sur IPCash' => '30 000 F'], 'steps' => ['09:02:11', '09:02:30']])
                </div>
            </div>

            <div class="deep-dive" id="ipchange">
                <div class="reveal">
                    <h2>Vos devises, sous contrôle</h2>
                    <p class="desc">Ouvrez des sous-comptes en devises étrangères et convertissez à tout moment, au taux affiché avant chaque conversion. L'envoi en devise à l'international ouvrira dans le cadre réglementaire des changes.</p>
                    <ul class="check-list">
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Taux transparent, affiché avant conversion</li>
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Plusieurs devises détenues simultanément</li>
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Conversion immédiate, à toute heure</li>
                    </ul>
                </div>
                <div class="deep-visual tile-sun reveal-scale">
                    @include('partials.site-ui.fx-card')
                </div>
            </div>

        </div>
    </section>

    <section class="alt">
        <div class="wrap">
            <div class="section-head center reveal">
                <h2>{{ site_content('features', 'secondary_heading') }}</h2>
                <p>{{ site_content('features', 'secondary_subheading') }}</p>
            </div>
            <div class="text-list">
                <div class="reveal" id="carte">
                    <h3>Carte virtuelle {!! $soon !!}</h3>
                    <p>Carte prépayée pour payer en ligne, sans exposer vos vraies coordonnées bancaires.</p>
                </div>
                <div class="reveal" id="epargne">
                    <h3>Poches d'épargne</h3>
                    <p>Mettez de côté pour vos projets, séparément de votre solde principal.</p>
                </div>
                <div class="reveal" id="factures">
                    <h3>Factures &amp; QR {!! $soon !!}</h3>
                    <p>Eau, électricité, télévision et paiements marchands par simple scan.</p>
                </div>
                <div class="reveal" id="credit-esim">
                    <h3>Crédit &amp; eSIM {!! $soon !!}</h3>
                    <p>Recharge de forfait ou eSIM voyage, activés en quelques secondes.</p>
                </div>
                <div class="reveal" id="assurance">
                    <h3>Assurance {!! $soon !!}</h3>
                    <p>Souscrivez une assurance auto ou moto depuis votre solde.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="tight">
        <div class="wrap">
            <div class="cta-band reveal-scale">
                <h2>{{ site_content('features', 'cta_heading') }}</h2>
                <p>{{ site_content('features', 'cta_subheading') }}</p>
                <div class="cta-row">
                    <a href="{{ route('site.home') }}#telecharger" class="btn btn-primary">Voir la disponibilité</a>
                    <a href="{{ route('site.security') }}" class="btn btn-ghost">Voir la sécurité</a>
                </div>
            </div>
        </div>
    </section>

</x-site-layout>
