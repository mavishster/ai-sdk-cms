<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use App\PostStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence();

        return [
            'user_id' => User::factory(),
            'category_id' => fake()->optional(0.7)->randomElement(
                Category::pluck('id')->toArray() ?: [null]
            ),
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->paragraph(),
            'body' => fake()->paragraphs(5, true),
            'body_lt' => fake()->optional(0.3)->paragraphs(5, true),
            'status' => fake()->randomElement(PostStatus::cases()),
            'is_ai_generated' => fake()->boolean(30),
            'published_at' => fake()->optional(0.6)->dateTimeBetween('-6 months'),
            'prompt_tokens_used' => fake()->boolean(30) ? fake()->numberBetween(100, 5000) : 0,
            'completion_tokens_used' => fake()->boolean(30) ? fake()->numberBetween(200, 8000) : 0,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => PostStatus::Published,
            'published_at' => fake()->dateTimeBetween('-6 months'),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => PostStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function aiGenerated(): static
    {
        return $this->state(fn () => [
            'is_ai_generated' => true,
            'prompt_tokens_used' => fake()->numberBetween(100, 5000),
            'completion_tokens_used' => fake()->numberBetween(200, 8000),
        ]);
    }
}
