<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Actions\CreateTweetAction;
use App\Filament\Actions\GenerateFeaturedImageAction;
use App\Filament\Actions\SuggestTitleAction;
use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SuggestTitleAction::make(),
            GenerateFeaturedImageAction::make(),
            CreateTweetAction::make(),
            DeleteAction::make(),
        ];
    }
}
