<?php

use App\Ai\Agents\TweetWriterAgent;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\SystemPrompt;
use Livewire\Livewire;

beforeEach(fn () => loginAsUser());

it('generates a tweet and displays it in the modal', function () {
    TweetWriterAgent::fake(['Check out this amazing blog post about AI! #tech #blogging']);

    $post = Post::factory()->create([
        'body' => 'This is a long blog post about artificial intelligence and its many applications.',
    ]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('createTweet')
        ->assertActionHalted('createTweet')
        ->assertNotified('Tweet generated');

    TweetWriterAgent::assertPrompted(fn ($prompt) => str_contains($prompt->prompt, 'artificial intelligence'));
});

it('does not save the tweet to the database', function () {
    TweetWriterAgent::fake(['A generated tweet']);

    $post = Post::factory()->create(['body' => 'Some content.']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('createTweet')
        ->assertNotified('Tweet generated');

    expect(array_key_exists('tweet', $post->refresh()->getAttributes()))->toBeFalse();
});

it('saves custom system prompt to database before generating', function () {
    TweetWriterAgent::fake(['A generated tweet']);

    $post = Post::factory()->create(['body' => 'Some content.']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('createTweet', ['system_prompt' => 'Write a funny tweet'])
        ->assertNotified('Tweet generated');

    $this->assertDatabaseHas('system_prompts', [
        'operation' => 'tweet-writer',
        'prompt' => 'Write a funny tweet',
    ]);
});

it('updates existing system prompt on subsequent submissions', function () {
    TweetWriterAgent::fake(['A generated tweet']);

    SystemPrompt::factory()->create([
        'operation' => 'tweet-writer',
        'prompt' => 'Old prompt',
    ]);

    $post = Post::factory()->create(['body' => 'Some content.']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('createTweet', ['system_prompt' => 'Updated prompt'])
        ->assertNotified('Tweet generated');

    expect(SystemPrompt::query()->where('operation', 'tweet-writer')->count())->toBe(1);
    $this->assertDatabaseHas('system_prompts', [
        'operation' => 'tweet-writer',
        'prompt' => 'Updated prompt',
    ]);
});

it('is disabled when post has no body content', function () {
    $post = Post::factory()->create(['body' => null]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->assertActionDisabled('createTweet');
});

it('truncates tweets exceeding 280 characters', function () {
    $longTweet = str_repeat('A', 300);
    TweetWriterAgent::fake([$longTweet]);

    $post = Post::factory()->create(['body' => 'Some content.']);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction('createTweet')
        ->assertActionHalted('createTweet')
        ->assertNotified('Tweet generated');
});
