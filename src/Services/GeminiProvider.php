<?php

namespace Platform\Helpdesk\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Platform\Core\Contracts\LLMProviderContract;

/**
 * Google-Gemini-Chat-Provider (generativelanguage.googleapis.com).
 *
 * Ergänzt die Core-LLM-Registry um Gemini (dort standardmäßig nur OpenAI/Anthropic für Chat).
 * Wird vom HelpdeskServiceProvider zur Laufzeit registriert, ohne Core-Vendor-Code zu ändern.
 * Key-Auflösung mehrquellig — kein Config-Datei-Zwang.
 */
class GeminiProvider implements LLMProviderContract
{
    private const ENDPOINT_BASE = 'https://generativelanguage.googleapis.com/v1beta/models';
    public const DEFAULT_MODEL = 'gemini-flash-latest';

    public function getName(): string
    {
        return 'gemini';
    }

    public function chat(array $messages, array $options = []): array
    {
        $apiKey = $this->resolveApiKey();
        if ($apiKey === '') {
            throw new \RuntimeException('GeminiProvider: GEMINI_API_KEY ist nicht gesetzt.');
        }

        $model = (string) ($options['model'] ?? $this->getDefaultModel());
        $model = ltrim($model, 'models/'); // erlaubt "models/gemini-…" oder "gemini-…"

        [$systemText, $contents] = $this->buildContents($messages);

        $genConfig = array_filter([
            'temperature' => $options['temperature'] ?? null,
            'maxOutputTokens' => $options['max_tokens'] ?? null,
        ], fn ($v) => $v !== null);

        // "Thinking"-Modelle (2.5 / *-latest) verbrauchen sonst das Output-Budget fürs Denken.
        // Für strukturierte Extraktion standardmäßig abschalten (budget 0); via Config anpassbar.
        $budget = config('helpdesk.ai.gemini_thinking_budget', 0);
        if ($budget !== null && preg_match('/2\.5|latest/i', $model)) {
            $genConfig['thinkingConfig'] = ['thinkingBudget' => (int) $budget];
        }

        $payload = ['contents' => $contents, 'generationConfig' => $genConfig];
        if ($systemText !== '') {
            $payload['system_instruction'] = ['parts' => [['text' => $systemText]]];
        }

        $url = self::ENDPOINT_BASE . "/{$model}:generateContent?key=" . urlencode($apiKey);

        $response = Http::timeout(60)->acceptJson()->post($url, $payload);

        if ($response->failed()) {
            $body = $response->body();
            Log::error('[GeminiProvider] Request failed', [
                'status' => $response->status(),
                'body' => mb_substr((string) $body, 0, 1000),
            ]);
            throw new \RuntimeException("Gemini request failed: HTTP {$response->status()}");
        }

        $data = $response->json();

        // Text aus candidates[0].content.parts[*].text zusammensetzen
        $content = '';
        foreach (($data['candidates'][0]['content']['parts'] ?? []) as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $content .= $part['text'];
            }
        }

        return [
            'content' => trim($content),
            'usage' => $data['usageMetadata'] ?? [],
            'model' => $data['modelVersion'] ?? $model,
            'tool_calls' => null,
            'finish_reason' => $data['candidates'][0]['finishReason'] ?? null,
        ];
    }

    public function streamChat(array $messages, callable $onDelta, array $options = []): void
    {
        // Kein echtes Streaming — Fallback: einmalig den vollständigen Text liefern.
        $result = $this->chat($messages, $options);
        $text = (string) ($result['content'] ?? '');
        if ($text !== '') {
            $onDelta($text);
        }
    }

    public function getAvailableModels(): array
    {
        return [
            'gemini-2.5-pro',
            'gemini-2.5-flash',
            'gemini-2.0-flash',
            'gemini-1.5-pro',
            'gemini-1.5-flash',
        ];
    }

    public function getDefaultModel(): string
    {
        return (string) (config('ai.gemini.inference_model') ?: self::DEFAULT_MODEL);
    }

    public function isAvailable(): bool
    {
        return $this->resolveApiKey() !== '';
    }

    /**
     * @return array{0:string,1:array} [systemText, contents]
     */
    private function buildContents(array $messages): array
    {
        $systemParts = [];
        $contents = [];

        foreach ($messages as $msg) {
            $role = $msg['role'] ?? 'user';
            $text = (string) ($msg['content'] ?? '');
            if ($text === '') {
                continue;
            }

            if ($role === 'system') {
                $systemParts[] = $text;
                continue;
            }

            $contents[] = [
                'role' => $role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }

        // Gemini braucht mindestens einen user-Turn
        if (empty($contents)) {
            $contents[] = ['role' => 'user', 'parts' => [['text' => implode("\n\n", $systemParts) ?: '...']]];
        }

        return [implode("\n\n", $systemParts), $contents];
    }

    private function resolveApiKey(): string
    {
        $candidates = [
            config('ai.gemini.api_key'),
            config('services.gemini.api_key'),
            config('services.google.gemini_api_key'),
            env('GEMINI_API_KEY'),
            env('GOOGLE_API_KEY'),
        ];

        foreach ($candidates as $key) {
            if (is_string($key) && $key !== '') {
                return $key;
            }
        }

        return '';
    }
}
