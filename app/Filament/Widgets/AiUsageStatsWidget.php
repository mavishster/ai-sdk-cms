<?php

namespace App\Filament\Widgets;

use App\Models\AiUsageLog;
use App\Models\Post;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AiUsageStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $today = now()->startOfDay();

        $tokensToday = AiUsageLog::query()
            ->where('created_at', '>=', $today)
            ->selectRaw('COALESCE(SUM(prompt_tokens), 0) + COALESCE(SUM(completion_tokens), 0) as total')
            ->value('total');

        $costToday = AiUsageLog::query()
            ->where('created_at', '>=', $today)
            ->sum('estimated_cost');

        $aiPostsCount = Post::query()
            ->where('is_ai_generated', true)
            ->count();

        $totalOperations = AiUsageLog::query()->count();

        return [
            Stat::make('Tokens Today', number_format($tokensToday))
                ->description('Prompt + completion')
                ->color('primary'),
            Stat::make('Cost Today', '$'.number_format($costToday, 4))
                ->description('Estimated spend')
                ->color('warning'),
            Stat::make('AI Posts', $aiPostsCount)
                ->description('AI-generated content')
                ->color('success'),
            Stat::make('Total AI Operations', number_format($totalOperations))
                ->description('All time')
                ->color('info'),
        ];
    }
}
