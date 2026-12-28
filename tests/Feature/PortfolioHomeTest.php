<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_homepage_renders_all_primary_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('I Build')
            ->assertSee('Fast, Modern &')
            ->assertSee('Scalable Web Apps')
            ->assertSee('Saya Alfa Mahmud Khair, mahasiswa semester 4')
            ->assertSee('Universitas Teknokrat Indonesia')
            ->assertSee('Projects Completed')
            ->assertSee('Flutter')
            ->assertSee('My Journey')
            ->assertSee('Indonesia')
            // Isi awal dirender server (SEO / tanpa JavaScript)
            ->assertSee('ARUNIKA')
            ->assertSee('KASIRKU')
            ->assertSee('DIGITAL PLAYGROUND')
            ->assertSee('href="#home"', false)
            ->assertSee('href="#projects"', false)
            ->assertSee('href="#contact"', false)
            ->assertSee('id="home"', false)
            ->assertSee('id="about"', false)
            ->assertSee('id="projects"', false)
            ->assertSee('id="skills"', false)
            ->assertSee('id="experience"', false)
            ->assertSee('id="contact"', false)
            ->assertSee('alfamahmudkhair@teknokrat.ac.id')
            ->assertSee('https://github.com/alfamahmudkhair015-cyber')
            ->assertSee('https://www.instagram.com/alfa_alkhairi')
            ->assertSee('images/foto.jpg');
    }

    public function test_landing_page_memuat_wadah_dinamis_dan_script_fetch(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('id="skills-container"', false)
            ->assertSee('id="projects-container"', false)
            ->assertSee('id="search-project"', false)
            ->assertSee('id="experience-container"', false)
            ->assertSee('id="certificates-container"', false)
            ->assertSee('id="github-stats-container"', false)
            ->assertSee('data-github-user="alfamahmudkhair015-cyber"', false)
            ->assertSee('js/portfolio-fetch.js', false);
    }

    public function test_form_kontak_landing_siap_dipakai_fetch(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-fetch="true"', false)
            ->assertSee('data-api="' . url('/api/portfolio/messages') . '"', false)
            ->assertSee('name="sender_name"', false)
            ->assertSee('name="sender_email"', false)
            ->assertSee('name="subject"', false)
            ->assertSee('name="body"', false);
    }

    public function test_halaman_klasik_tetap_tersedia(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->get('/classic')->assertOk();
    }
}
