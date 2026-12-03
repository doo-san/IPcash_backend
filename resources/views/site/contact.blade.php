<x-site-layout :title="site_setting('seo_contact_title')" :description="site_setting('seo_contact_description')">

    @php
        $icons = [
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'phone' => '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
        ];
        $iconSvg = fn (string $key, int $size = 20, string $stroke = '#fff') => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.$stroke.'" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$key].'</svg>';
    @endphp

    <section class="page-hero compact">
        <div class="wrap reveal">
            <h1>{{ site_content('contact', 'hero_title') }}</h1>
        </div>
    </section>

    <section class="tight" style="padding-top:0;">
        <div class="wrap">
            <div class="contact-grid">
                <div class="reveal contact-panel">
                    <h2>{{ site_content('contact', 'panel_heading') }}</h2>
                    <p class="desc">{{ site_content('contact', 'panel_subheading') }}</p>
                    @php
                        $channels = array_filter([
                            'email' => site_setting('contact_email'),
                            'phone' => site_setting('contact_phone'),
                            'whatsapp' => site_setting('contact_whatsapp'),
                        ], fn ($value) => filled($value));
                    @endphp
                    <div class="contact-item">
                        <div class="value-icon" style="background:var(--green);">{!! $iconSvg('mail') !!}</div>
                        <div>
                            <h3>Réponse par e-mail</h3>
                            <p>Nous vous répondons à l'adresse que vous indiquez dans le formulaire.</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="value-icon" style="background:var(--green-deep);">{!! $iconSvg('clock') !!}</div>
                        <div>
                            <h3>Délai de réponse</h3>
                            <p>Nous répondons généralement sous quelques jours ouvrés.</p>
                        </div>
                    </div>
                    @if ($channels)
                        <div class="contact-item">
                            <div class="value-icon" style="background:var(--ink);">{!! $iconSvg('phone') !!}</div>
                            <div>
                                <h3>Nous joindre directement</h3>
                                <p>
                                    @isset($channels['email'])<a href="mailto:{{ $channels['email'] }}">{{ $channels['email'] }}</a><br>@endisset
                                    @isset($channels['phone'])Téléphone : <a href="tel:{{ preg_replace('/\s+/', '', $channels['phone']) }}">{{ $channels['phone'] }}</a><br>@endisset
                                    @isset($channels['whatsapp'])WhatsApp : <a href="https://wa.me/{{ preg_replace('/\D+/', '', $channels['whatsapp']) }}" rel="noopener">{{ $channels['whatsapp'] }}</a>@endisset
                                </p>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="reveal">
                    @if (session('contactSent'))
                        <div class="alert-success" role="status">Message envoyé. Merci, nous vous répondrons bientôt.</div>
                    @endif
                    <div class="contact-form-card">
                        <form method="POST" action="{{ route('site.contact.store') }}">
                            @csrf
                            <div class="form-row-2">
                                <div class="form-field @error('name') has-error @enderror">
                                    <label for="name">Nom complet</label>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                                    @error('name') <span class="field-error" id="name-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="form-field @error('email') has-error @enderror">
                                    <label for="email">E-mail</label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                    @error('email') <span class="field-error" id="email-error">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="form-field @error('subject') has-error @enderror">
                                    <label for="subject">Sujet</label>
                                    <input type="text" id="subject" name="subject" value="{{ old('subject') }}" required @error('subject') aria-invalid="true" aria-describedby="subject-error" @enderror>
                                    @error('subject') <span class="field-error" id="subject-error">{{ $message }}</span> @enderror
                                </div>
                            <div class="form-field @error('message') has-error @enderror">
                                    <label for="message">Message</label>
                                    <textarea id="message" name="message" rows="6" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                                    @error('message') <span class="field-error" id="message-error">{{ $message }}</span> @enderror
                                </div>
                            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                                Envoyer le message
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </button>
                        </form>
                        <p class="form-note">Votre nom et votre e-mail servent uniquement à vous répondre. Voir la <a href="{{ route('legal.show', 'confidentialite') }}">politique de confidentialité</a>.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

</x-site-layout>
