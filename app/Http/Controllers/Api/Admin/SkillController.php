<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** CRUD keahlian untuk panel admin (dilindungi auth:sanctum). */
class SkillController extends Controller
{
    public function index(): JsonResponse
    {
        $skills = Skill::orderBy('category')->orderBy('name')->get();

        return $this->ok('Daftar skill berhasil diambil.', $skills->map(fn ($s) => $this->payload($s))->values());
    }

    public function store(Request $request): JsonResponse
    {
        $skill = Skill::create($this->clean($this->validated($request)));

        return $this->ok('Skill berhasil ditambahkan.', $this->payload($skill), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $skill = Skill::findOrFail($id);
        $skill->update($this->clean($this->validated($request, $skill)));

        return $this->ok('Skill berhasil diperbarui.', $this->payload($skill->refresh()));
    }

    public function destroy(int $id): JsonResponse
    {
        Skill::findOrFail($id)->delete();

        return $this->ok('Skill berhasil dihapus.', null);
    }

    private function validated(Request $request, ?Skill $skill = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', Rule::unique('skills', 'name')->ignore($skill?->id)],
            'category' => ['required', Rule::in(['Frontend', 'Backend', 'Database', 'Tools'])],
            'level' => ['required', Rule::in(['Beginner', 'Intermediate', 'Advanced'])],
            'icon' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function clean(array $data): array
    {
        $data['name'] = strip_tags($data['name']);
        $data['icon'] = isset($data['icon']) ? strip_tags($data['icon']) : null;

        return $data;
    }

    private function payload(Skill $skill): array
    {
        return ['id' => $skill->id, 'name' => $skill->name, 'category' => $skill->category, 'level' => $skill->level, 'icon' => $skill->icon];
    }

    private function ok(string $message, mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['status' => 'success', 'message' => $message, 'data' => $data], $status);
    }
}
