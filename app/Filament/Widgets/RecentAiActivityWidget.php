<?php

namespace App\Filament\Widgets;

use App\Models\AiUsageLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentAiActivityWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => AiUsageLog::query()->with('user')->latest())
            ->heading('Recent AI Activity')
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('feature')
                    ->label('Feature')
                    ->formatStateUsing(fn (string $state): string => str($state)->replace('-', ' ')->replace('_', ' ')->title()->toString())
                    ->badge(),
                TextColumn::make('provider')
                    ->label('Provider')
                    ->formatStateUsing(fn (string $state): string => str($state)->title()->toString()),
                TextColumn::make('model')
                    ->label('Model')
                    ->limit(25),
                TextColumn::make('prompt_tokens')
                    ->label('Prompt')
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('completion_tokens')
                    ->label('Completion')
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('estimated_cost')
                    ->label('Cost')
                    ->formatStateUsing(fn (string $state): string => (float) $state > 0 ? '$'.number_format((float) $state, 4) : '-')
                    ->alignEnd(),
                TextColumn::make('user.name')
                    ->label('User'),
                TextColumn::make('created_at')
                    ->label('When')
                    ->since(),
            ]);
    }
}
