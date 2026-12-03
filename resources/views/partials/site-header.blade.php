<header class="site">
    <div class="wrap">
        <a href="{{ route('site.home') }}" class="logo">
            <img src="{{ site_setting_image_url('logo') }}" alt="" class="logo-mark">
            IPCash
        </a>
        @php
            $siteNav = [
                ['route' => 'site.home', 'label' => 'Accueil'],
                ['route' => 'site.features', 'label' => 'Fonctionnalités'],
                ['route' => 'site.security', 'label' => 'Sécurité'],
                ['route' => 'site.about', 'label' => 'À propos'],
                ['route' => 'site.contact', 'label' => 'Contact'],
            ];
            $appStoreUrl = site_setting('store_app_store');
            $playStoreUrl = site_setting('store_google_play');
        @endphp
        <nav class="main" aria-label="Navigation principale">
            @foreach ($siteNav as $item)
                <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) class="active" aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div class="header-actions">
            @if ($appStoreUrl || $playStoreUrl)
                <div class="download-dropdown">
                    <button type="button" class="btn btn-primary btn-sm" id="downloadToggle" aria-haspopup="true" aria-expanded="false" aria-controls="downloadMenu">Télécharger</button>
                    <div class="download-menu" id="downloadMenu" hidden>
                        @if ($appStoreUrl)
                            <a href="{{ $appStoreUrl }}" aria-label="App Store">
                                <svg width="20" height="20" viewBox="0 0 384 512" fill="#fff" aria-hidden="true"><path d="M318.7 268.7c-.2-36.7 16.4-64.4 50-84.8-18.8-26.9-47.2-41.7-84.7-44.6-35.5-2.8-74.3 20.7-88.5 20.7-15 0-49.4-19.7-76-19.7C63.3 141.2 4 184.8 4 273.5q0 39.3 14.4 81.2c12.8 36.7 59 126.7 107.2 125.2 25.2-.6 43-17.9 75.8-17.9 31.8 0 48.3 17.9 76.4 17.9 48.6-.7 90.4-82.5 102.6-119.3-65.2-30.7-61.7-90-61.7-91.9zm-56.6-164.2c27.3-32.4 24.8-61.9 24-72.5-24.1 1.4-52 16.4-67.9 34.9-17.5 19.8-27.8 44.3-25.6 71.9 26.1 2 49.9-11.4 69.5-34.3z"/></svg>
                            </a>
                        @endif
                        @if ($playStoreUrl)
                            <a href="{{ $playStoreUrl }}" aria-label="Google Play">
                                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="playGradHeader" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" stop-color="#00D4FF"/>
                                            <stop offset="35%" stop-color="#3BE87E"/>
                                            <stop offset="65%" stop-color="#FFD400"/>
                                            <stop offset="100%" stop-color="#FF3B30"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M5 3L19 12L5 21V3Z" fill="url(#playGradHeader)"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                </div>
            @else
                {{-- Application pas encore publiée : on mène à la section qui le dit. --}}
                <a href="{{ route('site.home') }}#telecharger" class="btn btn-primary btn-sm">Bientôt disponible</a>
            @endif
        </div>
        <button class="nav-toggle" type="button" id="navToggle" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mobileNav">
            <span></span><span></span><span></span>
        </button>
    </div>
    <nav class="mobile-nav" id="mobileNav" aria-label="Navigation principale">
        @foreach ($siteNav as $item)
            <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif>{{ $item['label'] }}</a>
        @endforeach
    </nav>
</header>
