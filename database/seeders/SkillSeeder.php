<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    /** Data contoh: sesuaikan nama, kategori, dan level dengan kemampuanmu. */
    public const DATA = [
        ['Flutter',      'Frontend', 'Intermediate'],
        ['Dart',         'Frontend', 'Intermediate'],
        ['JavaScript',   'Frontend', 'Intermediate'],
        ['Tailwind CSS', 'Frontend', 'Intermediate'],
        ['Bootstrap',    'Frontend', 'Beginner'],
        ['Blade',        'Frontend', 'Intermediate'],
        ['Laravel',      'Backend',  'Intermediate'],
        ['PHP',          'Backend',  'Intermediate'],
        ['Firebase',     'Backend',  'Intermediate'],
        ['MySQL',        'Database', 'Intermediate'],
        ['SQLite',       'Database', 'Beginner'],
        ['Git & GitHub', 'Tools',    'Intermediate'],
        ['Figma',        'Tools',    'Beginner'],
    ];

    public function run(): void
    {
        foreach (self::DATA as [$name, $category, $level]) {
            Skill::updateOrCreate(['name' => $name], ['category' => $category, 'level' => $level]);
        }
    }
}
