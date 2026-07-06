<?php

use App\Filament\Widgets\AiUsageChartWidget;
use App\Filament\Widgets\AiUsageStatsWidget;
use App\Filament\Widgets\ContentStatsWidget;
use App\Filament\Widgets\RecentAiActivityWidget;
use App\Models\AiUsageLog;
use App\Models\Post;
use App\Models\User;
use Livewire\Livewire;

beforeEach(fn () => loginAsUser());

it('renders content stats widget with correct counts', function () {
    Post::factory(3)->published()->create();
    Post::factory(2)->draft()->create();
    Post::factory(1)->aiGenerated()->published()->create();

    Livewire::test(ContentStatsWidget::class)
        ->assertSuccessful()
        ->assertSeeText('6')
        ->assertSeeText('4')
        ->assertSeeText('2');
});

it('renders AI usage stats widget', function () {
    $user = User::first();

    AiUsageLog::factory(3)->recycle($user)->create([
        'created_at' => now(),
    ]);

    Livewire::test(AiUsageStatsWidget::class)
        ->assertSuccessful();
});

it('renders AI usage chart widget', function () {
    Livewire::test(AiUsageChartWidget::class)
        ->assertSuccessful();
});

it('renders recent AI activity widget', function () {
    $user = User::first();

    AiUsageLog::factory(5)->recycle($user)->create();

    Livewire::test(RecentAiActivityWidget::class)
        ->assertSuccessful();
});
