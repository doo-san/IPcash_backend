<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Derrière le proxy de l'hébergeur, l'IP du client et le schéma https
// doivent venir des en-têtes X-Forwarded-* quand TRUSTED_PROXIES est réglé.
class TrustedProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('TRUSTED_PROXIES=*');
        $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = '*';
        parent::setUp();

        Route::get('/_test/client', fn () => [
            'ip' => request()->ip(),
            'secure' => request()->secure(),
        ]);
    }

    protected function tearDown(): void
    {
        putenv('TRUSTED_PROXIES');
        unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
        parent::tearDown();
    }

    public function test_the_real_client_ip_and_https_come_from_the_proxy_headers(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders([
                'X-Forwarded-For' => '41.82.10.20',
                'X-Forwarded-Proto' => 'https',
            ])
            ->getJson('/_test/client')
            ->assertJson(['ip' => '41.82.10.20', 'secure' => true]);
    }
}
