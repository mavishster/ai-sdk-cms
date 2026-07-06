<?php

namespace App\Listeners;

use App\Models\AiUsageLog;
use Illuminate\Contracts\Events\Dispatcher;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\GeneratingImage;
use Laravel\Ai\Events\ImageGenerated;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\StreamingAgent;

class LogAiUsage
{
    /** @var array<string, int> */
    private static array $startTimes = [];

    /**
     * @return array<string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            PromptingAgent::class => 'handlePromptingAgent',
            StreamingAgent::class => 'handleStreamingAgent',
            GeneratingImage::class => 'handleGeneratingImage',
            AgentPrompted::class => 'handleAgentPrompted',
            AgentStreamed::class => 'handleAgentStreamed',
            ImageGenerated::class => 'handleImageGenerated',
        ];
    }

    public function handlePromptingAgent(PromptingAgent $event): void
    {
        self::$startTimes[$event->invocationId] = hrtime(true);
    }

    public function handleStreamingAgent(StreamingAgent $event): void
    {
        self::$startTimes[$event->invocationId] = hrtime(true);
    }

    public function handleGeneratingImage(GeneratingImage $event): void
    {
        self::$startTimes[$event->invocationId] = hrtime(true);
    }

    public function handleAgentPrompted(AgentPrompted $event): void
    {
        $this->logAgentUsage($event, 'agent_prompt');
    }

    public function handleAgentStreamed(AgentStreamed $event): void
    {
        $this->logAgentUsage($event, 'agent_stream');
    }

    public function handleImageGenerated(ImageGenerated $event): void
    {
        $provider = $event->provider->name();
        $model = $event->model;
        $usage = $event->response->usage;

        AiUsageLog::query()->create([
            'user_id' => auth()->id(),
            'feature' => 'image_generation',
            'provider' => $provider,
            'model' => $model,
            'prompt_tokens' => $usage->promptTokens,
            'completion_tokens' => $usage->completionTokens,
            'estimated_cost' => $this->estimateCost($provider, $model, $usage->promptTokens, $usage->completionTokens),
            'duration_ms' => $this->calculateDuration($event->invocationId),
            'metadata' => [
                'invocation_id' => $event->invocationId,
            ],
        ]);
    }

    private function logAgentUsage(AgentPrompted $event, string $feature): void
    {
        $provider = $event->response->meta->provider ?? (string) $event->prompt->provider->value;
        $model = $event->response->meta->model ?? $event->prompt->model;
        $usage = $event->response->usage;

        $agentClass = get_class($event->prompt->agent);
        $featureName = $this->resolveFeatureName($agentClass, $feature);

        AiUsageLog::query()->create([
            'user_id' => auth()->id(),
            'feature' => $featureName,
            'provider' => $provider,
            'model' => $model,
            'prompt_tokens' => $usage->promptTokens,
            'completion_tokens' => $usage->completionTokens,
            'estimated_cost' => $this->estimateCost($provider, $model, $usage->promptTokens, $usage->completionTokens),
            'duration_ms' => $this->calculateDuration($event->invocationId),
            'metadata' => [
                'invocation_id' => $event->invocationId,
                'agent' => $agentClass,
            ],
        ]);
    }

    private function resolveFeatureName(string $agentClass, string $fallback): string
    {
        $shortName = class_basename($agentClass);

        return str($shortName)
            ->kebab()
            ->replace('-agent', '')
            ->toString() ?: $fallback;
    }

    private function calculateDuration(string $invocationId): ?int
    {
        $startTime = self::$startTimes[$invocationId] ?? null;

        unset(self::$startTimes[$invocationId]);

        if ($startTime === null) {
            return null;
        }

        return (int) ((hrtime(true) - $startTime) / 1_000_000);
    }

    private function estimateCost(string $provider, string $model, int $promptTokens, int $completionTokens): float
    {
        $providerCosts = config("ai-costs.{$provider}", []);

        $costs = $providerCosts[$model] ?? $providerCosts[$this->stripDateSuffix($model)] ?? null;

        if (! $costs) {
            return 0;
        }

        $promptCost = ($promptTokens / 1_000_000) * $costs['prompt'];
        $completionCost = ($completionTokens / 1_000_000) * $costs['completion'];

        return round($promptCost + $completionCost, 6);
    }

    /**
     * Strip date suffixes like "-2025-12-11" from model names
     * so "gpt-5.2-2025-12-11" becomes "gpt-5.2".
     */
    private function stripDateSuffix(string $model): string
    {
        return preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', $model);
    }
}
