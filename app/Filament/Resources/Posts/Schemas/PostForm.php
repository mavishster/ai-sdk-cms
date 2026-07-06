<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Ai\Agents\TranslatorAgent;
use App\Filament\Actions\Concerns\HasAiProviderFields;
use App\PostStatus;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Flex::make([
                    Section::make('Content')
                        ->schema([
                            TextInput::make('title')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state) {
                                    if (($get('slug') ?? '') !== Str::slug($old)) {
                                        return;
                                    }
                                    $set('slug', Str::slug($state));
                                }),
                            TextInput::make('slug')
                                ->required()
                                ->unique(),
                            Textarea::make('excerpt')
                                ->rows(3),
                            MarkdownEditor::make('body')
                                ->label('Body (English)')
                                ->columnSpanFull(),
                            MarkdownEditor::make('body_lt')
                                ->label('Body (Lithuanian)')
                                ->columnSpanFull()
                                ->afterLabel(
                                    Action::make('translateToLithuanian')
                                        ->label('Translate to Lithuanian')
                                        ->icon(\Filament\Support\Icons\Heroicon::Language)
                                        ->color('info')
                                        ->size('sm')
                                        ->schema([
                                            ...HasAiProviderFields::aiProviderFields(),
                                        ])
                                        ->action(function (array $data, Get $schemaGet, Set $schemaSet): void {
                                            $body = $schemaGet('body');

                                            if (blank($body)) {
                                                Notification::make()
                                                    ->title('No English content to translate')
                                                    ->warning()
                                                    ->send();

                                                return;
                                            }

                                            try {
                                                $response = (new TranslatorAgent(language: 'Lithuanian'))->prompt(
                                                    $body,
                                                    provider: HasAiProviderFields::resolveProvider($data),
                                                    model: HasAiProviderFields::resolveModel($data),
                                                );

                                                $schemaSet('body_lt', $response->text);

                                                Notification::make()
                                                    ->title('Translated to Lithuanian')
                                                    ->success()
                                                    ->send();
                                            } catch (\Throwable $e) {
                                                Notification::make()
                                                    ->title('Translation failed')
                                                    ->body($e->getMessage())
                                                    ->danger()
                                                    ->send();
                                            }
                                        }),
                                ),
                        ]),
                    Section::make('Meta')
                        ->schema([
                            Select::make('category_id')
                                ->relationship('category', 'name')
                                ->searchable()
                                ->preload(),
                            Select::make('tags')
                                ->relationship('tags', 'name')
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->createOptionForm([
                                    TextInput::make('name')
                                        ->required()
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),
                                    TextInput::make('slug')
                                        ->required(),
                                ]),
                            Select::make('status')
                                ->options(PostStatus::class)
                                ->default(PostStatus::Draft)
                                ->required(),
                            DateTimePicker::make('published_at'),
                            Hidden::make('featured_image_path')
                                ->live(),
                            Placeholder::make('featured_image_preview')
                                ->label('Featured Image')
                                ->content(fn (Get $get): HtmlString => new HtmlString(
                                    filled($get('featured_image_path'))
                                        ? '<img src="'.e(Storage::disk('public')->url($get('featured_image_path'))).'" alt="Featured image" class="rounded-lg" style="max-height: 200px;" />'
                                        : '<p class="text-sm text-gray-500 italic">Use "Generate Featured Image" to create one</p>'
                                ))
                                ->afterLabel(
                                    Action::make('removeFeaturedImage')
                                        ->label('Remove')
                                        ->icon(\Filament\Support\Icons\Heroicon::Trash)
                                        ->color('danger')
                                        ->size('sm')
                                        ->action(function (Set $schemaSet, Get $schemaGet): void {
                                            $path = $schemaGet('featured_image_path');

                                            if (filled($path) && Storage::disk('public')->exists($path)) {
                                                Storage::disk('public')->delete($path);
                                            }

                                            $schemaSet('featured_image_path', null);
                                        })
                                        ->visible(fn (Get $schemaGet): bool => filled($schemaGet('featured_image_path'))),
                                ),
                            Toggle::make('is_ai_generated')
                                ->default(false),
                        ])->grow(false),
                ])->from('md')->columnSpanFull(),
            ]);
    }
}
