<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tujuh_tabel_portofolio_terbentuk(): void
    {
        foreach (['profiles', 'skills', 'projects', 'project_skill', 'experiences', 'certificates', 'messages'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada");
        }
    }

    public function test_seeder_mengisi_semua_tabel_dan_relasi_pivot(): void
    {
        $this->seed();

        $this->assertSame(1, Profile::count());
        $this->assertGreaterThan(0, Skill::count());
        $this->assertSame(7, Project::count());
        $this->assertGreaterThan(0, Experience::count());
        $this->assertGreaterThan(0, Certificate::count());

        $project = Project::where('slug', 'aplikasi-kasir-umkm')->first();
        $this->assertTrue($project->skills->pluck('name')->contains('Laravel'));
        $this->assertTrue(Skill::where('name', 'Laravel')->first()->projects->contains($project));
    }

    public function test_seeder_aman_dijalankan_berulang(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(7, Project::count());
        $this->assertSame(1, Profile::count());
    }

    public function test_hapus_proyek_ikut_menghapus_baris_pivot(): void
    {
        $this->seed();
        Project::first()->delete();

        $this->assertDatabaseMissing('project_skill', ['project_id' => 1]);
    }
}
