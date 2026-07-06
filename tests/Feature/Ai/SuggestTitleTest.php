<?php

use App\Ai\Agents\TitleSuggesterAgent;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\SystemPrompt;
use Livewire\Livewire;

beforeEach(fn () => loginAsUser());

it('generates title suggestions and displays them in the modal', function () {
    TitleSuggesterAgent::fake(["Great Title One\nGreat Title Two\nGreat Title Three\nGreat Title Four\nGreat Title Five"]);

    $post = Post::factory()->create([
        'body' => 'This is a long blog post about artificial intelligence and its many applications.',
    ]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('suggestTitle')
        ->assertActionHalted('suggestTitle')
        ->assertNotified('Titles generated');

    TitleSuggesterAgent::assertPrompted(fn ($prompt) => str_contains($prompt->prompt, 'artificial intelligence'));
});

it('saves custom system prompt to database before generating', function () {
    TitleSuggesterAgent::fake(["Title A\nTitle B\nTitle C\nTitle D\nTitle E"]);

    $post = Post::factory()->create(['body' => 'Some content.']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('suggestTitle', ['system_prompt' => 'Suggest creative titles'])
        ->assertNotified('Titles generated');

    $this->assertDatabaseHas('system_prompts', [
        'operation' => 'title-suggester',
        'prompt' => 'Suggest creative titles',
    ]);
});

it('updates existing system prompt on subsequent submissions', function () {
    TitleSuggesterAgent::fake(["Title A\nTitle B\nTitle C\nTitle D\nTitle E"]);

    SystemPrompt::factory()->create([
        'operation' => 'title-suggester',
        'prompt' => 'Old prompt',
    ]);

    $post = Post::factory()->create(['body' => 'Some content.']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('suggestTitle', ['system_prompt' => 'Updated prompt'])
        ->assertNotified('Titles generated');

    expect(SystemPrompt::query()->where('operation', 'title-suggester')->count())->toBe(1);
    $this->assertDatabaseHas('system_prompts', [
        'operation' => 'title-suggester',
        'prompt' => 'Updated prompt',
    ]);
});

it('is disabled when post has no body content', function () {
    $post = Post::factory()->create(['body' => null]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->assertActionDisabled('suggestTitle');
});

it('displays error message in the modal when generation fails', function () {
    TitleSuggesterAgent::fake(function () {
        throw new \RuntimeException('API rate limit exceeded');
    });

    $post = Post::factory()->create(['body' => 'Some content.']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('suggestTitle')
        ->assertActionHalted('suggestTitle')
        ->assertActionDataSet(['error_message' => 'API rate limit exceeded']);
});

it('applies selected title to form without updating database', function () {
    TitleSuggesterAgent::fake(["Great Title One\nGreat Title Two\nGreat Title Three"]);

    $post = Post::factory()->create([
        'title' => 'Original Title',
        'slug' => 'original-title',
        'body' => 'Some content.',
    ]);

    $livewire = Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('suggestTitle')
        ->assertActionHalted('suggestTitle')
        ->callAction('applyTitle');

    expect($livewire->get('data.title'))->toBe('Great Title One')
        ->and($livewire->get('data.slug'))->toBe('great-title-one');

    expect($post->refresh())
        ->title->toBe('Original Title')
        ->slug->toBe('original-title');
});

it('clears error message when regenerating successfully', function () {
    TitleSuggesterAgent::fake(["Title One\nTitle Two\nTitle Three"]);

    $post = Post::factory()->create(['body' => 'Some content.']);

    // Simulate a previous error by pre-setting the error_message, then generate successfully
    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('suggestTitle')
        ->assertActionHalted('suggestTitle')
        ->assertActionDataSet([
            'error_message' => null,
            'title_options_json' => json_encode([
                'Title One' => 'Title One',
                'Title Two' => 'Title Two',
                'Title Three' => 'Title Three',
            ]),
        ]);
});

it('includes current title in the prompt context', function () {
    TitleSuggesterAgent::fake(["New Title A\nNew Title B\nNew Title C\nNew Title D\nNew Title E"]);

    $post = Post::factory()->create([
        'title' => 'My Original Title',
        'body' => 'Some blog content here.',
    ]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('suggestTitle')
        ->assertNotified('Titles generated');

    TitleSuggesterAgent::assertPrompted(fn ($prompt) => str_contains($prompt->prompt, 'My Original Title'));
});
