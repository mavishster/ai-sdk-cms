<?php

namespace App\Filament\Actions\Concerns;

use App\Support\AiConfig;
use Filament\Forms\Components\Radio;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Laravel\Ai\Enums\Lab;

trait HasAiProviderFields
{
    /**
     * @return array<\Filament\Schemas\Components\Component>
     */
    public static function aiProviderFields(): array
    {
        return [
            Grid::make(2)
                ->schema([
                    Radio::make('ai_provider')
                        ->label('Provider')
                        ->options(AiConfig::configuredProviders())
                        ->default(AiConfig::defaultProvider())
                        ->live(),
                    Radio::make('ai_model')
                        ->label('Model')
                        ->options(fn (Get $get): array => AiConfig::textModelsPerProvider()[$get('ai_provider') ?? AiConfig::defaultProvider()] ?? [])
                        ->default(AiConfig::defaultModel()),
                ]),
        ];
    }

    public static function resolveProvider(array $data): Lab
    {
        $provider = $data['ai_provider'] ?? AiConfig::defaultProvider();

        return Lab::from($provider);
    }

    public static function resolveModel(array $data): string
    {
        return $data['ai_model'] ?? AiConfig::defaultModel($data['ai_provider'] ?? null);
    }
}
