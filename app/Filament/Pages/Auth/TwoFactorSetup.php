<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\AdminTwoFactor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

// Première configuration de la double authentification : le membre du
// staff scanne le QR code avec son application, puis confirme avec un code.
class TwoFactorSetup extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'two-factor-setup';

    protected static ?string $title = 'Activer la double authentification';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.auth.two-factor-setup';

    private const SESSION_SECRET = 'admin_two_factor_pending_secret';

    /** @var array<string, mixed> */
    public array $data = [];

    public string $qrCodeSvg = '';

    public string $secret = '';

    public function mount(): void
    {
        /** @var User $user */
        $user = auth()->user();
        if ($user->hasTwoFactorEnabled()) {
            $this->redirect(TwoFactorChallenge::getUrl());

            return;
        }

        $service = app(AdminTwoFactor::class);
        $this->secret = session(self::SESSION_SECRET) ?? $service->generateSecret();
        session()->put(self::SESSION_SECRET, $this->secret);
        $this->qrCodeSvg = $service->qrCodeSvg($user, $this->secret);
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('code')
                    ->label('Code à 6 chiffres affiché par l\'application')
                    ->required()
                    ->autocomplete('one-time-code')
                    ->extraInputAttributes(['inputmode' => 'numeric'])
                    ->maxLength(10),
            ])
            ->statePath('data');
    }

    public function confirm(): void
    {
        $this->resetErrorBag();
        /** @var User $user */
        $user = auth()->user();
        $key = 'admin-2fa-setup:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['data.code' => 'Trop de tentatives. Réessayez dans une minute.']);
        }

        $secret = (string) session(self::SESSION_SECRET);
        if ($secret === '' || ! app(AdminTwoFactor::class)->verify($secret, (string) ($this->data['code'] ?? ''))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['data.code' => 'Code incorrect. Vérifiez l\'heure de votre téléphone et réessayez.']);
        }

        RateLimiter::clear($key);
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();
        session()->forget(self::SESSION_SECRET);
        AdminTwoFactor::markPassed($user);

        Notification::make()->title('Double authentification activée')->success()->send();
        $this->redirect(filament()->getUrl());
    }
}
