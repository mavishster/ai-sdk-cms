<?php

use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use Laravel\Ai\Image;
use Livewire\Livewire;

beforeEach(fn () => loginAsUser());

it('generates an image from the post title', function () {
    Image::fake();

    $post = Post::factory()->create([
        'title' => 'The Future of Renewable Energy',
        'excerpt' => 'Exploring solar and wind power innovations.',
    ]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('generateFeaturedImage', data: [
            'system_prompt' => "Generate a featured image for: {$post->title}",
            'ai_provider' => 'openai',
        ])
        ->assertActionHalted('generateFeaturedImage');

    Image::assertGenerated(fn ($prompt) => $prompt->contains('The Future of Renewable Energy'));
});

it('builds a landscape image prompt from post title', function () {
    Image::fake();

    $post = Post::factory()->create([
        'title' => 'Mountain Hiking Guide',
        'excerpt' => 'Best trails in the Alps.',
    ]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('generateFeaturedImage', data: [
            'system_prompt' => "Generate a featured image for: {$post->title}",
            'ai_provider' => 'openai',
        ])
        ->assertActionHalted('generateFeaturedImage');

    Image::assertGenerated(fn ($prompt) => $prompt->contains('Mountain Hiking Guide') && $prompt->isLandscape());
});
