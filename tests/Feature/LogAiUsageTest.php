<?php

use App\Listeners\LogAiUsage;

beforeEach(fn () => loginAsUser());

it('resolves feature name from agent class name', function () {
    $listener = new LogAiUsage;
    $method = new ReflectionMethod($listener, 'resolveFeatureName');

    expect($method->invoke($listener, 'App\\Ai\\Agents\\ChatAssistantAgent', 'fallback'))->toBe('chat-assistant');
    expect($method->invoke($listener, 'App\\Ai\\Agents\\TweetWriterAgent', 'fallback'))->toBe('tweet-writer');
});

it('returns zero cost for unknown model', function () {
    $listener = new LogAiUsage;
    $method = new ReflectionMethod($listener, 'estimateCost');

    expect($method->invoke($listener, 'unknown_provider', 'unknown_model', 1000, 500))->toBe(0.0);
});

it('calculates cost correctly for known model from config', function () {
    $listener = new LogAiUsage;
    $method = new ReflectionMethod($listener, 'estimateCost');

    // gpt-5.2: prompt=$1.75, completion=$14.00 per million tokens
    // 1000 prompt tokens = (1000/1_000_000) * 1.75 = $0.00175
    // 500 completion tokens = (500/1_000_000) * 14.00 = $0.007
    // Total = $0.00875
    expect($method->invoke($listener, 'openai', 'gpt-5.2', 1000, 500))->toBe(0.00875);
});

it('persists duration_ms on ai usage log', function () {
    $user = loginAsUser();

    $log = \App\Models\AiUsageLog::query()->create([
        'user_id' => $user->id,
        'feature' => 'image_generation',
        'provider' => 'openai',
        'model' => 'dall-e-3',
        'prompt_tokens' => 0,
        'completion_tokens' => 0,
        'estimated_cost' => 0,
        'duration_ms' => 4500,
    ]);

    expect($log->refresh()->duration_ms)->toBe(4500);
});

it('calculates duration between start and completion events', function () {
    $listener = new LogAiUsage;
    $calculateDuration = new ReflectionMethod($listener, 'calculateDuration');

    // Simulate recording a start time
    $startTimes = new ReflectionProperty($listener, 'startTimes');
    $startTimes->setValue(null, ['inv-1' => hrtime(true) - 150_000_000]); // 150ms ago

    $duration = $calculateDuration->invoke($listener, 'inv-1');

    expect($duration)->toBeInt()->toBeGreaterThanOrEqual(100);

    // Clean up static state
    $startTimes->setValue(null, []);
});

it('calculates cost for model with date suffix', function () {
    $listener = new LogAiUsage;
    $method = new ReflectionMethod($listener, 'estimateCost');

    // gpt-5.2-2025-12-11 should match gpt-5.2 pricing
    expect($method->invoke($listener, 'openai', 'gpt-5.2-2025-12-11', 1000, 500))->toBe(0.00875);

    // gpt-5-mini-2025-08-07 should match gpt-5-mini pricing
    // 1000 prompt tokens = (1000/1_000_000) * 0.25 = $0.00025
    // 500 completion tokens = (500/1_000_000) * 2.00 = $0.001
    // Total = $0.00125
    expect($method->invoke($listener, 'openai', 'gpt-5-mini-2025-08-07', 1000, 500))->toBe(0.00125);
});

it('returns null duration for unknown invocation id', function () {
    $listener = new LogAiUsage;
    $calculateDuration = new ReflectionMethod($listener, 'calculateDuration');

    expect($calculateDuration->invoke($listener, 'unknown-id'))->toBeNull();
});
