<?php

use App\Ai\Agents\TranslatorAgent;
use App\Ai\Agents\TweetWriterAgent;
use App\Models\SystemPrompt;

it('seeds default system prompts', function () {
    $this->seed(\Database\Seeders\SystemPromptSeeder::class);

    expect(SystemPrompt::query()->where('operation', 'tweet-writer')->exists())->toBeTrue()
        ->and(SystemPrompt::query()->where('operation', 'featured-image')->exists())->toBeTrue()
        ->and(SystemPrompt::query()->where('operation', 'translator')->exists())->toBeTrue();
});

it('tweet writer agent uses system prompt from database', function () {
    SystemPrompt::factory()->create([
        'operation' => 'tweet-writer',
        'prompt' => 'Custom tweet instructions for testing.',
    ]);

    $agent = new TweetWriterAgent;

    expect($agent->instructions())->toBe('Custom tweet instructions for testing.');
});

it('tweet writer agent uses custom instructions when provided', function () {
    SystemPrompt::factory()->create([
        'operation' => 'tweet-writer',
        'prompt' => 'DB prompt that should be ignored.',
    ]);

    $agent = new TweetWriterAgent(customInstructions: 'Override prompt');

    expect($agent->instructions())->toBe('Override prompt');
});

it('translator agent replaces language placeholder from database prompt', function () {
    SystemPrompt::factory()->create([
        'operation' => 'translator',
        'prompt' => 'Translate into {language}. Keep formatting.',
    ]);

    $agent = new TranslatorAgent(language: 'French');

    expect($agent->instructions())->toBe('Translate into French. Keep formatting.');
});

it('translator agent uses custom instructions over database prompt', function () {
    SystemPrompt::factory()->create([
        'operation' => 'translator',
        'prompt' => 'DB prompt.',
    ]);

    $agent = new TranslatorAgent(language: 'German', customInstructions: 'Custom: translate to {language}');

    expect($agent->instructions())->toBe('Custom: translate to German');
});

it('agents fall back to hardcoded defaults when no database prompt exists', function () {
    $tweetAgent = new TweetWriterAgent;
    $translatorAgent = new TranslatorAgent(language: 'Spanish');

    expect($tweetAgent->instructions())->toContain('tweet writer')
        ->and($translatorAgent->instructions())->toContain('Spanish');
});
