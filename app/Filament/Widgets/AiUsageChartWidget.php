<?php

namespace App\Filament\Widgets;

use App\Models\AiUsageLog;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;

class AiUsageChartWidget extends ChartWidget
{
    protected ?string $heading = 'AI Token Usage (30 Days)';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $start = now()->subDays(29)->startOfDay();
        $end = now()->endOfDay();

        $logs = AiUsageLog::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as date, feature, SUM(prompt_tokens) + SUM(completion_tokens) as tokens')
            ->groupByRaw('DATE(created_at), feature')
            ->get();

        $period = CarbonPeriod::create($start, $end);
        $labels = collect($period)->map(fn ($date) => $date->format('M d'))->all();
        $dates = collect($period)->map(fn ($date) => $date->format('Y-m-d'))->all();

        $features = $logs->pluck('feature')->unique()->values();

        $colors = [
            '#f59e0b', '#3b82f6', '#10b981', '#ef4444',
            '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16',
        ];

        $datasets = $features->map(function (string $feature, int $index) use ($logs, $dates, $colors): array {
            $featureLogs = $logs->where('feature', $feature)->keyBy('date');

            return [
                'label' => str($feature)->replace('-', ' ')->replace('_', ' ')->title()->toString(),
                'data' => collect($dates)->map(fn (string $date): int => (int) ($featureLogs[$date]->tokens ?? 0))->all(),
                'borderColor' => $colors[$index % count($colors)],
                'backgroundColor' => $colors[$index % count($colors)].'33',
                'fill' => true,
                'tension' => 0.3,
            ];
        })->all();

        if (empty($datasets)) {
            $datasets = [
                [
                    'label' => 'No data yet',
                    'data' => array_fill(0, count($labels), 0),
                    'borderColor' => '#9ca3af',
                ],
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
