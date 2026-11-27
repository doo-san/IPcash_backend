<?php

namespace App\Http\Middleware;

use App\Enums\KycVerificationStatus;
use App\Models\Account;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Toute opération qui déplace de l'argent exige une identité vérifiée,
// côté serveur : le blocage de l'app (computeAuthRedirect) ne suffit pas,
// un client modifié ou un appel direct à l'API le contournerait.
class EnsureKycVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();
        if (! $account instanceof Account || $account->kyc_status !== KycVerificationStatus::Verified) {
            return response()->json([
                'code' => 'KYC_REQUIRED',
                'message' => 'Vérification d\'identité requise pour cette opération.',
            ], 403);
        }

        return $next($request);
    }
}
