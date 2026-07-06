<?php

namespace App\Filament\Actions;

use App\Ai\Agents\TranslatorAgent;
use App\Filament\Actions\Concerns\HasAiProviderFields;
use App\Models\Post;
use App\Models\SystemPrompt;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class TranslatePostAction extends Action
{
    use HasAiProviderFields;

    public static function getDefaultName(): ?string
    {
        return 'translatePost';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Translate')
            ->icon(Heroicon::Language)
            ->color('info')
            ->fillForm(function (array $data, Action $action): array {
                /** @var Post $record */
                $record = $action->getLivewire()->getRecord();
                $language = $data['language'] ?? 'Spanish';
                $customPrompt = filled($data['system_prompt'] ?? null) ? $data['system_prompt'] : null;

                try {
                    $response = (new TranslatorAgent(
                        language: $language,
                        customInstructions: $customPrompt,
                    ))->prompt(
                        $record->body,
                        provider: static::resolveProvider($data),
                        model: static::resolveModel($data),
                    );
                } catch (\Throwable $e) {
                    Notification::make()->title('AI request failed')->body($e->getMessage())->danger()->send();
                    $action->halt();
                }

                return [
                    'language' => $language,
                    'system_prompt' => $data['system_prompt'] ?? SystemPrompt::query()
                        ->where('operation', 'translator')
                        ->value('prompt') ?? '',
                    'translated_content' => $response->text,
                    'create_draft' => false,
                ];
            })
            ->schema([
                Select::make('language')
                    ->label('Target Language')
                    ->options([
                        'Spanish' => 'Spanish',
                        'French' => 'French',
                        'German' => 'German',
                        'Portuguese' => 'Portuguese',
                        'Japanese' => 'Japanese',
                        'Chinese' => 'Chinese',
                        'Korean' => 'Korean',
                        'Italian' => 'Italian',
                        'Dutch' => 'Dutch',
                        'Russian' => 'Russian',
                    ])
                    ->default('Spanish')
                    ->required(),
                Textarea::make('system_prompt')
                    ->label('System Prompt')
                    ->rows(4)
                    ->default(fn (): string => SystemPrompt::query()
                        ->where('operation', 'translator')
                        ->value('prompt') ?? ''),
                ...static::aiProviderFields(),
                Textarea::make('translated_content')
                    ->label('Translated Content')
                    ->rows(12)
                    ->required(),
                Toggle::make('create_draft')
                    ->label('Create as new draft post')
                    ->default(false),
            ])
            ->action(function (array $data, Action $action): void {
                /** @var Post $record */
                $record = $action->getLivewire()->getRecord();

                if ($data['create_draft'] ?? false) {
                    $newPost = $record->replicate(['id', 'slug', 'published_at']);
                    $newPost->title = $record->title." ({$data['language']})";
                    $newPost->slug = Str::slug($newPost->title);
                    $newPost->body = $data['translated_content'];
                    $newPost->status = 'draft';
                    $newPost->is_ai_generated = true;
                    $newPost->save();

                    Notification::make()
                        ->title("Draft created: {$newPost->title}")
                        ->success()
                        ->send();

                    return;
                }

                $record->update([
                    'body' => $data['translated_content'],
                ]);

                Notification::make()
                    ->title('Post translated successfully')
                    ->success()
                    ->send();
            });
    }
}
