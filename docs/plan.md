# AI-Powered CMS Demo — Implementation Plan

## Context

Build a demo CMS on Laravel 12 + Filament v5 that showcases the Laravel AI SDK (`laravel/ai`) for a YouTube video and open-source GitHub repo. The project demonstrates practical AI features with production-quality UX: websockets for real-time feedback, queued jobs for long operations, token usage tracking, and easy model/provider switching.

### Key Decisions
- **AI Providers**: All major providers (OpenAI, Anthropic, Gemini, and more) — maximum demo impact, great for model comparison
- **Editor**: Markdown editor for post body (AI models produce Markdown naturally)
- **Audio TTS**: Skip — text-only summarization, keep demo focused on core features
- **Pacing**: One phase at a time with user review between phases

---

## Data Models

### Post
`user_id`, `category_id` (nullable FK), `title`, `slug` (unique), `excerpt` (text), `body` (longText), `featured_image_path` (nullable), `status` (draft/published/scheduled), `is_ai_generated` (bool), `seo_title`, `seo_description`, `published_at`, `prompt_tokens_used` (int), `completion_tokens_used` (int), timestamps.

### Category
`name`, `slug` (unique), `description` (nullable), timestamps.

### Tag + post_tag pivot
`name`, `slug` (unique), timestamps. Pivot: `post_id`, `tag_id`.

### Media
`user_id`, `file_path`, `disk`, `mime_type`, `alt_text`, `caption`, `ai_description`, `is_ai_generated` (bool), `ai_prompt`, timestamps.

### AiUsageLog
`user_id`, `feature` (string, e.g. 'seo_optimizer'), `provider`, `model`, `prompt_tokens`, `completion_tokens`, `estimated_cost_cents`, `metadata` (json), timestamps.

### AiSetting (key-value)
`key` (unique), `value` (text), timestamps.

---

## AI Features (10 features, each showcasing different SDK capabilities)

### 1. AI Post Writer — streaming + broadcasting + queue + conversation memory
User provides topic/tone/length. `PostWriterAgent` runs via `broadcastOnQueue()`, streaming tokens to the editor in real time via Reverb. Supports follow-up refinements via conversation memory.

### 2. AI Featured Image Generator — image generation + queue
Generates a featured image from post title/excerpt. `Image::of($prompt)->landscape()->queue()` with callback to store the image and notify the user via broadcast notification.

### 3. SEO Optimizer — structured output + cheapest model
`SeoOptimizerAgent` with `HasStructuredOutput` returns `{ seo_title, seo_description, keywords[], readability_score, suggestions[] }`. Uses `#[UseCheapestModel]` to minimize cost. Synchronous — instant results.

### 4. Auto-Categorize & Tag — structured output + tools
`CategorizerAgent` with `HasTools` fetches existing categories/tags from DB, then returns `{ category_id, suggested_tags[], new_tags[] }`. Auto-populates form fields.

### 5. Content Translator — synchronous streaming
Translates post body into a selected language with live streaming text via Livewire. Option to create translated copy as new draft.

### 6. AI Chat Assistant — conversational + RAG + tools + streaming
Full chat page inside Filament. `ChatAssistant` agent with conversation memory, `SearchPosts` tool for RAG over CMS content. Streamed responses via `broadcastOnQueue()`.

### 7. Image Alt Text & Caption Generator — vision + structured output + queue
On image upload, queued job sends image to vision model, returns `{ alt_text, caption, description }`. Bulk action for processing multiple images.

### 8. Content Summarizer — text generation + queue
Generates a concise 2-3 sentence summary of a post. Queued with broadcast notification on completion. Summary stored in `excerpt` field. Text-only (no audio TTS).

### 9. Smart Content Search — reranking
Custom Filament page with natural language search. MySQL FULLTEXT retrieves candidates, then `->rerank()` reorders by semantic relevance. Displays relevance scores.

### 10. Content Tone Rewriter — model comparison demo
Rewrites content in different tones. Key feature: side-by-side comparison of multiple AI models on the same prompt, showing token usage, cost, and response time for each.

