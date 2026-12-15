<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<\App\Models\Project> */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3, false);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('###'),
            'summary' => fake()->sentence(10),
            'description' => fake()->paragraph(3),
            'thumbnail_url' => null,
            'demo_url' => null,
            'github_url' => null,
            'is_featured' => false,
        ];
    }
}
