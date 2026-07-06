<?php

namespace App\Filament\Widgets;

use App\Models\Post;
use App\PostStatus;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ContentStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalPosts = Post::query()->count();
        $publishedPosts = Post::query()->where('status', PostStatus::Published)->count();
        $draftPosts = Post::query()->where('status', PostStatus::Draft)->count();
        $aiGeneratedPosts = Post::query()->where('is_ai_generated', true)->count();
        $aiPercentage = $totalPosts > 0 ? round(($aiGeneratedPosts / $totalPosts) * 100) : 0;

        return [
            Stat::make('Total Posts', $totalPosts)
                ->description('All content')
                ->color('primary'),
            Stat::make('Published', $publishedPosts)
                ->description('Live on site')
                ->color('success'),
            Stat::make('Drafts', $draftPosts)
                ->description('In progress')
                ->color('warning'),
            Stat::make('AI Generated', $aiGeneratedPosts)
                ->description("{$aiPercentage}% of total")
                ->color('info'),
        ];
    }
}
