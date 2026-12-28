<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Skill harus ada sebelum ProjectSeeder (pivot project_skill butuh skill_id).
        $this->call([
            ProfileSeeder::class,
            SkillSeeder::class,
            ProjectSeeder::class,
            ExperienceSeeder::class,
            CertificateSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
