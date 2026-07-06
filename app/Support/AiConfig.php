<?php

namespace App\Support;

use Laravel\Ai\Enums\Lab;

class AiConfig
{
    public static function defaultProvider(): string
    {
        return 'openai';
    }

    public static function defaultModel(?string $provider = null): string
    {
        $provider = $provider ?? self::defaultProvider();

        return self::defaultModelFor($provider);
    }

    public static function providerApiKey(string $provider): ?string
    {
        return config("ai.providers.{$provider}.key");
    }

    public static function isProviderConfigured(string $provider): bool
    {
        return filled(self::providerApiKey($provider));
    }

    /**
     * All providers from the Laravel AI SDK Lab enum.
     *
     * @return array<string, string>
     */
    public static function providers(): array
    {
        return collect(Lab::cases())
            ->mapWithKeys(fn (Lab $lab) => [
                $lab->value => self::providerDisplayName($lab),
            ])
            ->sort()
            ->all();
    }

    /**
     * Only providers that have an API key configured.
     *
     * @return array<string, string>
     */
    public static function configuredProviders(): array
    {
        return collect(Lab::cases())
            ->filter(fn (Lab $lab) => self::isProviderConfigured($lab->value))
            ->mapWithKeys(fn (Lab $lab) => [
                $lab->value => self::providerDisplayName($lab),
            ])
            ->sort()
            ->all();
    }

    /** @var array<string> */
    private const IMAGE_MODELS = [
        'gpt-image-1.5',
        'gemini-3-pro-image-preview',
        'gemini-2.5-flash-image',
        'grok-imagine-image',
    ];

    /**
     * @return array<string, array<string, string>>
     */
    public static function modelsPerProvider(): array
    {
        $costs = config('ai-costs', []);

        $result = [];
        foreach ($costs as $provider => $models) {
            foreach ($models as $modelName => $pricing) {
                $result[$provider][$modelName] = self::humanizeModelName($modelName);
            }
        }

        return $result;
    }

    /**
     * Text-only models per provider (excludes image models).
     *
     * @return array<string, array<string, string>>
     */
    public static function textModelsPerProvider(): array
    {
        return self::filterModelsPerProvider(image: false);
    }

    /**
     * Image-only models per provider (only providers with image models).
     *
     * @return array<string, array<string, string>>
     */
    public static function imageModelsPerProvider(): array
    {
        return self::filterModelsPerProvider(image: true);
    }

    /**
     * Only providers that have at least one image model configured.
     *
     * @return array<string, string>
     */
    public static function configuredImageProviders(): array
    {
        $imageProviders = array_keys(self::imageModelsPerProvider());

        return collect(self::configuredProviders())
            ->only($imageProviders)
            ->all();
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function filterModelsPerProvider(bool $image): array
    {
        $all = self::modelsPerProvider();
        $result = [];

        foreach ($all as $provider => $models) {
            foreach ($models as $modelName => $displayName) {
                $isImage = in_array($modelName, self::IMAGE_MODELS);

                if ($isImage === $image) {
                    $result[$provider][$modelName] = $displayName;
                }
            }
        }

        return $result;
    }

    private static function providerDisplayName(Lab $lab): string
    {
        return match ($lab) {
            Lab::OpenAI => 'OpenAI',
            Lab::Anthropic => 'Anthropic',
            Lab::Gemini => 'Gemini',
            Lab::Groq => 'Groq',
            Lab::xAI => 'xAI',
            Lab::DeepSeek => 'DeepSeek',
            Lab::Mistral => 'Mistral',
            Lab::Cohere => 'Cohere',
            Lab::Jina => 'Jina',
            Lab::VoyageAI => 'VoyageAI',
            Lab::ElevenLabs => 'ElevenLabs',
            Lab::Ollama => 'Ollama',
            Lab::OpenRouter => 'OpenRouter',
            Lab::Azure => 'Azure OpenAI',
        };
    }

    private static function humanizeModelName(string $name): string
    {
        $map = [
            'gpt-5.2' => 'GPT-5.2',
            'gpt-5-mini' => 'GPT-5 Mini',
            'gpt-image-1.5' => 'GPT Image 1.5',
            'claude-opus-4-6' => 'Claude Opus 4.6',
            'claude-sonnet-4-6' => 'Claude Sonnet 4.6',
            'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5',
            'gemini-3.1-pro-preview' => 'Gemini 3.1 Pro',
            'gemini-3-pro-preview' => 'Gemini 3 Pro',
            'gemini-3-flash-preview' => 'Gemini 3 Flash',
            'gemini-3-pro-image-preview' => 'Gemini 3 Pro Image',
            'gemini-2.5-flash-image' => 'Gemini 2.5 Flash Image',
            'grok-4-1-fast-reasoning' => 'Grok 4.1 Fast',
            'grok-imagine-image' => 'Grok Imagine',
            'deepseek-chat' => 'DeepSeek Chat',
        ];

        return $map[$name] ?? $name;
    }

    private static function defaultModelFor(string $provider): string
    {
        return match ($provider) {
            'openai' => 'gpt-5-mini',
            'anthropic' => 'claude-sonnet-4-6',
            'gemini' => 'gemini-3-flash-preview',
            'xai' => 'grok-4-1-fast-reasoning',
            'deepseek' => 'deepseek-chat',
            default => 'gpt-5-mini',
        };
    }
}
