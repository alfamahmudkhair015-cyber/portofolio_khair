<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageTest extends TestCase
{
    public function test_halaman_dasar_bisa_dibuka(): void
    {
        foreach (['/', '/about', '/contact'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_welcome_menampilkan_identitas_versi_dan_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(config('student.name'))
            ->assertSee(config('student.id'))
            ->assertSee(app()->version())
            ->assertSee(':memory:');
    }
}
