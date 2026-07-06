<?php

namespace App\Filament\Actions;

use App\Ai\Agents\TweetWriterAgent;
use App\Filament\Actions\Concerns\HasAiProviderFields;
use App\Models\Post;
use App\Models\SystemPrompt;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class CreateTweetAction extends Action
{
    use HasAiProviderFields;

    public static function getDefaultName(): ?string
    {
        return 'createTweet';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Create Tweet')
            ->icon(Heroicon::ChatBubbleLeftRight)
            ->color('info')
            ->disabled(fn (Action $action): bool => blank($action->getLivewire()->getRecord()->body))
            ->modalSubmitActionLabel('Generate')
            ->schema([
                Textarea::make('system_prompt')
                    ->label('System Prompt')
                    ->rows(4)
                    ->default(fn (): string => SystemPrompt::query()
                        ->where('operation', 'tweet-writer')
                        ->value('prompt') ?? ''),
                ...static::aiProviderFields(),
                Textarea::make('generated_tweet')
                    ->label('Generated Tweet')
                    ->readOnly()
                    ->rows(3)
                    ->placeholder('Click "Generate" to create a tweet')
                    ->afterLabel(
                        Action::make('copyTweet')
                            ->label('Copy')
                            ->icon(Heroicon::ClipboardDocument)
                            ->color('success')
                            ->size('sm')
                            ->alpineClickHandler(<<<'JS'
                                window.navigator.clipboard.writeText($get('generated_tweet') ?? '')
                                $tooltip('Copied!', {
                                    theme: $store.theme,
                                    timeout: 1000,
                                })
                                JS),
                    ),
            ])
            ->action(function (array $data, Action $action): void {
                /** @var Post $record */
                $record = $action->getLivewire()->getRecord();

                $customPrompt = filled($data['system_prompt'] ?? null) ? $data['system_prompt'] : null;

                if ($customPrompt) {
                    SystemPrompt::query()->updateOrCreate(
                        ['operation' => 'tweet-writer'],
                        ['label' => 'Tweet Writer', 'prompt' => $customPrompt],
                    );
                }

                try {
                    $response = (new TweetWriterAgent(customInstructions: $customPrompt))->prompt(
                        "Title: {$record->title}\n\n{$record->body}",
                        provider: static::resolveProvider($data),
                        model: static::resolveModel($data),
                    );

                    $tweet = mb_substr($response->text, 0, 280);
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Tweet generation failed')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                $livewire = $action->getLivewire();
                $index = array_key_last($livewire->mountedActions);
                $livewire->mountedActions[$index]['data']['generated_tweet'] = $tweet;

                Notification::make()
                    ->title('Tweet generated')
                    ->success()
                    ->send();

                $action->halt();
            });
    }
}
