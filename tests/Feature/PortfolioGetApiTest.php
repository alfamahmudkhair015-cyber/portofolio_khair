<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortfolioGetApiTest extends TestCase
{
    use RefreshDatabase;

    private function envelope(): array
    {
        return ['status', 'message', 'data'];
    }

    public function test_enam_rute_get_terdaftar(): void
    {
        $this->artisan('route:list', ['--path' => 'api/portfolio', '--json' => true])->assertSuccessful();

        foreach (['profile', 'skills', 'projects', 'projects/{slug}', 'experiences', 'certificates'] as $uri) {
            $this->assertTrue(
                collect(app('router')->getRoutes()->getRoutes())->contains(
                    fn ($r) => $r->uri() === "api/portfolio/{$uri}" && in_array('GET', $r->methods())
                ),
                "Rute GET api/portfolio/{$uri} tidak ditemukan"
            );
        }
    }

    public function test_profile_200_dengan_amplop_konsisten(): void
    {
        $this->seed();

        $this->getJson('/api/portfolio/profile')
            ->assertOk()
            ->assertJsonStructure(['status', 'message', 'data' => ['id', 'name', 'title', 'email', 'bio', 'avatar_url']])
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Alfa Mahmud Khair');
    }

    public function test_profile_404_jika_belum_diisi(): void
    {
        $this->getJson('/api/portfolio/profile')
            ->assertNotFound()
            ->assertJson(['status' => 'error', 'data' => null]);
    }

    public function test_skills_experiences_certificates_mengembalikan_data_seeder(): void
    {
        $this->seed();

        foreach (['skills', 'experiences', 'certificates'] as $endpoint) {
            $this->getJson("/api/portfolio/{$endpoint}")
                ->assertOk()
                ->assertJsonStructure([...$this->envelope(), 'total'])
                ->assertJsonPath('status', 'success');
        }

        $this->getJson('/api/portfolio/skills')->assertJsonPath('total', 13);
    }

    public function test_projects_memuat_skill_dan_tidak_membocorkan_timestamp(): void
    {
        $this->seed();

        $response = $this->getJson('/api/portfolio/projects')->assertOk();
        $response->assertJsonPath('total', 7);
        $response->assertJsonStructure(['data' => [['id', 'title', 'slug', 'summary', 'description', 'repo_url', 'is_featured', 'skills' => [['id', 'name', 'category']]]]]);

        $this->assertStringNotContainsString('created_at', $response->getContent());
        $this->assertStringNotContainsString('updated_at', $response->getContent());
    }

    public function test_projects_memakai_eager_loading_tanpa_n_plus_1(): void
    {
        $this->seed();

        DB::enableQueryLog();
        $this->getJson('/api/portfolio/projects')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        // 7 proyek: query proyek + query skills (eager) = 2, bukan 1 + 7.
        $this->assertSame(2, $queries);
    }

    public function test_detail_proyek_by_slug_dan_404(): void
    {
        $this->seed();

        $this->getJson('/api/portfolio/projects/aplikasi-kasir-umkm')
            ->assertOk()
            ->assertJsonPath('data.slug', 'aplikasi-kasir-umkm')
            ->assertJsonCount(3, 'data.skills');

        $this->getJson('/api/portfolio/projects/proyek-yang-tidak-ada')->assertNotFound();
    }

    public function test_filter_search_sort_dan_paginasi_proyek(): void
    {
        $this->seed();

        $this->getJson('/api/portfolio/projects?featured=true')->assertJsonPath('total', 3);
        $this->getJson('/api/portfolio/projects?search=kasir')->assertJsonPath('total', 2); // KASIRKU + Aplikasi Kasir UMKM

        // sort=latest vs sort=oldest harus saling berkebalikan.
        $latest = collect($this->getJson('/api/portfolio/projects?sort=latest')->json('data'))->pluck('slug')->all();
        $oldest = collect($this->getJson('/api/portfolio/projects?sort=oldest')->json('data'))->pluck('slug')->all();
        $this->assertCount(7, $latest);
        $this->assertSame(array_reverse($latest), $oldest);

        // sort=title tetap mengembalikan seluruh proyek (urutan alfabet bergantung collation DB).
        $this->assertCount(7, $this->getJson('/api/portfolio/projects?sort=title')->json('data'));

        $this->getJson('/api/portfolio/projects?per_page=3&page=3')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 7)
            ->assertJsonCount(1, 'data');
    }

    public function test_per_page_dibatasi_maksimal_20(): void
    {
        Project::factory()->count(25)->create();

        $this->getJson('/api/portfolio/projects?per_page=999')->assertJsonPath('meta.per_page', 20);
    }

    public function test_404_di_api_memakai_amplop_json_konsisten(): void
    {
        $this->seed();

        $this->getJson('/api/portfolio/projects/slug-tidak-ada')
            ->assertNotFound()
            ->assertExactJson(['status' => 'error', 'message' => 'Data tidak ditemukan.', 'data' => null]);

        $this->getJson('/api/rute-palsu')->assertNotFound()->assertJsonPath('status', 'error');
    }
}
