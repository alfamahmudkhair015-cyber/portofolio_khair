<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_admin_tampil_dan_tidak_diindeks_mesin_pencari(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertSee('id="login-form"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('noindex', false)
            ->assertSee('js/admin.js', false);
    }

    public function test_halaman_dashboard_memuat_tiga_tab_dan_modal(): void
    {
        $this->get('/admin/dashboard')->assertOk()
            ->assertSee('data-tab="projects"', false)
            ->assertSee('data-tab="skills"', false)
            ->assertSee('data-tab="messages"', false)
            ->assertSee('id="project-form"', false)
            ->assertSee('id="skill-form"', false)
            ->assertSee('id="confirm-modal"', false)
            ->assertSee('id="logout-btn"', false);
    }

    public function test_dashboard_tidak_membocorkan_data_tanpa_token(): void
    {
        // HTML dashboard hanyalah kerangka kosong; datanya hanya bisa diambil lewat API ber-token.
        $this->seed();
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('ARUNIKA')->assertDontSee('admin@demo.com');
    }
}
