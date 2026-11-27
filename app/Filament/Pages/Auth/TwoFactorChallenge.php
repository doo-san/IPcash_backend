<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\AdminTwoFactor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

// Code de double authentification demandé à chaque connexion au back-office.
class TwoFactorChallenge extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'two-factor-challenge';

    protected static ?string $title = 'Code de vérification';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.auth.two-factor-challenge';

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(): void
    {
        /** @var User $user */
        $user = auth()->user();
        if (! $user->hasTwoFactorEnabled()) {
            $this->redirect(TwoFactorSetup::getUrl());

            return;
        }
        if (AdminTwoFactor::passed($user)) {
            $this->redirect(filament()->getUrl());

            return;
        }
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('code')
                    ->label('Code à 6 chiffres de votre application d\'authentification')
                    ->required()
                    ->autofocus()
                    ->autocomplete('one-time-code')
                    ->extraInputAttributes(['inputmode' => 'numeric'])
                    ->maxLength(10),
            ])
            ->statePath('data');
    }

    public function verify(): void
    {
        $this->resetErrorBag();
        /** @var User $user */
        $user = auth()->user();
        $key = 'admin-2fa-challenge:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['data.code' => 'Trop de tentatives. Réessayez dans une minute.']);
        }

        if (! app(AdminTwoFactor::class)->verify((string) $user->two_factor_secret, (string) ($this->data['code'] ?? ''))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['data.code' => 'Code incorrect.']);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        AdminTwoFactor::markPassed($user);
        $this->redirect(filament()->getUrl());
    }
}
