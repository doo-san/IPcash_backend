<x-site-layout :title="site_setting('seo_security_title')" :description="site_setting('seo_security_description')">

    @php
        $icons = [
            'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
            'idcard' => '<rect x="4" y="4" width="16" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M6 17c.5-2 2-3 3-3s2.5 1 3 3"/><path d="M14 9h4M14 13h4"/>',
            'wifi' => '<path d="M12 19h.01"/><path d="M8.5 15.5a5 5 0 0 1 7 0"/><path d="M5 12a10 10 0 0 1 14 0"/>',
            'block' => '<circle cx="12" cy="12" r="9"/><path d="M5.5 5.5l13 13"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'key' => '<circle cx="8" cy="15" r="3"/><path d="M10.4 12.6L18 5m0 0v4m0-4h-4"/>',
            'doc' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        ];
        $uiIcon = fn (string $key, int $size = 18) => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$key].'</svg>';
        $iconSvg = fn (string $key, int $size = 22) => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$key].'</svg>';
    @endphp

    <section class="page-hero">
        <div class="wrap">
            <div class="reveal">
                <h1>{{ site_content('security', 'hero_title') }}</h1>
                <p class="lede">{{ site_content('security', 'hero_subtitle') }}</p>
            </div>
        </div>
    </section>

    <section class="tight" style="padding-top:0;">
        <div class="wrap">
            <div class="timeline">
                <div class="timeline-item reveal" id="acces">
                    <div class="timeline-content">
                        <h2>Code secret et biométrie à chaque opération sensible</h2>
                        <p class="desc">Un transfert, un retrait ou un changement de paramètre sensible demande toujours une confirmation : votre code PIN à 6 chiffres, Face ID ou votre empreinte digitale.</p>
                        <ul class="check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Code PIN jamais stocké en clair</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Verrouillage automatique après plusieurs échecs</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Déverrouillage biométrique optionnel</li>
                        </ul>
                    </div>
                    <div class="fx-card block-confirm">
                        <div class="receipt-head"><span class="receipt-title">Confirmer le transfert</span><span class="demo-tag">Exemple</span></div>
                        <h3>Code PIN</h3>
                        <div class="pin-dots" aria-hidden="true"><span></span><span></span><span></span><span></span><span class="empty"></span><span class="empty"></span></div>
                        <p>Ou Face ID, si vous l'avez activé.</p>
                    </div>
                </div>

                <div class="timeline-item reveal" id="identite">
                    <div class="timeline-content">
                        <h2>Personne n'ouvre un compte sans être vérifié</h2>
                        <p class="desc">À l'inscription, chaque client photographie une pièce d'identité et prend un selfie. Aucun mouvement d'argent n'est possible tant que la vérification n'est pas validée.</p>
                        <ul class="check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Analyse du document et de la photo</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Revue avant toute validation</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Aucun accès au compte avant validation</li>
                        </ul>
                    </div>
                    <div class="fx-card">
                        <div class="receipt-head"><span class="receipt-title">Vérification d'identité</span><span class="demo-tag">Exemple</span></div>
                        <div class="kyc-row"><span class="tx-icon">{!! $uiIcon('idcard') !!}</span><div><strong>Pièce d'identité</strong><span>Recto et verso reçus</span></div></div>
                        <div class="kyc-row"><span class="tx-icon">{!! $uiIcon('lock') !!}</span><div><strong>Selfie</strong><span>Reçu</span></div></div>
                        <div class="kyc-row"><span class="tx-icon">{!! $uiIcon('clock') !!}</span><div><strong>Statut</strong><span>En cours d'examen par l'équipe</span></div></div>
                    </div>
                </div>

                <div class="timeline-item reveal" id="sessions">
                    <div class="timeline-content">
                        <h2>Voyez qui est connecté, et coupez l'accès en un geste</h2>
                        <p class="desc">Chaque connexion à votre compte est identifiée par appareil. Vous pouvez consulter la liste à tout moment et révoquer n'importe quelle session, y compris à distance.</p>
                        <ul class="check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Liste des appareils connectés</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Révocation immédiate d'une session</li>
                        </ul>
                    </div>
                    @include('partials.site-ui.sessions')
                </div>

                <div class="timeline-item reveal" id="blocage">
                    <div class="timeline-content">
                        <h2>Un blocage immédiat, pas une procédure de trois jours</h2>
                        <p class="desc">Bloquez votre compte ou votre carte virtuelle en un instant. Un blocage administratif coupe tout accès : connexion, sessions déjà ouvertes et toute nouvelle opération.</p>
                        <ul class="check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Blocage définitif ou temporaire</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#E9FBF4"/><path d="M8 12l2.5 2.5L16 9" stroke="#05613A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Carte virtuelle gelable en un tap</li>
                        </ul>
                    </div>
                    <div class="fx-card block-confirm">
                        <div class="receipt-head"><span class="receipt-title">Sécurité du compte</span><span class="demo-tag">Exemple</span></div>
                        <h3>Bloquer votre compte ?</h3>
                        <p>Plus aucune opération ne sera possible jusqu'au déblocage.</p>
                        <span class="fake-btn">Bloquer le compte</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="dark">
        <div class="wrap">
            <div class="section-head center reveal">
                <h2>{{ site_content('security', 'principles_heading') }}</h2>
            </div>
            <div class="text-list two">
                <div class="reveal"><h3>Rien en clair</h3><p>Code PIN, secrets d'intégration et documents sensibles sont chiffrés, jamais journalisés.</p></div>
                <div class="reveal"><h3>Pas de fausse réussite</h3><p>Une opération reste « en cours » tant qu'elle n'est pas confirmée, jamais affichée comme réussie par anticipation.</p></div>
                <div class="reveal"><h3>Jamais deux fois</h3><p>Chaque opération porte une clé unique : impossible d'être débité deux fois pour une même action.</p></div>
                <div class="reveal"><h3>Tout est journalisé</h3><p>Chaque action administrative sur un compte est tracée et consultable.</p></div>
            </div>
        </div>
    </section>

    <section class="tight">
        <div class="wrap">
            <div class="cta-band reveal-scale">
                <h2>{{ site_content('security', 'cta_heading') }}</h2>
                <p>{{ site_content('security', 'cta_subheading') }}</p>
                <div class="cta-row">
                    <a href="{{ route('site.contact') }}" class="btn btn-primary">Nous contacter</a>
                    <a href="{{ route('site.features') }}" class="btn btn-ghost">Voir les fonctionnalités</a>
                </div>
            </div>
        </div>
    </section>

</x-site-layout>
