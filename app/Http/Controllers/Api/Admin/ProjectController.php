<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** CRUD proyek untuk panel admin (seluruh rute dilindungi auth:sanctum). */
class ProjectController extends Controller
{
    public function index(): JsonResponse
    {
        $projects = Project::with('skills')->orderByDesc('id')->get();

        return $this->ok('Daftar proyek berhasil diambil.', $projects->map(fn ($p) => $this->payload($p))->values());
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok('Detail proyek berhasil diambil.', $this->payload(Project::with('skills')->findOrFail($id)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $project = Project::create($this->clean($data) + ['slug' => $this->uniqueSlug($data['slug'] ?? null, strip_tags($data['title']))]);
        $project->skills()->sync($data['skill_ids'] ?? []);

        return $this->ok('Proyek berhasil ditambahkan.', $this->payload($project->load('skills')), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $data = $this->validated($request, $project);

        $attributes = $this->clean($data);
        if (! empty($data['slug'])) {
            $attributes['slug'] = $data['slug'];
        }

        $project->update($attributes);

        if (array_key_exists('skill_ids', $data)) {
            $project->skills()->sync($data['skill_ids']);
        }

        return $this->ok('Proyek berhasil diperbarui.', $this->payload($project->load('skills')));
    }

    public function destroy(int $id): JsonResponse
    {
        Project::findOrFail($id)->delete(); // baris pivot ikut terhapus (cascade)

        return $this->ok('Proyek berhasil dihapus.', null);
    }

    private function validated(Request $request, ?Project $project = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', 'alpha_dash', Rule::unique('projects', 'slug')->ignore($project?->id)],
            'summary' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            // url:http,https menolak skema berbahaya seperti javascript:
            'thumbnail_url' => ['nullable', 'url:http,https', 'max:255'],
            'demo_url' => ['nullable', 'url:http,https', 'max:255'],
            'github_url' => ['nullable', 'url:http,https', 'max:255'],
            'is_featured' => ['sometimes', 'boolean'],
            'skill_ids' => ['sometimes', 'array'],
            'skill_ids.*' => ['integer', 'distinct', 'exists:skills,id'],
        ]);
    }

    /** Whitelist kolom + buang tag HTML dari teks (anti Stored XSS). */
    private function clean(array $data): array
    {
        $out = [];
        foreach (['title', 'summary', 'description'] as $field) {
            if (array_key_exists($field, $data)) {
                $out[$field] = strip_tags($data[$field]);
            }
        }
        foreach (['thumbnail_url', 'demo_url', 'github_url'] as $field) {
            if (array_key_exists($field, $data)) {
                $out[$field] = $data[$field] ?: null;
            }
        }
        if (array_key_exists('is_featured', $data)) {
            $out['is_featured'] = (bool) $data['is_featured'];
        }

        return $out;
    }

    private function uniqueSlug(?string $given, string $title): string
    {
        $base = Str::slug($given ?: $title) ?: 'proyek';
        $slug = $base;
        $i = 2;
        while (Project::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function payload(Project $project): array
    {
        return [
            'id' => $project->id,
            'title' => $project->title,
            'slug' => $project->slug,
            'summary' => $project->summary,
            'description' => $project->description,
            'thumbnail_url' => $project->thumbnail_url,
            'demo_url' => $project->demo_url,
            'github_url' => $project->github_url,
            'is_featured' => $project->is_featured,
            'skill_ids' => $project->skills->pluck('id')->values(),
            'skills' => $project->skills->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ];
    }

    private function ok(string $message, mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['status' => 'success', 'message' => $message, 'data' => $data], $status);
    }
}
