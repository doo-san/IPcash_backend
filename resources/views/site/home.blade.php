<x-site-layout :title="site_setting('seo_home_title')" :description="site_setting('seo_home_description')">
    @php
        $icon = fn (string $paths, int $size = 22, string $stroke = 'currentColor') => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.$stroke.'" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
        $p = [
            'swap' => '<path d="M7 7h11l-3-3M18 7l-3 3"/><path d="M17 17H6l3 3M6 17l3-3"/>',
            'down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
            'up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
            'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'once' => '<circle cx="8" cy="15" r="3"/><path d="M10.4 12.6L18 5m0 0v4m0-4h-4"/>',
            'check' => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
            'zero' => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M12 9v6M9 12h6"/>',
            'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
            'idcard' => '<rect x="4" y="4" width="16" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M6 17c.5-2 2-3 3-3s2.5 1 3 3"/><path d="M14 9h4M14 13h4"/>',
            'devices' => '<rect x="3" y="5" width="13" height="10" rx="1.5"/><path d="M7 19h5"/><rect x="17" y="9" width="4" height="10" rx="1"/>',
            'block' => '<circle cx="12" cy="12" r="9"/><path d="M5.5 5.5l13 13"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        ];
    @endphp

    {{-- 1. Ouverture : ce que fait IPCash, son statut, et l'interface elle-même. --}}
    <section class="hero">
        <div class="wrap">
            <h1 class="reveal">Votre argent mobile, réuni en un seul compte.</h1>
            <p class="lede reveal">{{ site_content('home', 'hero_subtitle') }}</p>
            <div class="hero-actions reveal">
                <x-store-badges />
                <a href="#demo" class="btn btn-primary">Voir l'app en action</a>
            </div>

            <div class="ui-stage" aria-label="Aperçu de l'application avec des montants d'exemple">
                <div class="ui-panel tile-sun hero-rise" style="--rise-delay: 140ms">
                    <span class="demo-tag">Exemple</span>
                    <span class="ui-label">Poche · Loyer</span>
                    <span class="ui-amount">30 000 F</span>
                    <span class="ui-chip">Bloquée jusqu'au 5 janv.</span>
                    <div class="ui-row">
                        <div class="tx"><span class="tx-icon">{!! $icon($p['down'], 18) !!}</span><span class="tx-main"><span class="tx-title">Versement</span><br><span class="tx-sub">Aujourd'hui, 08:12</span></span><span class="tx-amount in">+ 10 000 F</span></div>
                    </div>
                </div>
                <div class="ui-panel tall tile-green hero-rise" style="--rise-delay: 0ms">
                    <span class="demo-tag">Exemple</span>
                    <span class="ui-label">Compte principal</span>
                    <span class="ui-amount">125 000 F</span>
                    <span class="ui-chip">Déposer, sans frais</span>
                    <div class="ui-row">
                        <div class="tx"><span class="tx-icon">{!! $icon($p['swap'], 18) !!}</span><span class="tx-main"><span class="tx-title">Moussa Ndiaye</span><br><span class="tx-sub">Transfert confirmé</span></span><span class="tx-amount">− 25 000 F</span></div>
                        <div class="tx"><span class="tx-icon">{!! $icon($p['down'], 18) !!}</span><span class="tx-main"><span class="tx-title">Dépôt mobile money</span><br><span class="tx-sub">Frais : 0 F</span></span><span class="tx-amount in">+ 50 000 F</span></div>
                    </div>
                </div>
                <div class="ui-panel tile-ink hero-rise" style="--rise-delay: 260ms">
                    <span class="demo-tag">Exemple</span>
                    <span class="ui-label">Sous-compte · EUR</span>
                    <span class="ui-amount">152,45 €</span>
                    <span class="ui-chip">1 € = 655,957 F</span>
                    <div class="ui-row">
                        <div class="tx"><span class="tx-icon">{!! $icon($p['swap'], 18) !!}</span><span class="tx-main"><span class="tx-title">Conversion</span><br><span class="tx-sub">Taux affiché avant</span></span><span class="tx-amount">− 100 000 F</span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Les règles que l'app applique, dites simplement (pas de preuves chiffrées). --}}
    <section class="rules-strip">
        <div class="wrap">
            <p class="strip-title reveal">Quatre règles que l'application ne contourne jamais</p>
            <ul class="rules-line reveal">
                @foreach (['Dépôts sans frais', 'Frais et taux affichés avant de confirmer', "« Confirmée » seulement quand c'est vrai", 'Jamais débité deux fois pour une même opération'] as $rule)
                    <li>{!! $icon($p['check'], 20) !!}{{ $rule }}</li>
                @endforeach
            </ul>
            <p class="partner-caption reveal">Opérateurs mobile money prévus : Orange Money et Wave, selon les accords en cours.</p>
        </div>
    </section>

    {{-- 3. Moment signature : le statut d'une opération, montré tel quel. --}}
    <section class="dark" id="demo">
        <div class="wrap">
            <div class="section-head center reveal">
                <h2>Une opération n'est réussie que quand elle l'est.</h2>
                <p>Chaque transfert, dépôt ou retrait reste « en cours » tant que le serveur ne l'a pas enregistré. Les frais et le montant s'affichent avant que vous confirmiez.</p>
            </div>
            <div class="demo-stage reveal">
                <div class="segmented" role="tablist" aria-label="Type d'opération">
                    <button type="button" role="tab" id="tab-transfer" aria-controls="panel-transfer" aria-selected="true">Transfert</button>
                    <button type="button" role="tab" id="tab-deposit" aria-controls="panel-deposit" aria-selected="false" tabindex="-1">Dépôt</button>
                    <button type="button" role="tab" id="tab-withdraw" aria-controls="panel-withdraw" aria-selected="false" tabindex="-1">Retrait</button>
                </div>
                <div role="tabpanel" id="panel-transfer" aria-labelledby="tab-transfer">
                    @include('partials.site-ui.receipt', ['title' => 'Transfert à Moussa Ndiaye', 'amount' => '25 000 F', 'rows' => ['Destinataire' => 'Moussa Ndiaye', 'Frais' => '250 F', 'Total débité' => '25 250 F'], 'steps' => ['14:02:08', '14:02:09'], 'settled' => true])
                </div>
                <div role="tabpanel" id="panel-deposit" aria-labelledby="tab-deposit" hidden>
                    @include('partials.site-ui.receipt', ['title' => 'Dépôt depuis Wave', 'amount' => '50 000 F', 'rows' => ['Débité de Wave' => '50 000 F', 'Frais' => '0 F', 'Crédité sur IPCash' => '50 000 F'], 'steps' => ['09:15:40', '09:15:52'], 'settled' => true])
                </div>
                <div role="tabpanel" id="panel-withdraw" aria-labelledby="tab-withdraw" hidden>
                    @include('partials.site-ui.receipt', ['title' => 'Retrait vers Orange Money', 'amount' => '20 000 F', 'rows' => ['Frais' => '200 F', 'Débité d\'IPCash' => '20 200 F', 'Reçu sur Orange Money' => '20 000 F'], 'steps' => ['18:40:03', '18:40:21'], 'settled' => true])
                </div>
            </div>
            <p class="section-note">Montants d'exemple. Les dépôts et retraits mobile money ouvriront avec les opérateurs.</p>
        </div>
    </section>

    {{-- 4. Épargne : les poches, sur un aplat vert. --}}
    <section class="field-green">
        <div class="wrap">
            <div class="section-head center reveal">
                <h2>Mettez de côté, projet par projet.</h2>
                <p>Créez une poche pour chaque objectif, séparée de votre solde principal. Bloquez-la jusqu'à une date si vous voulez vous protéger de la tentation.</p>
            </div>
            <div class="demo-stage reveal">
                <div class="segmented" role="tablist" aria-label="Exemples de poches">
                    <button type="button" role="tab" id="tab-rent" aria-controls="panel-rent" aria-selected="true">Loyer</button>
                    <button type="button" role="tab" id="tab-trip" aria-controls="panel-trip" aria-selected="false" tabindex="-1">Voyage</button>
                    <button type="button" role="tab" id="tab-rainy" aria-controls="panel-rainy" aria-selected="false" tabindex="-1">Imprévus</button>
                </div>
                <div role="tabpanel" id="panel-rent" aria-labelledby="tab-rent" style="width:100%">
                    @include('partials.site-ui.pocket-card', ['name' => 'Loyer', 'amount' => '120 000 F', 'goal' => '150 000 F', 'percent' => 80, 'lock' => "Bloquée jusqu'au 5 janvier"])
                </div>
                <div role="tabpanel" id="panel-trip" aria-labelledby="tab-trip" hidden style="width:100%">
                    @include('partials.site-ui.pocket-card', ['name' => 'Voyage à Saint-Louis', 'amount' => '45 000 F', 'goal' => '90 000 F', 'percent' => 50, 'lock' => null])
                </div>
                <div role="tabpanel" id="panel-rainy" aria-labelledby="tab-rainy" hidden style="width:100%">
                    @include('partials.site-ui.pocket-card', ['name' => 'Imprévus', 'amount' => '60 000 F', 'goal' => '200 000 F', 'percent' => 30, 'lock' => null])
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Devises. --}}
    <section>
        <div class="wrap split">
            <div class="reveal">
                <h2>Vos devises, au taux affiché.</h2>
                <p class="lede">Ouvrez un sous-compte en euros ou dans une autre devise et convertissez quand vous voulez. Le taux et le montant obtenu s'affichent avant de confirmer.</p>
                <a href="{{ route('site.features') }}#ipchange" class="btn btn-ghost">Comment fonctionne IPchange</a>
            </div>
            <div class="reveal-scale">@include('partials.site-ui.fx-card')</div>
        </div>
    </section>

    {{-- 6. Trois étapes. --}}
    <section class="alt">
        <div class="wrap">
            <div class="section-head center reveal">
                <h2>{{ site_content('home', 'steps_heading') }}</h2>
                <p>{{ site_content('home', 'steps_subheading') }}</p>
            </div>
            <div class="steps">
                <div class="step reveal"><div class="num">01</div><h3>Créez votre compte</h3><p>Votre numéro de téléphone, une vérification d'identité rapide, et c'est parti.</p></div>
                <div class="step reveal"><div class="num">02</div><h3>Approvisionnez votre solde</h3><p>Par mobile money, sans frais de dépôt.</p></div>
                <div class="step reveal"><div class="num">03</div><h3>Utilisez votre argent</h3><p>Transférez, épargnez, changez de devise : quelques gestes suffisent.</p></div>
            </div>
        </div>
    </section>

    {{-- 7. Ce qui est prêt, ce qui attend un partenaire. --}}
    <section class="dark">
        <div class="wrap">
            <div class="section-head center reveal">
                <h2>Ce qui est prêt, ce qui attend un partenaire.</h2>
                <p>IPCash n'ouvrira au public qu'avec l'accord des autorités. Voici l'état de chaque service.</p>
            </div>
            <div class="status-grid">
                <div class="status-col reveal">
                    <h3>Prêt dans l'application</h3>
                    <p>Construit et testé, ouvrira avec le service.</p>
                    <ul>
                        @foreach (['Transferts entre comptes IPCash', "Poches d'épargne", 'Sous-comptes en devises (IPchange)', 'Plafonds, code secret et blocage à distance'] as $item)
                            <li>{!! $icon($p['check'], 20, '#7FE0B5') !!}{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="status-col reveal">
                    <h3>Avec un partenaire agréé</h3>
                    <p>Ouvrira une fois les accords signés.</p>
                    <ul>
                        @foreach (['Dépôts et retraits Orange Money et Wave', 'Carte virtuelle', 'Factures et paiement par QR code', 'Crédit téléphonique et eSIM', 'Assurance auto et moto'] as $item)
                            <li>{!! $icon($p['clock'], 20, 'rgba(255,255,255,0.7)') !!}{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 8. Sécurité : la liste des appareils, telle que l'app la montre. --}}
    <section>
        <div class="wrap split">
            <div class="reveal">
                <h2>{{ site_content('home', 'security_heading') }}</h2>
                <p class="lede">{{ site_content('home', 'security_subheading') }}</p>
                <ul class="check-list" style="margin-bottom:32px;">
                    <li>{!! $icon($p['check'], 20, 'var(--green)') !!}Code PIN ou Face ID à chaque opération sensible</li>
                    <li>{!! $icon($p['check'], 20, 'var(--green)') !!}Identité vérifiée avant tout mouvement d'argent</li>
                    <li>{!! $icon($p['check'], 20, 'var(--green)') !!}Blocage immédiat en cas de perte ou de vol</li>
                </ul>
                <a href="{{ route('site.security') }}" class="btn btn-ghost">En savoir plus sur la sécurité</a>
            </div>
            <div class="reveal-scale">@include('partials.site-ui.sessions')</div>
        </div>
    </section>

    {{-- 9. FAQ. --}}
    <section class="alt" id="faq">
        <div class="wrap-narrow">
            <div class="section-head center reveal">
                <h2>{{ site_content('home', 'faq_heading') }}</h2>
            </div>
            <div class="reveal">
                <details class="faq-item" open>
                    <summary>IPCash est-il déjà disponible ?<span class="plus" aria-hidden="true"></span></summary>
                    <p>Pas encore. IPCash est édité par INTERPREST SARL, candidat au Laboratoire d'innovation financière de la BCEAO, et n'est pas encore ouvert au public. L'application sera publiée sur l'App Store et Google Play à son ouverture.</p>
                </details>
                <details class="faq-item">
                    <summary>IPCash est-il gratuit ?<span class="plus" aria-hidden="true"></span></summary>
                    <p>L'ouverture de compte et l'application sont gratuites, et les dépôts aussi. Les frais éventuels d'une opération, par exemple un retrait ou une conversion de devise, sont toujours affichés avant que vous confirmiez.</p>
                </details>
                <details class="faq-item">
                    <summary>Comment vérifier mon identité ?<span class="plus" aria-hidden="true"></span></summary>
                    <p>À l'inscription, vous photographiez une pièce d'identité et prenez un selfie. La vérification est nécessaire avant tout mouvement d'argent.</p>
                </details>
                <details class="faq-item">
                    <summary>Quels opérateurs mobile money seront pris en charge ?<span class="plus" aria-hidden="true"></span></summary>
                    <p>Orange Money et Wave sont prévus pour les dépôts et les retraits, directement depuis l'application. Leur ouverture dépend des accords en cours : la liste définitive sera publiée au lancement.</p>
                </details>
                <details class="faq-item">
                    <summary>Que faire si je perds mon téléphone ?<span class="plus" aria-hidden="true"></span></summary>
                    <p>Bloquez votre compte depuis un autre appareil ou contactez le support : aucune opération n'est possible tant que le blocage est actif.</p>
                </details>
            </div>
        </div>
    </section>

    {{-- 10. Clôture. --}}
    <section id="telecharger" class="final-cta">
        <div class="wrap">
            <h2 class="reveal">{{ site_content('home', 'cta_heading') }}</h2>
            <p class="lede reveal">{{ site_content('home', 'cta_subheading') }}</p>
            <div class="reveal"><x-store-badges /></div>
        </div>
    </section>

</x-site-layout>
