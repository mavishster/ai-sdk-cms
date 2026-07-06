<?php

use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\SystemPrompt;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Image;
use Livewire\Livewire;

beforeEach(fn () => loginAsUser());

it('generates an image and halts the action to keep modal open', function () {
    Image::fake();
    Storage::fake();

    $post = Post::factory()->create();

    $component = Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('generateFeaturedImage', [
            'system_prompt' => 'A beautiful landscape',
            'ai_provider' => 'openai',
        ])
        ->assertActionHalted('generateFeaturedImage')
        ->assertNotified('Image generated');

    Image::assertGenerated(fn ($prompt) => str_contains($prompt->prompt, 'A beautiful landscape'));
});

it('does not update the post until apply to post is clicked', function () {
    Image::fake();
    Storage::fake();

    $post = Post::factory()->create(['featured_image_path' => null]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('generateFeaturedImage', [
            'system_prompt' => 'A sunset over mountains',
            'ai_provider' => 'openai',
        ])
        ->assertActionHalted('generateFeaturedImage');

    expect($post->refresh()->featured_image_path)->toBeNull();
});

it('fills the form with system prompt template', function () {
    Image::fake();
    Storage::fake();

    SystemPrompt::factory()->create([
        'operation' => 'featured-image',
        'prompt' => 'Create an image for: {title}',
    ]);

    $post = Post::factory()->create(['title' => 'My Great Post']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('generateFeaturedImage')
        ->assertActionHalted('generateFeaturedImage');

    Image::assertGenerated(fn ($prompt) => str_contains($prompt->prompt, 'My Great Post'));
});

it('shows error notification when image generation fails', function () {
    Image::fake(function () {
        throw new \RuntimeException('Provider unavailable');
    });

    $post = Post::factory()->create();

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('generateFeaturedImage', [
            'system_prompt' => 'A test prompt',
            'ai_provider' => 'openai',
        ])
        ->assertActionHalted('generateFeaturedImage')
        ->assertNotified('Image generation failed');
});
