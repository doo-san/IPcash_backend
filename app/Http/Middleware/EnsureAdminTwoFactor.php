<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AdminTwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Après la connexion par mot de passe, le back-office reste fermé tant que
// le code de double authentification n'a pas été saisi pour cette session ;
// un compte qui ne l'a pas encore configurée est envoyé vers la configuration.
class EnsureAdminTwoFactor
{
    private const OPEN_ROUTES = [
        'filament.admin.pages.two-factor-setup',
        'filament.admin.pages.two-factor-challenge',
        'filament.admin.auth.logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! AdminTwoFactor::required() || ! $user instanceof User || $request->routeIs(self::OPEN_ROUTES)) {
            return $next($request);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('filament.admin.pages.two-factor-setup');
        }

        if (! AdminTwoFactor::passed($user)) {
            return redirect()->route('filament.admin.pages.two-factor-challenge');
        }

        return $next($request);
    }
}
