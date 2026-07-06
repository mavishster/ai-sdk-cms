<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AiUsageLog>
 */
class AiUsageLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $features = ['post_writer', 'translator', 'image_generator', 'alt_text_generator', 'summarizer', 'tone_rewriter', 'chat_assistant'];
        $providers = ['openai', 'anthropic', 'gemini', 'xai', 'deepseek'];
        $models = ['gpt-5-mini', 'claude-sonnet-4-6', 'gemini-3-flash-preview', 'grok-4-1-fast-reasoning', 'deepseek-chat'];

        $providerIndex = fake()->numberBetween(0, count($providers) - 1);

        return [
            'user_id' => User::factory(),
            'feature' => fake()->randomElement($features),
            'provider' => $providers[$providerIndex],
            'model' => $models[$providerIndex],
            'prompt_tokens' => fake()->numberBetween(50, 5000),
            'completion_tokens' => fake()->numberBetween(100, 8000),
            'estimated_cost' => fake()->randomFloat(4, 0.0001, 0.50),
            'metadata' => null,
        ];
    }
}
