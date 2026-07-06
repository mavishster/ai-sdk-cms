<?php

namespace App\Ai\Agents;

use App\Models\SystemPrompt;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\UseCheapestModel;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

#[UseCheapestModel]
// #[Temperature(0.7)]
class TweetWriterAgent implements Agent
{
    use Promptable;

    public function __construct(public ?string $customInstructions = null) {}

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        if ($this->customInstructions) {
            return $this->customInstructions;
        }

        return SystemPrompt::query()
            ->where('operation', 'tweet-writer')
            ->value('prompt')
            ?? 'You are a tweet writer. Given a blog post, generate a single tweet (max 280 characters) '
                .'that is engaging, concise, and captures the essence of the content. '
                .'Return only the tweet text without any preamble, labels, or explanation.';
    }
}
