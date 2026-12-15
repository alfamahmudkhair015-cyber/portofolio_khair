<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_dasar_bisa_dibuka(): void
    {
        foreach (['/', '/about', '/projects', '/contact'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_halaman_projects_menampilkan_data_dari_database(): void
    {
        $this->seed();

        $this->get('/projects')->assertOk()->assertSee('Website Wisata Lombok Timur')->assertSee('Laravel');
    }

    public function test_detail_project_memakai_slug_dan_404(): void
    {
        $project = Project::factory()->create(['title' => 'Proyek Uji', 'slug' => 'proyek-uji']);
        $project->skills()->attach(Skill::factory()->create(['name' => 'Laravel']));

        $this->get('/projects/proyek-uji')->assertOk()->assertSee('Proyek Uji')->assertSee('Laravel');
        $this->get('/projects/slug-tidak-ada')->assertNotFound();
    }

    public function test_form_kontak_menyimpan_pesan_ke_database(): void
    {
        $this->post('/contact', [
            'sender_name' => 'Budi',
            'sender_email' => 'budi@example.com',
            'subject' => 'Ajakan kolaborasi',
            'body' => 'Halo, tertarik bekerja sama.',
        ])->assertRedirect(route('contact'))->assertSessionHas('success');

        $this->assertDatabaseHas('messages', ['sender_email' => 'budi@example.com', 'is_read' => false]);
        $this->assertSame(1, Message::count());
    }

    public function test_form_kontak_menolak_data_tidak_valid(): void
    {
        $this->post('/contact', ['sender_name' => '', 'sender_email' => 'bukan-email', 'subject' => '', 'body' => ''])
            ->assertSessionHasErrors(['sender_name', 'sender_email', 'subject', 'body']);

        $this->assertDatabaseCount('messages', 0);
    }
}
