<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(SystemPromptSeeder::class);

        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        User::factory()->create([
            'name' => 'Editor User',
            'email' => 'editor@example.com',
        ]);

        collect([
            'Technology' => 'Articles about software, hardware, and digital innovation.',
            'Health & Wellness' => 'Tips and insights for a healthier lifestyle.',
            'Business' => 'Strategies, leadership, and entrepreneurship.',
            'Travel' => 'Destinations, guides, and travel experiences.',
            'Science' => 'Discoveries, research, and the natural world.',
            'Lifestyle' => 'Culture, food, relationships, and everyday living.',
        ])->each(fn (string $description, string $name) => Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $description,
        ]));

        collect([
            'AI', 'Machine Learning', 'Productivity', 'Remote Work',
            'Sustainability', 'Startups', 'Programming', 'Design',
            'Marketing', 'Data Science', 'Cloud Computing', 'Cybersecurity',
            'Mental Health', 'Fitness', 'Nutrition',
        ])->each(fn (string $name) => Tag::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]));
    }
}
