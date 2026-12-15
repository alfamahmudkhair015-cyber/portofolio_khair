<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Certificate;
use App\Models\Experience;
use App\Models\Message;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PortfolioController
 *
 * Menyajikan data portofolio publik lewat endpoint RESTful GET.
 * Semua respons memakai "amplop" JSON yang konsisten: status, message, data.
 * Kolom internal (created_at, updated_at) sengaja tidak ikut ditampilkan.
 */
class PortfolioController extends Controller
{
    /**
     * GET /api/portfolio/profile
     * Data profil utama pemilik portofolio (404 jika belum diisi).
     */
    public function profile(): JsonResponse
    {
        $profile = Profile::first();

        if (! $profile) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data profil belum dikonfigurasi.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Data profil berhasil diambil.',
            'data' => [
                'id' => $profile->id,
                'name' => $profile->full_name,
                'title' => $profile->headline,
                'bio' => $profile->bio,
                'email' => $profile->email,
                'phone' => $profile->phone,
                'location' => $profile->location,
                'avatar_url' => $profile->photo_url,
                'cv_url' => $profile->cv_url,
                'github_url' => $profile->github_url,
                'linkedin_url' => $profile->linkedin_url,
                'instagram_url' => $profile->instagram_url,
            ],
        ]);
    }

    /**
     * GET /api/portfolio/skills
     * Semua skill, diurutkan per kategori lalu nama.
     */
    public function skills(): JsonResponse
    {
        $skills = Skill::orderBy('category')->orderBy('name')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Data skill berhasil diambil.',
            'total' => $skills->count(),
            'data' => $skills->map(fn ($skill) => $this->skillPayload($skill, withLevel: true))->values(),
        ]);
    }

    /**
     * GET /api/portfolio/projects
     * Daftar proyek beserta skill-nya.
     *
     * with('skills') = Eager Loading: hanya 2 query SQL berapa pun jumlah proyek
     * (tanpa with(), 10 proyek = 11 query -> masalah N+1).
     *
     * Query opsional: ?featured=true  ?search=kata  ?sort=latest|oldest|title
     *                 ?page=1  ?per_page=6 (maks 20). Tanpa per_page/page, semua proyek dikembalikan.
     */
    public function projects(Request $request): JsonResponse
    {
        $query = Project::with('skills');

        if ($request->has('featured')) {
            $query->where('is_featured', filter_var($request->query('featured'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('search')) {
            $keyword = (string) $request->query('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'LIKE', "%{$keyword}%")
                    ->orWhere('summary', 'LIKE', "%{$keyword}%")
                    ->orWhere('description', 'LIKE', "%{$keyword}%");
            });
        }

        match ($request->query('sort', 'latest')) {
            'oldest' => $query->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            'title' => $query->orderBy('title', 'asc'),
            default => $query->orderBy('created_at', 'desc')->orderBy('id', 'desc'),
        };

        // Mode paginasi hanya aktif bila klien memintanya.
        if ($request->hasAny(['page', 'per_page'])) {
            $perPage = max(1, min((int) $request->query('per_page', 6), 20));
            $page = $query->paginate($perPage)->withQueryString();

            return response()->json([
                'status' => 'success',
                'message' => 'Data proyek berhasil diambil.',
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                ],
                'data' => $page->getCollection()->map(fn ($p) => $this->projectPayload($p))->values(),
            ]);
        }

        $projects = $query->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Data proyek berhasil diambil.',
            'total' => $projects->count(),
            'data' => $projects->map(fn ($p) => $this->projectPayload($p))->values(),
        ]);
    }

    /**
     * GET /api/portfolio/projects/{slug}
     * Detail satu proyek. firstOrFail() -> otomatis 404 JSON bila slug tidak ada.
     */
    public function projectDetail(string $slug): JsonResponse
    {
        $project = Project::with('skills')->where('slug', $slug)->firstOrFail();

        return response()->json([
            'status' => 'success',
            'message' => 'Detail proyek berhasil diambil.',
            'data' => $this->projectPayload($project),
        ]);
    }

    /**
     * GET /api/portfolio/experiences
     * Riwayat pengalaman: yang masih berjalan dulu, lalu terbaru.
     */
    public function experiences(): JsonResponse
    {
        $experiences = Experience::orderByDesc('is_current')->orderByDesc('start_date')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Data pengalaman berhasil diambil.',
            'total' => $experiences->count(),
            'data' => $experiences->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'organization' => $e->organization,
                'type' => $e->type,
                'start_date' => $e->start_date?->toDateString(),
                'end_date' => $e->end_date?->toDateString(),
                'is_current' => $e->is_current,
                'description' => $e->description,
            ])->values(),
        ]);
    }

    /**
     * GET /api/portfolio/certificates
     * Semua sertifikat, terbaru di atas.
     */
    public function certificates(): JsonResponse
    {
        $certificates = Certificate::orderByDesc('issued_date')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Data sertifikat berhasil diambil.',
            'total' => $certificates->count(),
            'data' => $certificates->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'issuer' => $c->issuer,
                'issued_date' => $c->issued_date?->toDateString(),
                'credential_url' => $c->credential_url,
                'description' => $c->description,
            ])->values(),
        ]);
    }

    /**
     * POST /api/portfolio/messages
     * Menerima pesan kontak baru. Validasi dijalankan otomatis oleh StoreMessageRequest
     * (gagal -> 422), sukses -> 201 Created.
     */
    public function storeMessage(StoreMessageRequest $request): JsonResponse
    {
        // Hanya data yang lolos validasi.
        $validated = $request->validated();

        // Sanitasi tambahan: buang tag HTML untuk mencegah Stored XSS.
        $message = Message::create([
            'sender_name' => strip_tags($validated['sender_name']),
            'sender_email' => filter_var($validated['sender_email'], FILTER_SANITIZE_EMAIL),
            'subject' => strip_tags($validated['subject']),
            'body' => strip_tags($validated['body']),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pesan Anda berhasil dikirim! Terima kasih telah menghubungi saya.',
            'data' => [
                'id' => $message->id,
                'sender_name' => $message->sender_name,
                'sender_email' => $message->sender_email,
                'subject' => $message->subject,
                'body' => $message->body,
                'created_at' => $message->created_at->isoFormat('D MMMM Y, HH:mm'),
            ],
        ], 201);
    }

    /** Bentuk JSON satu skill. */
    private function skillPayload(Skill $skill, bool $withLevel = false): array
    {
        $data = [
            'id' => $skill->id,
            'name' => $skill->name,
            'category' => $skill->category,
        ];

        if ($withLevel) {
            $data['level'] = $skill->level;
            $data['icon_class'] = $skill->icon;
        }

        return $data;
    }

    /** Bentuk JSON satu proyek (relasi skills harus sudah di-eager-load). */
    private function projectPayload(Project $project): array
    {
        return [
            'id' => $project->id,
            'title' => $project->title,
            'slug' => $project->slug,
            'summary' => $project->summary,
            'description' => $project->description,
            'thumbnail_url' => $project->thumbnail_url,
            'demo_url' => $project->demo_url,
            'repo_url' => $project->github_url,
            'is_featured' => $project->is_featured,
            'skills' => $project->skills->map(fn ($s) => $this->skillPayload($s))->values(),
        ];
    }
}
