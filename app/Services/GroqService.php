<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

class GroqService
{
    private function key(): ?string
    {
        return config('services.groq.key');
    }

    private function baseUrl(): string
    {
        return config('services.groq.base_url', 'https://api.groq.com/openai/v1');
    }

    /**
     * Ask Groq to suggest a division/category classification + a polished
     * description for a raw citizen complaint description.
     */
    public function suggest(string $description, Collection $divisions): array
    {
        $fallback = [
            'division_id' => null,
            'category_id' => null,
            'polished_description' => null,
            'confidence' => null,
        ];

        if (! $this->key()) {
            Log::warning('GroqService::suggest failed', ['reason' => 'missing GROQ_API_KEY']);

            return $fallback;
        }

        try {
            $catalog = $divisions->map(function ($division) {
                $categories = $division->categories->map(fn ($c) => "    - category_id={$c->id}: {$c->name}")->implode("\n");

                return "  division_id={$division->id}: {$division->name}\n{$categories}";
            })->implode("\n");

            $systemPrompt = 'You are a triage assistant for a municipal citizen-complaint system. '
                ."Given a citizen's complaint description, pick the single best matching division and category "
                .'from the list below, and rewrite the description into a clear, polished, professional summary '
                ."(keep it factual, do not invent details).\n\nAvailable divisions and categories:\n{$catalog}\n\n"
                .'Respond with STRICT JSON only, no markdown, no explanation, matching exactly this shape: '
                .'{"division_id": int, "category_id": int, "polished_description": string, "confidence": number between 0 and 100}';

            $response = Http::withToken($this->key())
                ->timeout(15)
                ->post("{$this->baseUrl()}/chat/completions", [
                    'model' => 'llama-3.3-70b-versatile',
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $description],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('GroqService::suggest failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return $fallback;
            }

            $content = data_get($response->json(), 'choices.0.message.content');
            $decoded = json_decode((string) $content, true);

            if (! is_array($decoded)) {
                Log::warning('GroqService::suggest failed', ['reason' => 'unparseable JSON', 'content' => $content]);

                return $fallback;
            }

            $divisionId = isset($decoded['division_id']) ? (int) $decoded['division_id'] : null;
            $categoryId = isset($decoded['category_id']) ? (int) $decoded['category_id'] : null;

            $division = $divisions->firstWhere('id', $divisionId);
            if (! $division) {
                $divisionId = null;
                $categoryId = null;
            } elseif (! $division->categories->firstWhere('id', $categoryId)) {
                $categoryId = null;
            }

            return [
                'division_id' => $divisionId,
                'category_id' => $categoryId,
                'polished_description' => isset($decoded['polished_description']) ? (string) $decoded['polished_description'] : null,
                'confidence' => isset($decoded['confidence']) ? (float) $decoded['confidence'] : null,
            ];
        } catch (\Throwable $e) {
            Log::warning('GroqService::suggest failed', ['error' => $e->getMessage()]);

            return $fallback;
        }
    }

    /**
     * Ask Groq's vision model to assess whether an uploaded complaint photo
     * looks like a genuine on-site photo vs. a screenshot / stock / AI-generated image.
     */
    public function detectFakePhoto(string $storagePath): array
    {
        $fallback = ['verdict' => 'pending', 'confidence' => null, 'reason' => null];

        if (! $this->key()) {
            Log::warning('GroqService::detectFakePhoto failed', ['reason' => 'missing GROQ_API_KEY']);

            return $fallback;
        }

        try {
            if (! Storage::disk('public')->exists($storagePath)) {
                Log::warning('GroqService::detectFakePhoto failed', ['reason' => 'file not found', 'path' => $storagePath]);

                return $fallback;
            }

            $manager = new ImageManager(new Driver);
            $image = $manager->decodePath(Storage::disk('public')->path($storagePath));
            $image->scaleDown(1024, 1024);
            $dataUri = (string) $image->encode(new JpegEncoder(quality: 75))->toDataUri();

            $instruction = 'Assess whether this image is a genuine, on-site photo taken by a citizen documenting a real '
                .'municipal complaint (e.g. a pothole, garbage pile, broken streetlight, etc.), or whether it looks like '
                .'a screenshot, a screenshot-of-a-screenshot, a stock photo, a watermarked image, or an obviously '
                .'AI-generated image. Respond with STRICT JSON only, no markdown, matching exactly this shape: '
                .'{"verdict": "authentic|suspicious|fake", "confidence": number between 0 and 100, "reason": string}';

            $response = Http::withToken($this->key())
                ->timeout(20)
                ->post("{$this->baseUrl()}/chat/completions", [
                    'model' => 'meta-llama/llama-4-scout-17b-16e-instruct',
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $instruction],
                                ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                            ],
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('GroqService::detectFakePhoto failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return $fallback;
            }

            $content = data_get($response->json(), 'choices.0.message.content');
            $decoded = json_decode((string) $content, true);

            if (! is_array($decoded)) {
                Log::warning('GroqService::detectFakePhoto failed', ['reason' => 'unparseable JSON', 'content' => $content]);

                return $fallback;
            }

            $verdict = $decoded['verdict'] ?? null;
            if (! in_array($verdict, ['authentic', 'suspicious', 'fake'], true)) {
                $verdict = 'pending';
            }

            return [
                'verdict' => $verdict,
                'confidence' => isset($decoded['confidence']) ? (float) $decoded['confidence'] : null,
                'reason' => isset($decoded['reason']) ? (string) $decoded['reason'] : null,
            ];
        } catch (\Throwable $e) {
            Log::warning('GroqService::detectFakePhoto failed', ['error' => $e->getMessage()]);

            return $fallback;
        }
    }
}
