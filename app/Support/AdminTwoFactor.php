<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

// Double authentification du back-office (codes TOTP à 6 chiffres, compatibles
// Google Authenticator, Microsoft Authenticator, 1Password…).
class AdminTwoFactor
{
    private const SESSION_KEY = 'admin_two_factor_passed';

    public function __construct(private readonly Google2FA $google2fa = new Google2FA) {}

    public static function required(): bool
    {
        return (bool) config('admin.two_factor_required');
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        return strlen($code) === 6 && $this->google2fa->verifyKey($secret, $code, 1);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $url = $this->google2fa->getQRCodeUrl('IPCash Admin', $user->email, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd));

        return $writer->writeString($url);
    }

    public static function markPassed(User $user): void
    {
        session()->put(self::SESSION_KEY, $user->getKey());
    }

    public static function passed(User $user): bool
    {
        return session(self::SESSION_KEY) === $user->getKey();
    }
}
