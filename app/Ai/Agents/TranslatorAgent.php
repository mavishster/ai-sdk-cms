<?php

namespace App\Ai\Agents;

use App\Models\SystemPrompt;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

#[MaxTokens(8192)]
// #[Temperature(0.3)]
class TranslatorAgent implements Agent
{
    use Promptable;

    public function __construct(
        public string $language = 'Spanish',
        public ?string $customInstructions = null,
    ) {}

    public function instructions(): Stringable|string
    {
        if ($this->customInstructions) {
            return str_replace('{language}', $this->language, $this->customInstructions);
        }

        $prompt = SystemPrompt::query()
            ->where('operation', 'translator')
            ->value('prompt');

        if ($prompt) {
            return str_replace('{language}', $this->language, $prompt);
        }

        return "You are a professional translator. Translate the provided Markdown content into {$this->language}. "
            .'Preserve all Markdown formatting, headings, links, and structure. '
            .'Produce a natural, fluent translation — not a word-for-word literal one. '
            .'Return only the translated content without any preamble or explanation.';
    }
}