---

## Infrastructure

### Broadcasting (Reverb)
- Install via `php artisan install:broadcasting --reverb`
- Private channels: `ai.post.{postId}`, `ai.chat.{conversationId}`, per-user notifications
- Frontend: Laravel Echo + Vite env vars

### Queues
- Dedicated `ai` queue for AI jobs alongside `default`
- Queue driver: `database` (already configured)
- Update dev script to listen on both queues

### AI Configuration
- `AiSetting` model with cached reads via `AiConfig` helper class
- Filament Settings page: default provider/model per feature type, API key status
- Every agent reads defaults from `AiConfig`, accepts per-invocation overrides

### Token Usage Tracking
- Event listener on SDK events (`AgentPrompted`, `ImageGenerated`) creates `AiUsageLog` records
- Cost estimation via `config/ai-costs.php` lookup table (per-model pricing)

---

## Filament Resources & Pages

### Resources
- **PostResource** — full CRUD, header actions for AI features (Generate, SEO, Categorize, Translate, Rewrite, Summarize, Image), bulk SEO action
- **CategoryResource** — simple CRUD with post count
- **TagResource** — simple CRUD with post count
- **MediaResource** — CRUD with thumbnail preview, alt text generation action (single + bulk)

### Custom Pages
- **AiChat** (`/admin/ai-chat`) — chat interface with conversation history sidebar
- **SmartSearch** (`/admin/smart-search`) — semantic search with relevance scores
- **AiSettings** (`/admin/ai-settings`) — provider/model config, API key status, test buttons

### Dashboard Widgets
- **AiUsageStatsWidget** — stat cards: tokens today, cost today, AI-generated posts count
- **AiUsageChartWidget** — 30-day token usage line chart by feature
- **RecentAiActivityWidget** — last 10 AI operations table
- **ContentStatsWidget** — total posts, published, drafts, AI-generated %

---

## Implementation Phases

### Phase 1: Foundation ✅ COMPLETED
- Migrations for all tables (Post, Category, Tag, post_tag, Media, AiUsageLog, AiSetting)
- Models with relationships, casts, factories, seeders
- Filament CRUD resources (Post, Category, Tag, Media)
- ContentStatsWidget on dashboard
- PostStatus enum with Filament HasLabel/HasColor/HasIcon

### Phase 2: AI Infrastructure
- Install Reverb broadcasting
- `AiConfig` helper + `AiSettings` Filament page
- Token tracking event listener + `config/ai-costs.php`
- AI dashboard widgets (usage stats, chart, recent activity)
- Register new pages/widgets in AdminPanelProvider

### Phase 3: Synchronous AI Features (quick wins)
- Feature 3: SEO Optimizer (structured output)
- Feature 4: Auto-Categorize & Tag (structured output + tools)
- Feature 10: Tone Rewriter with model comparison
- Feature 7: Image Alt Text Generator
- Wire up as header actions on PostResource Edit page

### Phase 4: Streaming & Broadcasting Features
- Feature 1: AI Post Writer (broadcastOnQueue + Echo)
- Feature 5: Content Translator (synchronous streaming)
- Feature 6: AI Chat Assistant (full page)
- Alpine.js/Echo integration for real-time UX

### Phase 5: Queued Media & Content Features
- Feature 2: AI Featured Image Generator
- Feature 8: Content Summarizer
- Feature 9: Smart Content Search page

### Phase 6: Polish & Testing
- Error handling, loading states, empty states
- Demo data seeder with realistic content
- Pest tests: agent fakes, Filament livewire tests, token tracking tests
- Run Pint for formatting

---

## Verification
- Run `php artisan test --compact` after each phase
- Use `mcp tinker` to verify models, relationships, token logging
- Use `mcp browser-logs` to check for frontend Echo/websocket errors
- Use `mcp get-absolute-url` to share working URLs
- Manual verification: create a post, trigger each AI feature, verify real-time streaming works
