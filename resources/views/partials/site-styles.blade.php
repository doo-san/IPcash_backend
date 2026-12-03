<style>
    /* Site public IPCash : structure sobre et monumentale (grands titres
       centrés, sections pleine largeur alternant blanc, vert et encre),
       l'interface de l'app comme seule imagerie. Voir PRODUCT.md
       (« Public site commitments ») pour les règles du site. */
    :root {
        --ink: #0E1A16;
        --ink-2: #17241F;
        --ink-3: #22312B;
        --white: #FFFFFF;
        --mist: #F3F6F4;
        --mist-deep: #E8EEEA;
        --line: #E2E8E5;
        /* Bordure des champs : 3:1 sur blanc (AA, composants). */
        --field-border: #8A9893;
        /* Texte secondaire : 5,6:1 sur blanc, 5,2:1 sur --mist. */
        --slate: #5E6B66;
        /* Vert des actions et du texte actif : 5:1 sur blanc (AA). */
        --green: #00804A;
        /* Vert des grands aplats : texte blanc à 7,5:1. */
        --green-deep: #05613A;
        --mint: #DDF5EA;
        --sun: #F5B544;
        --on-dark: rgba(255,255,255,0.78);
        --radius-media: 24px;
        --radius-card: 18px;
        --radius-ctl: 12px;
        --font: 'Albert Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        --ease-out: cubic-bezier(.16,1,.3,1);
    }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    body {
        margin: 0; font-family: var(--font); color: var(--ink); background: var(--white);
        font-size: 17px; line-height: 1.55; -webkit-font-smoothing: antialiased; overflow-x: clip;
    }
    a { color: inherit; }
    button { font-family: inherit; }
    img, svg { max-width: 100%; display: block; }
    html { scrollbar-color: #9AA8A2 var(--mist); }
    ::selection { background: rgba(0,128,74,0.2); color: var(--ink); }
    :focus-visible { outline: 2.5px solid var(--green); outline-offset: 3px; border-radius: 6px; }
    .on-dark :focus-visible, .dark :focus-visible, .field-green :focus-visible, .cta-band :focus-visible, .site-footer :focus-visible { outline-color: #fff; }
    .skip-link {
        position: absolute; left: 16px; top: -80px; z-index: 100; background: var(--ink); color: #fff;
        padding: 12px 18px; border-radius: var(--radius-ctl); font-weight: 600; text-decoration: none; transition: top .15s;
    }
    .skip-link:focus { top: 12px; }
    .wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
    .wrap-narrow { max-width: 760px; margin: 0 auto; padding: 0 24px; }

    /* ---------- Type ---------- */
    h1, h2, h3 { font-family: var(--font); font-weight: 600; margin: 0; text-wrap: balance; }
    h1 { font-size: clamp(42px, 6.2vw, 80px); line-height: 1.02; letter-spacing: -0.035em; }
    h2 { font-size: clamp(32px, 4.4vw, 56px); line-height: 1.06; letter-spacing: -0.03em; }
    h3 { font-size: 20px; line-height: 1.25; letter-spacing: -0.01em; }
    p { margin: 0; }
    .lede { font-size: clamp(18px, 1.6vw, 21px); line-height: 1.5; color: var(--ink); max-width: 640px; }
    .center .lede, .lede.center { margin-inline: auto; }

    /* ---------- Apparition (une seule entrée, discrète, contenu visible sans JS) ---------- */
    .js .reveal { opacity: 0; transform: translateY(12px); transition: opacity .7s var(--ease-out), transform .7s var(--ease-out); }
    /* Listes : légère cascade, plafonnée à trois éléments. */
    .js .text-list > .reveal:nth-child(2), .js .steps > .reveal:nth-child(2) { transition-delay: 60ms; }
    .js .text-list > .reveal:nth-child(n+3), .js .steps > .reveal:nth-child(n+3) { transition-delay: 120ms; }
    .js .reveal-scale { opacity: 0; transform: translateY(28px) scale(.98); transition: opacity .9s var(--ease-out), transform .9s var(--ease-out); }
    .js .reveal.in, .js .reveal-scale.in { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) {
        .js .reveal, .js .reveal-scale { opacity: 1; transform: none; transition: none; }
    }

    /* ---------- Moment d'ouverture : les cartes de l'accueil montent une fois ---------- */
    @keyframes heroRise { from { opacity: 0; transform: translateY(56px); } to { opacity: 1; transform: none; } }
    @keyframes heroFade { from { opacity: 0; } to { opacity: 1; } }
    .js .hero-rise { animation: heroRise .9s var(--ease-out) both; animation-delay: calc(var(--rise-delay, 0ms) + 200ms); }
    @media (prefers-reduced-motion: reduce) { .js .hero-rise { animation-name: heroFade; animation-duration: .4s; } }

    /* ---------- En-tête ---------- */
    header.site { position: sticky; top: 0; z-index: 30; background: rgba(255,255,255,0.94); backdrop-filter: saturate(1.4) blur(12px); -webkit-backdrop-filter: saturate(1.4) blur(12px); border-bottom: 1px solid var(--line); }
    header.site { transition: box-shadow .25s ease, border-color .25s ease; }
    header.site.scrolled { box-shadow: 0 10px 30px -22px rgba(14,26,22,0.45); border-bottom-color: transparent; }
    header.site .wrap { display: flex; align-items: center; gap: 40px; height: 72px; }
    .logo { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 21px; text-decoration: none; color: var(--ink); letter-spacing: -0.02em; }
    .logo-mark { width: 32px; height: 32px; border-radius: 9px; flex-shrink: 0; object-fit: contain; }
    nav.main { display: flex; gap: 4px; flex: 1; }
    nav.main a { text-decoration: none; color: var(--ink); font-weight: 500; font-size: 15.5px; padding: 8px 12px; border-radius: 10px; transition: background .15s; }
    nav.main a:hover { background: var(--mist); }
    nav.main a:active { transform: translateY(1px); }
    nav.main a[aria-current="page"] { background: var(--mist-deep); font-weight: 600; }
    .header-actions { display: flex; align-items: center; gap: 12px; margin-left: auto; }
    .download-dropdown { position: relative; }
    .download-menu {
        position: absolute; top: calc(100% + 10px); right: 0; display: flex; gap: 8px; background: #fff;
        border: 1px solid var(--line); border-radius: 14px; padding: 8px; box-shadow: 0 18px 36px -16px rgba(14,26,22,0.3); z-index: 20;
    }
    .download-menu[hidden] { display: none; }
    .download-menu a { width: 42px; height: 42px; border-radius: 10px; background: var(--ink); display: flex; align-items: center; justify-content: center; }
    .nav-toggle {
        display: none; width: 48px; height: 48px; margin-right: -12px; background: none; border: none; cursor: pointer;
        align-items: center; justify-content: center; flex-direction: column; gap: 5px;
    }
    .nav-toggle span { display: block; width: 22px; height: 2px; background: var(--ink); border-radius: 2px; transition: transform .2s ease, opacity .2s ease; }
    .nav-toggle[aria-expanded="true"] span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
    .nav-toggle[aria-expanded="true"] span:nth-child(2) { opacity: 0; }
    .nav-toggle[aria-expanded="true"] span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }
    .mobile-nav { display: none; flex-direction: column; background: #fff; border-bottom: 1px solid var(--line); padding: 4px 24px 18px; }
    .mobile-nav.open { display: flex; }
    .mobile-nav a { padding: 14px 0; font-weight: 500; text-decoration: none; color: var(--ink); border-bottom: 1px solid var(--mist-deep); font-size: 17px; }
    .mobile-nav a[aria-current="page"] { font-weight: 700; }
    @media (max-width: 900px) {
        nav.main { display: none; }
        .nav-toggle { display: flex; }
        header.site .wrap { gap: 16px; }
    }
    @media (min-width: 901px) { .mobile-nav.open { display: none; } }

    /* ---------- Boutons (coins arrondis, jamais en pilule) ---------- */
    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 48px;
        padding: 13px 24px; border-radius: var(--radius-ctl); font-weight: 600; font-size: 16px; line-height: 1.2;
        text-decoration: none; border: 1.5px solid transparent; cursor: pointer; white-space: nowrap;
        transition: background .15s, color .15s, border-color .15s, transform .15s var(--ease-out);
    }
    .btn:active { transform: translateY(1px); }
    .btn-primary { background: var(--ink); color: #fff; }
    .btn-primary:hover { background: #24332D; }
    .btn-ghost { background: transparent; color: var(--ink); border-color: var(--ink); }
    .btn-ghost:hover { background: var(--ink); color: #fff; }
    .btn-sm { min-height: 42px; padding: 10px 18px; font-size: 15px; }
    .on-dark .btn-primary, .dark .btn-primary, .field-green .btn-primary, .cta-band .btn-primary { background: #fff; color: var(--ink); }
    .on-dark .btn-primary:hover, .dark .btn-primary:hover, .field-green .btn-primary:hover, .cta-band .btn-primary:hover { background: var(--mint); }
    .on-dark .btn-ghost, .dark .btn-ghost, .field-green .btn-ghost, .cta-band .btn-ghost { color: #fff; border-color: rgba(255,255,255,0.7); }
    .on-dark .btn-ghost:hover, .dark .btn-ghost:hover, .field-green .btn-ghost:hover, .cta-band .btn-ghost:hover { background: #fff; color: var(--ink); }
    .cta-row { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }

    /* ---------- Sections ---------- */
    section { padding: clamp(72px, 9vw, 128px) 0; }
    section.tight { padding: clamp(48px, 6vw, 80px) 0; }
    section.alt { background: var(--mist); }
    section.dark, .on-dark { background: var(--ink); color: #fff; }
    section.field-green { background: var(--green-deep); color: #fff; }
    .section-head { max-width: 760px; margin: 0 0 48px; }
    .section-head.center, .center { text-align: center; margin-left: auto; margin-right: auto; }
    .section-head h2 { margin-bottom: 20px; }
    .section-head p { font-size: 19px; color: var(--slate); max-width: 620px; }
    .section-head.center p { margin-inline: auto; }
    .dark .section-head p, .field-green .section-head p, .on-dark .section-head p { color: var(--on-dark); }
    .section-note { font-size: 14px; color: var(--slate); margin-top: 20px; text-align: center; }
    .dark .section-note, .field-green .section-note { color: var(--on-dark); }

    /* ---------- Hero (accueil) ---------- */
    .hero { padding: clamp(56px, 8vw, 104px) 0 clamp(16px, 2vw, 24px); text-align: center; overflow: hidden; }
    .hero h1 { max-width: 980px; margin: 0 auto 24px; }
    .hero .lede { margin: 0 auto 32px; }
    .hero-actions { display: flex; flex-direction: column; align-items: center; gap: 20px; }
    .ui-stage { display: grid; grid-template-columns: 1fr 1.1fr 1fr; gap: 20px; align-items: end; max-width: 1040px; margin: 64px auto 0; }
    .ui-panel {
        position: relative; border-radius: var(--radius-media); padding: 28px 22px 22px; min-height: 420px;
        display: flex; flex-direction: column; align-items: center; text-align: center; overflow: hidden;
    }
    .ui-panel.tall { min-height: 480px; }
    .ui-panel .ui-label { font-size: 14px; font-weight: 500; opacity: .85; margin-top: 64px; }
    .ui-panel .ui-amount { font-size: clamp(34px, 3.4vw, 46px); font-weight: 700; letter-spacing: -0.03em; line-height: 1.1; margin: 6px 0 14px; font-variant-numeric: tabular-nums; }
    .ui-panel .ui-chip { font-size: 13px; font-weight: 600; padding: 7px 14px; border-radius: 10px; background: rgba(255,255,255,0.92); color: var(--ink); }
    .ui-panel .ui-row { margin-top: auto; width: 100%; }
    .tile-sun { background: var(--sun); color: var(--ink); }
    .tile-green { background: var(--green-deep); color: #fff; }
    .tile-ink { background: var(--ink); color: #fff; }
    .tile-sun .ui-chip { background: var(--ink); color: #fff; }
    .demo-tag { position: absolute; top: 16px; left: 16px; font-size: 12px; font-weight: 600; letter-spacing: 0.01em; padding: 4px 8px; border-radius: 6px; background: rgba(14,26,22,0.12); }
    .tile-green .demo-tag, .tile-ink .demo-tag { background: rgba(255,255,255,0.16); }
    @media (max-width: 860px) {
        /* Les trois cartes restent visibles : une rangée qui défile au doigt. */
        .ui-stage {
            display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; margin: 48px -24px 0;
            padding: 0 24px 8px; scrollbar-width: none; align-items: stretch;
        }
        .ui-stage::-webkit-scrollbar { display: none; }
        .ui-stage .ui-panel { flex: 0 0 88%; scroll-snap-align: center; min-height: 380px; padding: 24px 14px 14px; }
        .ui-stage .tx { padding: 10px 12px; gap: 10px; }
        .ui-stage .tx-icon { width: 32px; height: 32px; }
        .ui-stage .ui-panel.tall { order: -1; min-height: 380px; }
    }

    /* Ligne de transaction (puce blanche, comme dans l'app) */
    .tx {
        display: flex; align-items: center; gap: 12px; background: #fff; color: var(--ink); border-radius: 14px;
        padding: 12px 14px; text-align: left; box-shadow: 0 8px 20px -14px rgba(14,26,22,0.4);
    }
    .tx + .tx { margin-top: 8px; }
    .ui-panel .tx { transition: transform .25s var(--ease-out), box-shadow .25s var(--ease-out); }
    .ui-panel:hover .tx { transform: translateY(-3px); box-shadow: 0 16px 28px -18px rgba(14,26,22,0.55); }
    .ui-panel:hover .tx + .tx { transition-delay: 40ms; }
    @media (prefers-reduced-motion: reduce) {
        .ui-panel:hover .tx, .btn:active, nav.main a:active { transform: none; }
        .faq-item summary .plus { transition: background .2s ease; }
    }
    .tx-icon { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: var(--mint); color: var(--green-deep); }
    .tx-main { flex: 1; min-width: 0; }
    .tx-title { font-size: 14px; font-weight: 600; line-height: 1.3; }
    .tx-sub { font-size: 12.5px; color: var(--slate); }
    .tx-amount { font-size: 14px; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tx-amount.in { color: var(--green); }

    /* ---------- Bande des règles (à la place de preuves chiffrées) ---------- */
    .rules-strip { padding: clamp(56px, 7vw, 88px) 0; }
    .rules-strip .strip-title { text-align: center; color: var(--slate); font-size: 17px; margin-bottom: 40px; }
    .rules-line { list-style: none; margin: 0 auto; padding: 0; display: flex; flex-wrap: wrap; justify-content: center; gap: 14px 36px; max-width: 1040px; }
    .rules-line li { display: flex; align-items: center; gap: 10px; font-size: clamp(17px, 1.6vw, 20px); font-weight: 500; letter-spacing: -0.01em; }
    .rules-line svg { color: var(--green); flex-shrink: 0; }
    .rules-strip .partner-caption { margin: 36px 0 0; }

    /* ---------- Démonstration (reçu) + contrôle segmenté ---------- */
    .demo-stage { display: flex; flex-direction: column; align-items: center; gap: 28px; }
    .receipt {
        width: min(400px, 100%); background: #fff; color: var(--ink); border-radius: var(--radius-media);
        padding: 24px; box-shadow: 0 40px 80px -40px rgba(0,0,0,0.6); text-align: left;
    }
    .receipt-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .receipt-head .demo-tag { position: static; background: var(--mist-deep); color: var(--slate); }
    .receipt-title { font-size: 15px; font-weight: 600; color: var(--slate); }
    .receipt-amount { font-size: 40px; font-weight: 700; letter-spacing: -0.03em; font-variant-numeric: tabular-nums; margin: 2px 0 18px; }
    .receipt dl { margin: 0; border-top: 1px solid var(--line); }
    .receipt dl div { display: flex; justify-content: space-between; gap: 16px; padding: 11px 0; border-bottom: 1px solid var(--line); font-size: 15px; }
    .receipt dt { color: var(--slate); }
    .receipt dd { margin: 0; font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; }
    .status-steps { display: flex; flex-direction: column; gap: 10px; margin-top: 18px; }
    .status-step { display: flex; align-items: center; gap: 10px; font-size: 14.5px; font-weight: 600; transition: opacity .5s ease; }
    .status-dot { width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .status-step.pending .status-dot { background: #FFF1D6; }
    .status-step.pending .status-dot::after { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #B7790F; }
    @keyframes pendingPulse { 0% { box-shadow: 0 0 0 0 rgba(183,121,15,0.45); } 70% { box-shadow: 0 0 0 8px rgba(183,121,15,0); } 100% { box-shadow: 0 0 0 0 rgba(183,121,15,0); } }
    @keyframes checkPop { from { transform: scale(.4); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    .status-step.pending .status-dot { animation: pendingPulse 1.2s ease-out infinite; }
    .status-step.done .status-dot { animation: checkPop .35s var(--ease-out) both; }
    @media (prefers-reduced-motion: reduce) {
        .status-step.pending .status-dot, .status-step.done .status-dot { animation: none; }
    }
    .status-step.done .status-dot { background: var(--green); color: #fff; }
    .status-step.waiting { opacity: .35; }
    .status-step .when { margin-left: auto; font-weight: 500; font-size: 13px; color: var(--slate); }
    .segmented { display: inline-flex; gap: 6px; padding: 6px; border-radius: 16px; background: rgba(255,255,255,0.1); flex-wrap: wrap; justify-content: center; }
    .segmented button {
        min-height: 44px; padding: 10px 20px; border-radius: var(--radius-ctl); border: 0;
        background: transparent; color: #fff; font-size: 15.5px; font-weight: 600; cursor: pointer; transition: background .15s, color .15s;
    }
    .segmented button:hover { background: rgba(255,255,255,0.12); }
    .segmented button[aria-selected="true"] { background: #fff; color: var(--ink); }
    /* Avec JavaScript : un fond unique qui glisse d'un onglet à l'autre. */
    .segmented.has-indicator { position: relative; }
    .segmented.has-indicator button { position: relative; z-index: 1; transition: color .25s ease; }
    .segmented.has-indicator button[aria-selected="true"] { background: transparent; }
    .seg-indicator {
        position: absolute; top: 0; left: 0; z-index: 0; border-radius: var(--radius-ctl); background: #fff;
        transition: transform .35s var(--ease-out), width .35s var(--ease-out); pointer-events: none;
    }
    .segmented.light .seg-indicator { background: var(--ink); }
    .seg-indicator.no-anim { transition: none; }
    @media (prefers-reduced-motion: reduce) { .seg-indicator { transition: none; } }
    @keyframes panelEnter { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    .panel-enter { animation: panelEnter .35s var(--ease-out) both; }
    .segmented.light { background: var(--mist-deep); }
    .segmented.light button { color: var(--ink); }
    .segmented.light button:hover { background: rgba(14,26,22,0.06); }
    .segmented.light button[aria-selected="true"] { background: var(--ink); color: #fff; }
    [role="tabpanel"][hidden] { display: none; }

    /* ---------- Poches (aplat vert) ---------- */
    .pocket-card {
        width: min(440px, 100%); margin: 0 auto; border-radius: var(--radius-media); background: var(--mint); color: var(--ink);
        padding: 28px; text-align: left; box-shadow: 0 40px 80px -40px rgba(0,0,0,0.5);
    }
    .pocket-card .pocket-name { font-size: 15px; font-weight: 600; color: var(--green-deep); display: flex; justify-content: space-between; gap: 12px; }
    .pocket-card .pocket-name .demo-tag { position: static; }
    .pocket-card .pocket-amount { font-size: 44px; font-weight: 700; letter-spacing: -0.03em; font-variant-numeric: tabular-nums; margin: 4px 0 18px; }
    .pocket-meter { height: 8px; border-radius: 6px; background: rgba(5,97,58,0.16); overflow: hidden; }
    .pocket-meter span { display: block; height: 100%; background: var(--green-deep); border-radius: 6px; transform-origin: left center; }
    @keyframes meterFill { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    .pocket-meter span.fill { animation: meterFill .8s var(--ease-out) both; }
    .pocket-meta { display: flex; justify-content: space-between; font-size: 13.5px; color: var(--slate); margin-top: 10px; font-variant-numeric: tabular-nums; }
    .pocket-lock { display: flex; align-items: center; gap: 8px; margin-top: 18px; font-size: 14px; font-weight: 600; }

    /* ---------- Section texte / interface ---------- */
    .split { display: grid; grid-template-columns: 1fr 1fr; gap: clamp(40px, 6vw, 96px); align-items: center; }
    .split h2 { margin-bottom: 20px; }
    .split .lede { color: var(--slate); margin-bottom: 28px; }
    .dark .split .lede { color: var(--on-dark); }
    @media (max-width: 860px) { .split { grid-template-columns: 1fr; } }
    .fx-card { width: min(460px, 100%); margin: 0 auto; background: #fff; border: 1px solid var(--line); border-radius: var(--radius-media); padding: 26px; box-shadow: 0 40px 80px -48px rgba(14,26,22,0.45); }
    .fx-card .receipt-head { margin-bottom: 16px; }
    .fx-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px; border-radius: 14px; background: var(--mist); }
    .fx-row + .fx-row { margin-top: 10px; }
    .fx-row .ccy { display: flex; align-items: center; gap: 10px; font-weight: 600; }
    .fx-row .ccy span { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11.5px; font-weight: 700; background: var(--ink); color: #fff; }
    .fx-row .val { font-size: 26px; font-weight: 700; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; white-space: nowrap; }
    @media (max-width: 480px) { .fx-row { padding: 14px; } .fx-row .val { font-size: 21px; } .fx-row .ccy { font-size: 14.5px; } }
    .fx-rate { display: flex; justify-content: space-between; gap: 12px; font-size: 14px; color: var(--slate); margin-top: 16px; padding: 0 4px; font-variant-numeric: tabular-nums; }
    .fx-rate strong { color: var(--ink); }

    /* ---------- Sessions (fragment de l'app) ---------- */
    .session-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 4px; border-top: 1px solid var(--line); }
    .session-row strong { display: block; font-size: 15.5px; font-weight: 600; }
    .session-row span { font-size: 13.5px; color: var(--slate); }
    .session-row .session-state { font-size: 13px; font-weight: 600; color: var(--green-deep); background: var(--mint); padding: 4px 10px; border-radius: 8px; }
    .session-row .session-revoke { font-size: 13.5px; font-weight: 600; color: #B3261E; border: 1.5px solid #E7B4AF; padding: 6px 12px; border-radius: 10px; }
    .session-note { font-size: 13.5px; color: var(--slate); margin-top: 12px; padding: 0 4px; }

    /* ---------- Fragments de sécurité (page Sécurité) ---------- */
    .pin-dots { display: flex; gap: 12px; justify-content: center; margin: 18px 0 8px; }
    .pin-dots span { width: 16px; height: 16px; border-radius: 50%; background: var(--ink); }
    .pin-dots span.empty { background: transparent; border: 2px solid var(--field-border); }
    .kyc-row { display: flex; align-items: center; gap: 12px; padding: 14px; border-radius: 14px; background: var(--mist); }
    .kyc-row + .kyc-row { margin-top: 10px; }
    .kyc-row strong { display: block; font-size: 15px; }
    .kyc-row span { font-size: 13.5px; color: var(--slate); }
    .kyc-row .tx-icon { background: var(--mint); }
    .block-confirm { text-align: center; }
    .block-confirm h3 { font-size: 20px; margin: 6px 0 8px; }
    .block-confirm p { font-size: 14.5px; color: var(--slate); margin-bottom: 18px; }
    .block-confirm .fake-btn { display: block; width: 100%; padding: 14px; border-radius: var(--radius-ctl); background: #B3261E; color: #fff; font-weight: 600; }

    /* ---------- Statut des services (cartes sur fond encre) ---------- */
    .status-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media (max-width: 860px) { .status-grid { grid-template-columns: 1fr; } }
    .status-col { background: var(--ink-2); border-radius: var(--radius-media); padding: 32px; }
    .status-col h3 { font-size: 24px; letter-spacing: -0.02em; margin-bottom: 8px; color: #fff; }
    .status-col > p { color: var(--on-dark); font-size: 15.5px; margin-bottom: 20px; }
    .status-col ul { list-style: none; margin: 0; padding: 0; }
    .status-col li { display: flex; align-items: center; gap: 12px; padding: 14px 0; border-top: 1px solid rgba(255,255,255,0.1); font-weight: 500; }
    .status-col li svg { flex-shrink: 0; }

    /* ---------- Marque « Bientôt » ---------- */
    .value-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .soon-tag {
        display: inline-block; margin-left: 6px; padding: 2px 8px; border-radius: 6px; vertical-align: 2px;
        background: var(--mist-deep); color: var(--slate); font-size: 12px; font-weight: 600; letter-spacing: 0.01em;
    }
    .dark .soon-tag, .on-dark .soon-tag { background: rgba(255,255,255,0.12); color: var(--on-dark); }

    /* Liste à puces cochées */
    .check-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px; }
    .check-list li { display: flex; gap: 10px; font-size: 16px; font-weight: 500; }
    .check-list svg { flex-shrink: 0; margin-top: 2px; }

    /* ---------- Fonctionnalités : navigation et sections détaillées ---------- */
    .feature-nav { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; }
    .feature-nav a {
        display: inline-flex; align-items: center; gap: 9px; min-height: 44px; padding: 8px 16px 8px 8px; border-radius: var(--radius-ctl);
        background: var(--mist); text-decoration: none; color: var(--ink); font-size: 15px; font-weight: 600; transition: background .15s;
    }
    .feature-nav a:hover { background: var(--mist-deep); }
    .feature-nav-icon { width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .deep-dive { display: grid; grid-template-columns: 1fr 1fr; gap: clamp(40px, 6vw, 96px); align-items: center; scroll-margin-top: 120px; }
    .deep-dive + .deep-dive { margin-top: clamp(72px, 9vw, 120px); }
    .deep-dive.reverse .deep-visual { order: -1; }
    @media (max-width: 860px) { .deep-dive { grid-template-columns: 1fr; } .deep-dive.reverse .deep-visual { order: 0; } }
    .deep-dive h2 { font-size: clamp(30px, 3.6vw, 44px); margin-bottom: 16px; }
    .deep-dive p.desc { font-size: 18px; color: var(--slate); margin-bottom: 24px; }
    .deep-visual { border-radius: var(--radius-media); min-height: 440px; padding: 40px 24px; display: flex; align-items: center; justify-content: center; }
    /* Liste de textes séparés par un filet : pas de cartes à icône. */
    .text-list { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0 40px; }
    .text-list.two { grid-template-columns: repeat(2, 1fr); }
    @media (max-width: 860px) { .text-list, .text-list.two { grid-template-columns: 1fr; } }
    .text-list > div { border-top: 1.5px solid var(--ink); padding: 22px 0 32px; scroll-margin-top: 120px; }
    .dark .text-list > div, .field-green .text-list > div { border-top-color: rgba(255,255,255,0.55); }
    .field-green .text-list h3 { color: #fff; }
    .text-list h3 { font-size: 21px; margin-bottom: 8px; }
    .text-list p { color: var(--slate); font-size: 16px; }
    .dark .text-list p, .field-green .text-list p { color: var(--on-dark); }

    /* ---------- Sécurité : étapes ---------- */
    .timeline { max-width: 1000px; margin: 0 auto; display: flex; flex-direction: column; }
    .timeline-item { display: grid; grid-template-columns: 1.1fr 1fr; gap: clamp(28px, 4vw, 56px); align-items: center; padding: clamp(32px, 4vw, 48px) 0; border-top: 1.5px solid var(--ink); scroll-margin-top: 120px; }
    .timeline-item .fx-card { box-shadow: 0 24px 48px -32px rgba(14,26,22,0.35); }
    .timeline-marker { width: 56px; height: 56px; border-radius: 16px; }
    .timeline-content h2 { font-size: clamp(22px, 2.4vw, 28px); letter-spacing: -0.02em; margin-bottom: 10px; }
    .timeline-content p.desc { color: var(--slate); margin-bottom: 16px; }
    @media (max-width: 860px) { .timeline-item { grid-template-columns: 1fr; padding: 28px 0; } }

    /* ---------- Étapes ---------- */
    .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    @media (max-width: 860px) { .steps { grid-template-columns: 1fr; } }
    .step { background: #fff; border-radius: var(--radius-card); padding: 28px; }
    .step .num { font-size: 15px; font-weight: 700; color: var(--green); margin-bottom: 40px; font-variant-numeric: tabular-nums; }
    .step h3 { font-size: 21px; margin-bottom: 8px; }
    .step p { font-size: 16px; color: var(--slate); }

    /* ---------- FAQ ---------- */
    .faq-item { border-bottom: 1px solid var(--line); }
    .faq-item summary { list-style: none; cursor: pointer; padding: 24px 4px; display: flex; align-items: center; justify-content: space-between; gap: 16px; font-weight: 600; font-size: 19px; letter-spacing: -0.01em; }
    .faq-item summary::-webkit-details-marker { display: none; }
    .faq-item summary .plus { flex-shrink: 0; width: 28px; height: 28px; border-radius: 8px; background: var(--mist); position: relative; transition: background .2s ease, transform .3s var(--ease-out); }
    .faq-item summary:hover .plus { background: var(--mist-deep); }
    .faq-item[open] summary .plus { transform: rotate(180deg); }
    /* Ouverture en douceur là où le navigateur sait animer la hauteur auto. */
    @supports (interpolate-size: allow-keywords) {
        .faq-item { interpolate-size: allow-keywords; }
        .faq-item::details-content { height: 0; overflow: clip; transition: height .35s var(--ease-out), content-visibility .35s allow-discrete; }
        .faq-item[open]::details-content { height: auto; }
        @media (prefers-reduced-motion: reduce) { .faq-item::details-content { transition: none; } }
    }
    .faq-item summary .plus::before, .faq-item summary .plus::after { content: ""; position: absolute; background: var(--ink); border-radius: 2px; }
    .faq-item summary .plus::before { top: 50%; left: 8px; right: 8px; height: 2px; transform: translateY(-50%); }
    .faq-item summary .plus::after { left: 50%; top: 8px; bottom: 8px; width: 2px; transform: translateX(-50%); transition: opacity .15s; }
    .faq-item[open] summary .plus::after { opacity: 0; }
    .faq-item p { margin: 0 0 24px; padding-right: 44px; color: var(--slate); font-size: 17px; max-width: 680px; }

    /* ---------- Bandeau final ---------- */
    .cta-band { background: var(--green-deep); color: #fff; border-radius: var(--radius-media); padding: clamp(48px, 7vw, 88px) 24px; text-align: center; }
    .cta-band h2 { color: #fff; margin: 0 auto 16px; max-width: 760px; }
    .cta-band p { color: var(--on-dark); max-width: 560px; margin: 0 auto 32px; font-size: 18px; }
    .final-cta { text-align: center; }
    .final-cta h2 { max-width: 820px; margin: 0 auto 20px; }
    .final-cta p.lede { margin: 0 auto 32px; color: var(--slate); }

    /* ---------- Badges des magasins ---------- */
    .store-badges { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }
    .store-badge {
        display: inline-flex; align-items: center; gap: 12px; background: var(--ink); color: #fff; min-height: 56px;
        border: 1.5px solid var(--ink); border-radius: 14px; padding: 10px 22px 10px 18px; text-decoration: none; transition: background .15s;
    }
    .store-badge:hover { background: #24332D; }
    .store-badge svg { width: 26px; height: 26px; flex-shrink: 0; }
    .store-badge span { display: flex; flex-direction: column; line-height: 1.15; text-align: left; }
    .store-badge small { font-size: 12px; font-weight: 500; color: rgba(255,255,255,0.8); }
    .store-badge strong { font-size: 19px; font-weight: 600; letter-spacing: -0.01em; }
    /* Magasin pas encore ouvert : badge non cliquable, en pointillés. */
    .store-badge.is-soon { background: transparent; color: var(--ink); border: 1.5px dashed var(--field-border); cursor: default; }
    .store-badge.is-soon:hover { background: transparent; }
    .store-badge.is-soon small { color: var(--slate); }
    .store-badge.is-soon svg path { fill: currentColor; }
    .cta-band .store-badge.is-soon, .dark .store-badge.is-soon, .field-green .store-badge.is-soon { color: #fff; border-color: rgba(255,255,255,0.55); }
    .cta-band .store-badge.is-soon small, .dark .store-badge.is-soon small, .field-green .store-badge.is-soon small { color: var(--on-dark); }

    /* ---------- Opérateurs prévus ---------- */
    .partner-caption { text-align: center; font-size: 14px; font-weight: 500; color: var(--slate); margin-bottom: 18px; }

    /* ---------- En-têtes des pages intérieures ---------- */
    .page-hero { padding: clamp(64px, 9vw, 120px) 0 clamp(40px, 5vw, 64px); text-align: center; }
    .page-hero h1 { max-width: 920px; margin: 0 auto 20px; }
    .page-hero p.lede { margin: 0 auto; color: var(--slate); }
    .page-hero.compact h1 { font-size: clamp(38px, 5vw, 60px); }

    /* ---------- À propos ---------- */
    .mission-block { max-width: 880px; margin: 0 auto; text-align: center; }
    .mission-lead { font-size: clamp(28px, 3.4vw, 44px); line-height: 1.15; letter-spacing: -0.025em; font-weight: 600; margin: 0 0 24px; text-wrap: balance; }
    .mission-sub { font-size: 19px; color: var(--slate); line-height: 1.6; max-width: 680px; margin: 0 auto; }

    /* ---------- Contact ---------- */
    .contact-grid { display: grid; grid-template-columns: 0.9fr 1.25fr; gap: 20px; align-items: start; }
    @media (max-width: 860px) { .contact-grid { grid-template-columns: 1fr; } }
    .contact-panel { border-radius: var(--radius-media); padding: 36px; background: var(--ink); color: #fff; }
    .contact-panel h2 { font-size: 28px; letter-spacing: -0.02em; margin-bottom: 8px; color: #fff; }
    .contact-panel > p.desc { color: var(--on-dark); font-size: 16px; margin: 0 0 32px; }
    .contact-item { display: flex; gap: 16px; align-items: flex-start; }
    .contact-item + .contact-item { margin-top: 26px; }
    .contact-item h3 { font-size: 17px; margin: 0 0 4px; color: #fff; }
    .contact-item p { font-size: 15.5px; color: var(--on-dark); }
    .contact-item a { color: #fff; font-weight: 600; }
    .contact-panel .value-icon { background: rgba(255,255,255,0.1) !important; }
    .contact-form-card { background: var(--mist); border-radius: var(--radius-media); padding: 36px; }
    @media (max-width: 600px) { .contact-panel, .contact-form-card { padding: 26px; } }
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
    @media (max-width: 600px) { .form-row-2 { grid-template-columns: 1fr; } }
    .form-field { display: flex; flex-direction: column; gap: 8px; margin-bottom: 20px; }
    .form-field label { font-size: 15px; font-weight: 600; }
    .form-field input, .form-field textarea, .form-field select {
        font-family: var(--font); font-size: 16px; padding: 14px 16px; border-radius: var(--radius-ctl);
        border: 1.5px solid var(--field-border); background: #fff; color: var(--ink); resize: vertical; min-height: 50px;
    }
    .form-field input:focus-visible, .form-field textarea:focus-visible { outline: 2.5px solid var(--green); outline-offset: 1px; border-color: var(--ink); }
    .form-field.has-error input, .form-field.has-error textarea { border-color: #B3261E; }
    .field-error { color: #B3261E; font-size: 14px; font-weight: 600; }
    .form-note { font-size: 14px; color: var(--slate); margin: 16px 0 0; }
    .form-note a { color: var(--green); }
    .alert-success { background: var(--mint); color: var(--green-deep); padding: 16px 20px; border-radius: var(--radius-ctl); font-weight: 600; margin-bottom: 20px; }

    /* ---------- Pages légales ---------- */
    .legal-content { color: var(--ink); font-size: 17px; line-height: 1.7; padding-bottom: 64px; }
    .legal-content h2 { font-size: 26px; letter-spacing: -0.02em; margin: 48px 0 14px; }
    .legal-content h2:first-child { margin-top: 0; }
    .legal-content h3 { font-size: 20px; margin: 28px 0 10px; }
    .legal-content p { margin: 0 0 16px; color: var(--slate); }
    .legal-content ul, .legal-content ol { margin: 0 0 16px; padding-left: 22px; color: var(--slate); }
    .legal-content li { margin-bottom: 8px; }
    .legal-content a { color: var(--green); }
    .legal-content strong { color: var(--ink); }

    /* ---------- Pied de page ---------- */
    .site-footer { background: var(--ink); color: #fff; padding: 80px 0 36px; }
    .site-footer .logo { color: #fff; }
    .footer-grid { display: grid; grid-template-columns: 1.4fr repeat(4, 1fr); gap: 32px; margin-bottom: 56px; }
    @media (max-width: 900px) { .footer-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 520px) { .footer-grid { grid-template-columns: 1fr; } }
    .footer-brand .logo { margin-bottom: 16px; }
    .footer-brand p { color: var(--on-dark); font-size: 15px; max-width: 300px; margin: 0 0 22px; }
    .footer-social { display: flex; gap: 10px; }
    .footer-social a { width: 40px; height: 40px; border-radius: 10px; background: var(--ink-3); color: #fff; display: flex; align-items: center; justify-content: center; }
    .footer-col h2 { font-size: 14px; font-weight: 600; letter-spacing: 0; margin: 0 0 18px; color: var(--on-dark); }
    .footer-col ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px; }
    .footer-col a { font-size: 15.5px; text-decoration: none; color: #fff; }
    .footer-col a { text-decoration: underline; text-decoration-color: transparent; text-underline-offset: 4px; transition: text-decoration-color .2s ease; }
    .footer-col a:hover { text-decoration-color: currentColor; }
    .footer-soon { font-size: 15.5px; color: var(--on-dark); }
    .footer-bottom { border-top: 1px solid rgba(255,255,255,0.12); padding-top: 28px; display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px; }
    .footer-bottom p { margin: 0; font-size: 14px; color: var(--on-dark); }
</style>
