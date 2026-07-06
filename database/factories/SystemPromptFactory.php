<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SystemPrompt>
 */
class SystemPromptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operation' => fake()->unique()->slug(2),
            'label' => fake()->sentence(3),
            'prompt' => fake()->paragraph(),
        ];
    }
}
