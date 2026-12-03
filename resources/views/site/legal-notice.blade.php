@php
    // Une information non encore renseignée dans l'admin est signalée comme
    // telle, jamais inventée ni passée sous silence.
    $missing = "Communiqué avant l'ouverture du service";
    $publisher = [
        'Raison sociale' => site_setting('company_name'),
        'Siège' => site_setting('company_address'),
        'RCCM' => site_setting('company_rccm'),
        'NINEA' => site_setting('company_ninea'),
        'Directeur de la publication' => site_setting('publication_director'),
    ];
    $contact = array_filter([
        'E-mail' => site_setting('contact_email'),
        'Téléphone' => site_setting('contact_phone'),
    ], fn ($value) => filled($value));
    $host = site_setting('hosting_provider');
@endphp
<x-site-layout title="Mentions légales">

    <section class="page-hero compact">
        <div class="wrap reveal">
            <h1>Mentions légales</h1>
        </div>
    </section>

    <section class="tight" style="padding-top:0;">
        <div class="wrap-narrow reveal legal-content">
            <h2>Éditeur du site</h2>
            <ul>
                @foreach ($publisher as $label => $value)
                    <li><strong>{{ $label }} :</strong> {!! filled($value) ? nl2br(e($value)) : e($missing) !!}</li>
                @endforeach
                @foreach ($contact as $label => $value)
                    <li><strong>{{ $label }} :</strong> {{ $value }}</li>
                @endforeach
            </ul>

            <h2>Statut du service</h2>
            <p>{{ site_setting('company_status') }}</p>
            <p>Aucun service de paiement n'est proposé au public sur ce site ni dans l'application tant que ce statut n'a pas changé.</p>

            <h2>Hébergement</h2>
            <p>{!! filled($host) ? nl2br(e($host)) : e($missing) !!}</p>

            <h2>Propriété intellectuelle</h2>
            <p>Les textes, logos et visuels de ce site appartiennent à {{ site_setting('company_name') }} ou à leurs propriétaires respectifs. Les noms des opérateurs mobile money cités sur ce site appartiennent à ces opérateurs ; les citer ne signifie pas qu'un partenariat est conclu.</p>

            <h2>Données personnelles</h2>
            <p>La façon dont nous traitons vos données est décrite dans la <a href="{{ route('legal.show', 'confidentialite') }}">politique de confidentialité</a>.</p>
        </div>
    </section>

</x-site-layout>
