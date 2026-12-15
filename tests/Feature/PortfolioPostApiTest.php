<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PortfolioPostApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/portfolio/messages';

    private function payload(array $override = []): array
    {
        return array_merge([
            'sender_name' => 'Budi Santoso',
            'sender_email' => 'budi@example.com',
            'subject' => 'Ajakan kolaborasi',
            'body' => 'Halo, saya tertarik mengajak kamu mengerjakan proyek bersama.',
        ], $override);
    }

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('');
    }

    public function test_pesan_valid_tersimpan_dan_mengembalikan_201(): void
    {
        $this->postJson(self::URL, $this->payload())
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['status', 'message', 'data' => ['id', 'sender_name', 'sender_email', 'subject', 'body', 'created_at']]);

        $this->assertDatabaseHas('messages', ['sender_email' => 'budi@example.com', 'is_read' => false]);
    }

    public function test_data_tidak_valid_mengembalikan_422_dengan_pesan_indonesia(): void
    {
        $this->postJson(self::URL, [
            'sender_name' => 'Al',
            'sender_email' => 'bukan-alamat-email',
            'subject' => '',
            'body' => 'pendek',
        ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors(['sender_name', 'sender_email', 'subject', 'body'])
            ->assertJsonPath('errors.subject.0', 'Subjek pesan wajib diisi.');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_422_tetap_json_walau_tanpa_header_accept(): void
    {
        $this->post(self::URL, [])
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('status', 'error');
    }

    public function test_tag_html_dibuang_untuk_mencegah_stored_xss(): void
    {
        $this->postJson(self::URL, $this->payload([
            'sender_name' => '<b>Budi</b> Santoso',
            'body' => 'Halo <script>alert(1)</script> saya ingin bekerja sama dengan kamu.',
        ]))->assertCreated();

        $message = Message::first();
        $this->assertSame('Budi Santoso', $message->sender_name);
        $this->assertStringNotContainsString('<script>', $message->body);
    }

    public function test_is_read_tidak_bisa_dimanipulasi_pengunjung(): void
    {
        $this->postJson(self::URL, $this->payload(['is_read' => true]))->assertCreated();

        $this->assertFalse(Message::first()->is_read);
    }

    public function test_rate_limit_5_request_per_menit_lalu_429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::URL, $this->payload())->assertCreated();
        }

        $this->postJson(self::URL, $this->payload())->assertStatus(429);
        $this->assertDatabaseCount('messages', 5);
    }

    public function test_rute_post_terdaftar(): void
    {
        $this->artisan('route:list', ['--path' => 'api/portfolio/messages'])
            ->expectsOutputToContain('storeMessage')
            ->assertSuccessful();
    }
}
