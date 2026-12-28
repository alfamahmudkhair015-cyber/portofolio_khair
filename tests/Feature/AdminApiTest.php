<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email = 'admin@demo.com', string $password = 'password123')
    {
        return $this->postJson('/api/login', compact('email', 'password'));
    }

    private function authHeaders(): array
    {
        $this->seed(AdminSeeder::class);

        return ['Authorization' => 'Bearer '.$this->login()->json('data.token')];
    }

    /* ---------------- Autentikasi ---------------- */

    public function test_admin_seeder_membuat_akun_dengan_password_ter_hash_dan_idempoten(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@demo.com')->count());
        $user = User::where('email', 'admin@demo.com')->first();
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_login_sukses_mengembalikan_bearer_token(): void
    {
        $this->seed(AdminSeeder::class);

        $this->login()->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email']]]);
    }

    public function test_login_gagal_memberi_401_dengan_pesan_generik(): void
    {
        $this->seed(AdminSeeder::class);

        $salahPassword = $this->login('admin@demo.com', 'salah')->assertStatus(401);
        $emailTakTerdaftar = $this->login('hantu@demo.com', 'password123')->assertStatus(401);

        // Pesan identik: penyerang tidak bisa menebak email mana yang terdaftar.
        $this->assertSame($salahPassword->json('message'), $emailTakTerdaftar->json('message'));
    }

    public function test_login_validasi_422_dan_rate_limit_429(): void
    {
        $this->postJson('/api/login', [])->assertStatus(422)->assertJsonValidationErrors(['email', 'password']);

        $this->seed(AdminSeeder::class);
        for ($i = 0; $i < 5; $i++) {
            $this->login('admin@demo.com', 'salah');
        }
        $this->login()->assertStatus(429); // bahkan password benar ditolak saat dibatasi
    }

    public function test_rute_admin_menolak_tanpa_token_dan_token_palsu(): void
    {
        foreach (['/api/me', '/api/admin/projects', '/api/admin/skills', '/api/admin/messages'] as $url) {
            $this->getJson($url)->assertStatus(401)->assertJsonPath('status', 'error');
        }

        $this->getJson('/api/admin/projects', ['Authorization' => 'Bearer token-palsu-123'])->assertStatus(401);
        $this->postJson('/api/admin/projects', [])->assertStatus(401);
    }

    public function test_tanpa_header_accept_tetap_json_401_bukan_redirect(): void
    {
        $this->get('/api/admin/projects')->assertStatus(401)->assertHeader('Content-Type', 'application/json');
    }

    public function test_me_dan_logout_mencabut_token(): void
    {
        $headers = $this->authHeaders();

        $this->getJson('/api/me', $headers)->assertOk()->assertJsonPath('data.email', 'admin@demo.com');
        $this->postJson('/api/logout', [], $headers)->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Token yang sudah dicabut tidak berlaku lagi.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/me', $headers)->assertStatus(401);
    }

    public function test_token_memiliki_masa_kedaluwarsa(): void
    {
        $this->assertSame(1440, config('sanctum.expiration'));
        $this->authHeaders();
        $this->assertNotNull(\Laravel\Sanctum\PersonalAccessToken::first()->expires_at);
    }

    /* ---------------- CRUD Proyek ---------------- */

    public function test_crud_proyek_lengkap_dengan_relasi_skill(): void
    {
        $headers = $this->authHeaders();
        $skills = Skill::factory()->count(2)->create();

        $created = $this->postJson('/api/admin/projects', [
            'title' => 'Proyek Baru',
            'summary' => 'Ringkasan proyek baru',
            'description' => 'Deskripsi lengkap proyek baru untuk pengujian.',
            'demo_url' => 'https://contoh.dev',
            'is_featured' => true,
            'skill_ids' => $skills->pluck('id')->all(),
        ], $headers)->assertCreated()
            ->assertJsonPath('data.slug', 'proyek-baru')
            ->assertJsonCount(2, 'data.skills');

        $id = $created->json('data.id');
        $this->assertDatabaseCount('project_skill', 2);

        $this->getJson('/api/admin/projects', $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/admin/projects/{$id}", $headers)->assertOk()->assertJsonPath('data.title', 'Proyek Baru');

        $this->putJson("/api/admin/projects/{$id}", [
            'title' => 'Judul Diubah',
            'summary' => 'Ringkasan diubah',
            'description' => 'Deskripsi diubah untuk pengujian update.',
            'skill_ids' => [$skills[0]->id],
        ], $headers)->assertOk()->assertJsonPath('data.title', 'Judul Diubah')->assertJsonCount(1, 'data.skills');

        $this->assertDatabaseCount('project_skill', 1);

        // Terlihat juga di API publik
        $this->getJson('/api/portfolio/projects')->assertJsonPath('data.0.title', 'Judul Diubah');

        $this->deleteJson("/api/admin/projects/{$id}", [], $headers)->assertOk();
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_skill', 0);
        $this->getJson("/api/admin/projects/{$id}", $headers)->assertNotFound();
    }

    public function test_validasi_proyek_menolak_data_buruk_dan_url_berbahaya(): void
    {
        $headers = $this->authHeaders();

        $this->postJson('/api/admin/projects', [
            'title' => 'ab',
            'summary' => '',
            'description' => 'pendek',
            'demo_url' => 'javascript:alert(1)',
            'skill_ids' => [9999],
        ], $headers)->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors(['title', 'summary', 'description', 'demo_url', 'skill_ids.0']);
    }

    public function test_slug_otomatis_unik_dan_tag_html_dibuang(): void
    {
        $headers = $this->authHeaders();
        $body = ['title' => '<b>Sama</b> Judul', 'summary' => 'Ringkasan <script>x</script> aman', 'description' => 'Deskripsi cukup panjang untuk lolos validasi.'];

        $this->postJson('/api/admin/projects', $body, $headers)->assertCreated()->assertJsonPath('data.slug', 'sama-judul');
        $second = $this->postJson('/api/admin/projects', $body, $headers)->assertCreated();

        $this->assertSame('sama-judul-2', $second->json('data.slug'));
        $this->assertSame('Sama Judul', $second->json('data.title'));
        $this->assertStringNotContainsString('<script>', Project::latest('id')->first()->summary);
    }

    public function test_slug_manual_harus_unik_saat_update(): void
    {
        $headers = $this->authHeaders();
        $a = Project::factory()->create(['slug' => 'a']);
        Project::factory()->create(['slug' => 'b']);
        $payload = ['title' => 'Judul valid', 'summary' => 'Ringkasan valid', 'description' => 'Deskripsi valid panjang.'];

        $this->putJson("/api/admin/projects/{$a->id}", $payload + ['slug' => 'b'], $headers)->assertStatus(422)->assertJsonValidationErrors('slug');
        $this->putJson("/api/admin/projects/{$a->id}", $payload + ['slug' => 'a'], $headers)->assertOk(); // slug milik sendiri boleh
    }

    /* ---------------- CRUD Skill ---------------- */

    public function test_crud_skill(): void
    {
        $headers = $this->authHeaders();

        $id = $this->postJson('/api/admin/skills', ['name' => 'Vue', 'category' => 'Frontend', 'level' => 'Beginner'], $headers)
            ->assertCreated()->json('data.id');

        $this->postJson('/api/admin/skills', ['name' => 'Vue', 'category' => 'Frontend', 'level' => 'Beginner'], $headers)
            ->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/admin/skills', ['name' => 'X1', 'category' => 'Nonsense', 'level' => 'Pro'], $headers)
            ->assertStatus(422)->assertJsonValidationErrors(['category', 'level']);

        $this->putJson("/api/admin/skills/{$id}", ['name' => 'Vue', 'category' => 'Frontend', 'level' => 'Advanced'], $headers)
            ->assertOk()->assertJsonPath('data.level', 'Advanced');

        $this->getJson('/api/admin/skills', $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/admin/skills/{$id}", [], $headers)->assertOk();
        $this->assertDatabaseCount('skills', 0);
    }

    /* ---------------- Pesan masuk ---------------- */

    public function test_kotak_masuk_daftar_tandai_baca_dan_hapus(): void
    {
        $headers = $this->authHeaders();
        $messages = Message::factory()->count(3)->create();

        $this->getJson('/api/admin/messages', $headers)->assertOk()->assertJsonPath('unread', 3)->assertJsonCount(3, 'data');

        $this->patchJson("/api/admin/messages/{$messages[0]->id}/read", [], $headers)->assertOk();
        $this->assertTrue($messages[0]->refresh()->is_read);
        $this->getJson('/api/admin/messages', $headers)->assertJsonPath('unread', 2);

        $this->deleteJson("/api/admin/messages/{$messages[1]->id}", [], $headers)->assertOk();
        $this->assertDatabaseCount('messages', 2);
    }
}
