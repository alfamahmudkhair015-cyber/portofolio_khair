<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'slug')) {
                $table->string('slug')->nullable();
            }

            if (! Schema::hasColumn('projects', 'summary')) {
                $table->string('summary')->nullable();
            }

            if (! Schema::hasColumn('projects', 'thumbnail_url')) {
                $table->string('thumbnail_url')->nullable();
            }

            if (! Schema::hasColumn('projects', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }
        });

        if (Schema::hasColumn('projects', 'title') && Schema::hasColumn('projects', 'slug')) {
            DB::table('projects')
                ->whereNull('slug')
                ->orderBy('id')
                ->eachById(function ($project) {
                    DB::table('projects')
                        ->where('id', $project->id)
                        ->update(['slug' => Str::slug($project->title).'-'.$project->id]);
                });
        }
    }

    public function down(): void
    {
        // Kolom lama dipertahankan agar migrasi mundur tidak merusak API lama.
    }
};
