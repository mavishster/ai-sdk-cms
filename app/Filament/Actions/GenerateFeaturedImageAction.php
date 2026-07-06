<?php

namespace App\Filament\Actions;

use App\Filament\Actions\Concerns\HasAiProviderFields;
use App\Models\Post;
use App\Models\SystemPrompt;
use App\Support\AiConfig;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Laravel\Ai\Image;

class GenerateFeaturedImageAction extends Action
{
    use HasAiProviderFields;

    public static function getDefaultName(): ?string
    {
        return 'generateFeaturedImage';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Generate Featured Image')
            ->icon(Heroicon::Photo)
            ->color('warning')
            ->modalSubmitActionLabel('Generate')
            ->fillForm(function (Action $action): array {
                /** @var Post $record */
                $record = $action->getLivewire()->getRecord();

                $template = SystemPrompt::query()
                    ->where('operation', 'featured-image')
                    ->value('prompt') ?? '';

                $prompt = str_replace(
                    ['{title}', '{excerpt}'],
                    [$record->title, $record->excerpt ?? ''],
                    $template,
                );

                return [
                    'system_prompt' => $prompt,
                    'generated_image_path' => '',
                ];
            })
            ->schema([
                Textarea::make('system_prompt')
                    ->label('Image Prompt')
                    ->rows(4),
                Grid::make(2)
                    ->schema([
                        Radio::make('ai_provider')
                            ->label('Provider')
                            ->options(AiConfig::configuredImageProviders())
                            ->default(static::defaultImageProvider())
                            ->live(),
                        Radio::make('ai_model')
                            ->label('Model')
                            ->options(fn (Get $get): array => AiConfig::imageModelsPerProvider()[$get('ai_provider') ?? static::defaultImageProvider()] ?? [])
                            ->default(static::defaultImageModel()),
                    ]),
                Hidden::make('generated_image_path'),
                Placeholder::make('image_preview')
                    ->label('Generated Image')
                    ->content(fn (Get $get): HtmlString => new HtmlString(
                        filled($get('generated_image_path'))
                            ? '<img src="'.e(Storage::disk('public')->url($get('generated_image_path'))).'" class="rounded-lg max-w-full" style="max-height: 400px;" />'
                            : '<p class="text-sm text-gray-500 italic">Click "Generate" to create an image</p>'
                    )),
            ])
            ->extraModalFooterActions([
                Action::make('applyToPost')
                    ->label('Apply to Post')
                    ->color('success')
                    ->icon(Heroicon::Check)
                    ->action(function (array $mountedActions, Action $action): void {
                        $path = $mountedActions[0]->getRawData()['generated_image_path'] ?? '';

                        if (blank($path)) {
                            Notification::make()
                                ->title('No image generated yet')
                                ->warning()
                                ->send();

                            return;
                        }

                        $livewire = $action->getLivewire();
                        $livewire->data['featured_image_path'] = $path;

                        Notification::make()
                            ->title('Featured image applied — click Save to keep it')
                            ->success()
                            ->send();
                    })
                    ->cancelParentActions(),
            ])
            ->action(function (array $data, Action $action): void {
                $prompt = $data['system_prompt'];

                $previousPath = $data['generated_image_path'] ?? '';
                if (filled($previousPath) && Storage::disk('public')->exists($previousPath)) {
                    Storage::disk('public')->delete($previousPath);
                }

                $provider = static::resolveProviderForImage($data);
                $model = filled($data['ai_model'] ?? null) ? $data['ai_model'] : null;

                try {
                    $listener = function (ResponseReceived $event): void {
                        $url = (string) $event->request->url();

                        if (! str_contains($url, 'generativelanguage.googleapis.com')) {
                            return;
                        }

                        $body = $event->response->json();

                        // Strip base64 image data to keep logs readable
                        $parts = data_get($body, 'candidates.0.content.parts', []);
                        foreach ($parts as &$part) {
                            if (data_get($part, 'inlineData.data')) {
                                $part['inlineData']['data'] = '[BASE64_STRIPPED:'.strlen($part['inlineData']['data']).' chars]';
                            }
                        }
                        unset($part);
                        data_set($body, 'candidates.0.content.parts', $parts);

                        Log::info('Raw Gemini image API response', [
                            'url' => $url,
                            'status' => $event->response->status(),
                            'body' => $body,
                        ]);
                    };

                    Event::listen(ResponseReceived::class, $listener);

                    $response = Image::of($prompt)
                        ->landscape()
                        ->timeout(120)
                        ->generate(provider: $provider, model: $model);

                    if ($response->count() === 0) {
                        throw new \RuntimeException('The provider returned no images. Try a different model.');
                    }

                    $path = $response->storePublicly('posts/featured-images', 'public');
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Image generation failed')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                $livewire = $action->getLivewire();
                $index = array_key_last($livewire->mountedActions);
                $livewire->mountedActions[$index]['data']['generated_image_path'] = $path;

                Notification::make()
                    ->title('Image generated')
                    ->success()
                    ->send();

                $action->halt();
            });
    }

    private static function defaultImageProvider(): string
    {
        $imageProviders = array_keys(AiConfig::configuredImageProviders());
        $default = AiConfig::defaultProvider();

        return in_array($default, $imageProviders) ? $default : ($imageProviders[0] ?? 'openai');
    }

    private static function defaultImageModel(): string
    {
        $provider = static::defaultImageProvider();
        $models = AiConfig::imageModelsPerProvider()[$provider] ?? [];

        return array_key_first($models) ?? '';
    }

    private static function resolveProviderForImage(array $data): string
    {
        return $data['ai_provider'] ?? static::defaultImageProvider();
    }
}
