<?php

namespace App\Filament\Actions;

use App\Ai\Agents\TitleSuggesterAgent;
use App\Filament\Actions\Concerns\HasAiProviderFields;
use App\Models\Post;
use App\Models\SystemPrompt;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class SuggestTitleAction extends Action
{
    use HasAiProviderFields;

    public static function getDefaultName(): ?string
    {
        return 'suggestTitle';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Suggest Titles')
            ->icon(Heroicon::Sparkles)
            ->color('info')
            ->disabled(fn (Action $action): bool => blank($action->getLivewire()->getRecord()->body))
            ->modalSubmitActionLabel('Generate')
            ->schema([
                Textarea::make('system_prompt')
                    ->label('System Prompt')
                    ->rows(4)
                    ->default(fn (): string => SystemPrompt::query()
                        ->where('operation', 'title-suggester')
                        ->value('prompt') ?? ''),
                ...static::aiProviderFields(),
                Hidden::make('title_options_json'),
                Hidden::make('error_message'),
                Placeholder::make('error_alert')
                    ->hiddenLabel()
                    ->content(fn (Get $get): HtmlString => new HtmlString(
                        '<div class="rounded-lg bg-danger-50 p-4 text-sm text-danger-600 dark:bg-danger-400/10 dark:text-danger-400">'
                        .e($get('error_message'))
                        .'</div>'
                    ))
                    ->visible(fn (Get $get): bool => filled($get('error_message'))),
                Radio::make('selected_title')
                    ->label('Suggested Titles')
                    ->options(fn (Get $get): array => json_decode($get('title_options_json') ?: '[]', true) ?: [])
                    ->visible(fn (Get $get): bool => filled(json_decode($get('title_options_json') ?: '[]', true))),
            ])
            ->extraModalFooterActions([
                Action::make('applyTitle')
                    ->label('Apply Selected Title')
                    ->color('success')
                    ->icon(Heroicon::Check)
                    ->action(function (array $mountedActions, Action $action): void {
                        $selectedTitle = $mountedActions[0]->getRawData()['selected_title'] ?? '';

                        if (blank($selectedTitle)) {
                            Notification::make()
                                ->title('No title selected')
                                ->warning()
                                ->send();

                            return;
                        }

                        $livewire = $action->getLivewire();
                        $livewire->data['title'] = $selectedTitle;
                        $livewire->data['slug'] = Str::slug($selectedTitle);

                        Notification::make()
                            ->title('Title applied')
                            ->success()
                            ->send();
                    })
                    ->cancelParentActions(),
            ])
            ->action(function (array $data, Action $action): void {
                $livewire = $action->getLivewire();
                $index = array_key_last($livewire->mountedActions);
                $livewire->mountedActions[$index]['data']['error_message'] = null;
                $livewire->mountedActions[$index]['data']['title_options_json'] = null;
                $livewire->mountedActions[$index]['data']['selected_title'] = null;

                /** @var Post $record */
                $record = $livewire->getRecord();

                $customPrompt = filled($data['system_prompt'] ?? null) ? $data['system_prompt'] : null;

                if ($customPrompt) {
                    SystemPrompt::query()->updateOrCreate(
                        ['operation' => 'title-suggester'],
                        ['label' => 'Title Suggester', 'prompt' => $customPrompt],
                    );
                }

                try {
                    $context = filled($record->title)
                        ? "Current title: {$record->title}\n\nPost body:\n{$record->body}"
                        : "Post body:\n{$record->body}";

                    $response = (new TitleSuggesterAgent(customInstructions: $customPrompt))->prompt(
                        $context,
                        provider: static::resolveProvider($data),
                        model: static::resolveModel($data),
                    );

                    $titles = collect(explode("\n", trim($response->text)))
                        ->map(fn (string $line): string => trim($line))
                        ->filter(fn (string $line): bool => filled($line))
                        ->take(5)
                        ->values();

                    if ($titles->isEmpty()) {
                        Notification::make()
                            ->title('No titles could be generated')
                            ->warning()
                            ->send();

                        return;
                    }

                    $titleOptions = $titles->mapWithKeys(fn (string $title): array => [$title => $title])->all();

                    $livewire->mountedActions[$index]['data']['title_options_json'] = json_encode($titleOptions);
                    $livewire->mountedActions[$index]['data']['selected_title'] = $titles->first();

                    Notification::make()
                        ->title('Titles generated')
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    $livewire->mountedActions[$index]['data']['error_message'] = $e->getMessage();
                }

                $action->halt();
            });
    }
}
