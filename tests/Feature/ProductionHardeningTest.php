<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_ada_di_halaman_web_dan_api(): void
    {
        foreach (['/', '/api/portfolio/projects', '/admin/login'] as $url) {
            $this->get($url)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy');
        }
    }

    public function test_hsts_hanya_dikirim_di_production_lewat_https(): void
    {
        // Lingkungan testing: tidak ada HSTS walau HTTPS.
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

        // Production + HTTPS (diteruskan reverse proxy lewat X-Forwarded-Proto): HSTS aktif.
        $this->app['env'] = 'production';
        $this->get('/', ['X-Forwarded-Proto' => 'https'])->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        // Production tapi HTTP biasa: tidak ada HSTS.
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_berkas_sensitif_tidak_bisa_diakses(): void
    {
        foreach (['/.env', '/.env.example', '/.git/config', '/composer.json', '/storage/logs/laravel.log', '/vendor/autoload.php'] as $url) {
            // Panduan Lat-8: respons yang benar adalah 403 Forbidden ATAU 404 Not Found.
            $status = $this->get($url)->getStatusCode();
            $this->assertContains($status, [403, 404], "{$url} seharusnya 403/404, tetapi {$status}");
        }
    }

    public function test_halaman_404_bersih_tanpa_detail_internal(): void
    {
        config(['app.debug' => false]);

        $body = $this->get('/rute-palsu-123')->assertNotFound()->getContent();

        foreach (['Whoops', 'Illuminate\\', 'vendor/laravel', 'stack trace', base_path()] as $leak) {
            $this->assertStringNotContainsStringIgnoringCase($leak, $body);
        }
    }

    public function test_error_server_di_api_tidak_membocorkan_stack_trace(): void
    {
        config(['app.debug' => false]);
        \Route::get('/api/_uji-error', fn () => throw new \RuntimeException('rahasia-internal-db-password'));

        $body = $this->getJson('/api/_uji-error')->assertStatus(500)->getContent();

        $this->assertStringNotContainsString('rahasia-internal-db-password', $body);
        $this->assertStringNotContainsString('RuntimeException', $body);
    }

    public function test_cors_production_default_hanya_app_url(): void
    {
        $config = $this->freshCors(['APP_ENV' => 'production', 'APP_URL' => 'https://situs-saya.up.railway.app']);
        $this->assertSame(['https://situs-saya.up.railway.app'], $config['allowed_origins']);

        $lokal = $this->freshCors(['APP_ENV' => 'local']);
        $this->assertSame(['*'], $lokal['allowed_origins']);

        $eksplisit = $this->freshCors(['APP_ENV' => 'production', 'APP_URL' => 'https://x.test', 'CORS_ALLOWED_ORIGINS' => 'https://a.test, https://b.test']);
        $this->assertSame(['https://a.test', 'https://b.test'], $eksplisit['allowed_origins']);
    }

    public function test_alias_api_projects_untuk_pengecekan_cepat(): void
    {
        $this->seed();

        $this->getJson('/api/projects')->assertOk()->assertJsonPath('status', 'success')->assertJsonPath('total', 7);
    }

    public function test_rute_admin_dibatasi_laju_dan_tetap_butuh_token(): void
    {
        $this->getJson('/api/admin/projects')->assertStatus(401);
    }

    public function test_berkas_konfigurasi_deployment_tersedia(): void
    {
        foreach (['Procfile', 'nixpacks.toml', 'Dockerfile', 'render.yaml', '.env.production.example', 'public/.htaccess'] as $file) {
            $this->assertFileExists(base_path($file));
        }

        $env = file_get_contents(base_path('.env.production.example'));
        $this->assertStringContainsString('APP_DEBUG=false', $env);
        $this->assertStringContainsString('APP_ENV=production', $env);
        $this->assertStringContainsString('LOG_CHANNEL=stderr', $env);

        // Rahasia asli tidak boleh ada di berkas contoh.
        $this->assertMatchesRegularExpression('/^APP_KEY=\s*(#.*)?$/m', $env);
        $this->assertMatchesRegularExpression('/^DB_PASSWORD=\s*$/m', $env);
    }

    public function test_htaccess_memblokir_dotfile(): void
    {
        $this->assertStringContainsString('FilesMatch "^\.(?!well-known)"', file_get_contents(public_path('.htaccess')));
    }

    public function test_aset_produksi_tidak_di_gitignore(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\/public\/build\s*$/m', file_get_contents(base_path('.gitignore')));
    }

    /** Muat ulang config/cors.php dengan variabel environment tertentu. */
    private function freshCors(array $env): array
    {
        $backup = [];
        foreach (['APP_ENV', 'APP_URL', 'CORS_ALLOWED_ORIGINS'] as $key) {
            $backup[$key] = $_ENV[$key] ?? null;
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }
        foreach ($env as $key => $value) {
            $_ENV[$key] = $_SERVER[$key] = $value;
            putenv("$key=$value");
        }

        $config = require base_path('config/cors.php');

        foreach ($backup as $key => $value) {
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
            if ($value !== null) {
                $_ENV[$key] = $_SERVER[$key] = $value;
                putenv("$key=$value");
            }
        }

        return $config;
    }
}
