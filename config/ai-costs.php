<?php

/**
 * AI model pricing per million tokens (in dollars).
 *
 * @see https://developers.openai.com/api/docs/pricing
 * @see https://www.anthropic.com/pricing
 * @see https://ai.google.dev/gemini-api/docs/pricing
 * @see https://docs.x.ai/developers/models
 * @see https://api-docs.deepseek.com/quick_start/pricing
 */
return [

    'openai' => [
        'gpt-5.2' => ['prompt' => 1.75, 'completion' => 14.00],
        'gpt-5-mini' => ['prompt' => 0.25, 'completion' => 2.00],
        'gpt-image-1.5' => ['prompt' => 5.00, 'completion' => 10.00],
    ],

    'anthropic' => [
        'claude-opus-4-6' => ['prompt' => 15.00, 'completion' => 75.00],
        'claude-sonnet-4-6' => ['prompt' => 3.00, 'completion' => 15.00],
        'claude-haiku-4-5-20251001' => ['prompt' => 0.80, 'completion' => 4.00],
    ],

    'gemini' => [
        'gemini-3.1-pro-preview' => ['prompt' => 2.00, 'completion' => 12.00],
        'gemini-3-pro-preview' => ['prompt' => 2.00, 'completion' => 12.00],
        'gemini-3-flash-preview' => ['prompt' => 0.50, 'completion' => 3.00],
        'gemini-3-pro-image-preview' => ['prompt' => 2.00, 'completion' => 120.00],
        'gemini-2.5-flash-image' => ['prompt' => 0.30, 'completion' => 3.00],
    ],

    'xai' => [
        'grok-4-1-fast-reasoning' => ['prompt' => 0.20, 'completion' => 0.50],
        'grok-imagine-image' => ['prompt' => 0.00, 'completion' => 0.00],
    ],

    'deepseek' => [
        'deepseek-chat' => ['prompt' => 0.28, 'completion' => 0.42],
    ],

];
