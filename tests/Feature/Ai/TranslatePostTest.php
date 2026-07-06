<?php

use App\Ai\Agents\TranslatorAgent;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(fn () => loginAsUser());

it('translates English body to Lithuanian using inline action', function () {
    TranslatorAgent::fake(['Išverstas turinys į lietuvių kalbą.']);

    $post = Post::factory()->create([
        'body' => 'Original English content.',
        'body_lt' => null,
    ]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction(
            TestAction::make('translateToLithuanian')->schemaComponent('body_lt'),
        )
        ->assertNotified('Translated to Lithuanian');

    expect($post->fresh()->body)->toBe('Original English content.');
});

it('shows warning when English body is empty', function () {
    $post = Post::factory()->create([
        'body' => null,
        'body_lt' => null,
    ]);

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction(
            TestAction::make('translateToLithuanian')->schemaComponent('body_lt'),
        )
        ->assertNotified('No English content to translate');
});
