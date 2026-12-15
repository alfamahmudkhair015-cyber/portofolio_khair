<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Project extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_featured' => 'boolean',
    ];

    /** URL halaman web memakai slug (mis. /projects/aplikasi-kasir-umkm), bukan id. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // Relasi Many-to-Many: 1 proyek memakai banyak skill
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'project_skill');
    }
}
