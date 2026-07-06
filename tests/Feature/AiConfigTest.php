<?php

use App\Support\AiConfig;

it('returns openai as default provider', function () {
    expect(AiConfig::defaultProvider())->toBe('openai');
});

it('returns provider-specific default model', function () {
    expect(AiConfig::defaultModel('openai'))->toBe('gpt-5-mini');
    expect(AiConfig::defaultModel('anthropic'))->toBe('claude-sonnet-4-6');
    expect(AiConfig::defaultModel('gemini'))->toBe('gemini-3-flash-preview');
    expect(AiConfig::defaultModel('xai'))->toBe('grok-4-1-fast-reasoning');
    expect(AiConfig::defaultModel('deepseek'))->toBe('deepseek-chat');
});

it('returns only configured providers', function () {
    config(['ai.providers.openai.key' => 'sk-test-key']);
    config(['ai.providers.anthropic.key' => 'sk-test-key']);
    config(['ai.providers.gemini.key' => null]);
    config(['ai.providers.groq.key' => null]);
    config(['ai.providers.xai.key' => null]);
    config(['ai.providers.deepseek.key' => null]);
    config(['ai.providers.mistral.key' => null]);
    config(['ai.providers.cohere.key' => null]);
    config(['ai.providers.jina.key' => null]);
    config(['ai.providers.voyageai.key' => null]);
    config(['ai.providers.eleven.key' => null]);
    config(['ai.providers.openrouter.key' => null]);
    config(['ai.providers.azure.key' => null]);

    $configured = AiConfig::configuredProviders();

    // Should include openai and anthropic (have keys)
    expect($configured)->toHaveKeys(['openai', 'anthropic'])
        ->and($configured)->not->toHaveKey('gemini')
        ->and($configured)->not->toHaveKey('groq')
        ->and($configured)->not->toHaveKey('ollama');
});

it('returns models per provider from config', function () {
    $models = AiConfig::modelsPerProvider();

    expect($models)->toHaveKey('openai')
        ->and($models['openai'])->toHaveKey('gpt-5.2')
        ->and($models['openai']['gpt-5.2'])->toBe('GPT-5.2');
});
