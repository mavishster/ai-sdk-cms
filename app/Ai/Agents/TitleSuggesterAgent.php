<?php

namespace App\Ai\Agents;

use App\Models\SystemPrompt;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

// #[MaxTokens(500)]
// #[Temperature(0.8)]
class TitleSuggesterAgent implements Agent
{
    use Promptable;

    public function __construct(public ?string $customInstructions = null) {}

    public function instructions(): Stringable|string
    {
        if ($this->customInstructions) {
            return $this->customInstructions;
        }

        return SystemPrompt::query()
            ->where('operation', 'title-suggester')
            ->value('prompt')
            ?? 'You are a blog title expert. Given a blog post body and optionally its current title, '
                .'suggest exactly 5 alternative titles. Each title should be compelling, SEO-friendly, and capture the essence of the content. '
                .'Return exactly 5 titles, one per line, without numbering, bullets, or any other formatting.';
    }
}
