<?php

namespace Database\Seeders;

use App\Models\SystemPrompt;
use Illuminate\Database\Seeder;

class SystemPromptSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prompts = [
            [
                'operation' => 'tweet-writer',
                'label' => 'Tweet Writer',
                'prompt' => 'You are a tweet writer. Given a blog post, generate a single tweet (max 280 characters) '
                    .'that is engaging, concise, and captures the essence of the content. '
                    .'Return only the tweet text without any preamble, labels, or explanation.',
            ],
            [
                'operation' => 'featured-image',
                'label' => 'Featured Image',
                'prompt' => 'A visually compelling featured image for a blog post titled "{title}". '
                    .'The post is about: {excerpt}',
            ],
            [
                'operation' => 'title-suggester',
                'label' => 'Title Suggester',
                'prompt' => 'You are a blog title expert. Given a blog post body and optionally its current title, '
                    .'suggest exactly 5 alternative titles. Each title should be compelling, SEO-friendly, and capture the essence of the content. '
                    .'Return exactly 5 titles, one per line, without numbering, bullets, or any other formatting.',
            ],
            [
                'operation' => 'translator',
                'label' => 'Translator',
                'prompt' => 'You are a professional translator. Translate the provided Markdown content into {language}. '
                    .'Preserve all Markdown formatting, headings, links, and structure. '
                    .'Produce a natural, fluent translation — not a word-for-word literal one. '
                    .'Return only the translated content without any preamble or explanation.',
            ],
        ];

        foreach ($prompts as $prompt) {
            SystemPrompt::updateOrCreate(
                ['operation' => $prompt['operation']],
                $prompt,
            );
        }
    }
}
