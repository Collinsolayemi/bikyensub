<?php

namespace App\Services\Hlt;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAIService
{
    private const BASE_URL = 'https://api.openai.com/v1';

    public function getApiKey(): string
    {
        $key = (string) (env('OPENAI_API_KEY') ?: setting('hlt_openai_api_key', ''));
        if (empty($key)) {
            throw new RuntimeException('OpenAI API key is not configured on the backend.');
        }

        return $key;
    }

    public function translate(string $text, string $targetLang, ?string $sourceLang = null): array
    {
        $apiKey = $this->getApiKey();
        $sourceHint = $sourceLang ? "from language '{$sourceLang}'" : 'auto-detecting the source language';

        $response = Http::withToken($apiKey)
            ->timeout(30)
            ->post(self::BASE_URL . '/chat/completions', [
                'model' => 'gpt-4o-mini',
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a precise real-time chat translator. Return JSON with keys "translated_text" and "detected_source_lang" (ISO 639-1 code). Preserve tone and formatting.',
                    ],
                    [
                        'role' => 'user',
                        'content' => "Translate the following message {$sourceHint} into language '{$targetLang}':\n\n{$text}",
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenAI translation failed: ' . $response->body());
        }

        $content = $response->json('choices.0.message.content', '{}');
        $parsed = json_decode($content, true) ?: [];

        return [
            'translated_text' => $parsed['translated_text'] ?? $text,
            'detected_source_lang' => $parsed['detected_source_lang'] ?? ($sourceLang ?? 'auto'),
            'provider' => 'openai',
        ];
    }

    public function transcribe(UploadedFile $audioFile, ?string $language = null): array
    {
        $apiKey = $this->getApiKey();

        $request = Http::withToken($apiKey)
            ->timeout(60)
            ->attach(
                'file',
                file_get_contents($audioFile->getRealPath()),
                $audioFile->getClientOriginalName() ?: 'audio.m4a'
            );

        $fields = [
            'model' => 'whisper-1',
            'response_format' => 'verbose_json',
        ];
        if (!empty($language)) {
            $fields['language'] = $language;
        }

        $response = $request->post(self::BASE_URL . '/audio/transcriptions', $fields);

        if ($response->failed()) {
            throw new RuntimeException('OpenAI transcription failed: ' . $response->body());
        }

        return [
            'text' => $response->json('text', ''),
            'language' => $response->json('language', $language ?? 'auto'),
            'duration' => $response->json('duration'),
            'provider' => 'openai',
        ];
    }

    public function textToSpeech(string $text, string $voice = 'alloy', string $format = 'mp3'): string
    {
        $apiKey = $this->getApiKey();

        $response = Http::withToken($apiKey)
            ->timeout(45)
            ->post(self::BASE_URL . '/audio/speech', [
                'model' => 'tts-1',
                'input' => $text,
                'voice' => $voice,
                'response_format' => $format,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenAI TTS failed: ' . $response->body());
        }

        return $response->body();
    }

    public function createRealtimeSession(string $sourceLang = 'en', string $targetLang = 'hi', string $voice = 'alloy'): array
    {
        $apiKey = $this->getApiKey();

        $instructions = "You are a live bidirectional voice translator for Hey Let's Talk calls. "
            . "Translate speech between '{$sourceLang}' and '{$targetLang}' naturally and concisely, outputting only the translated speech.";

        $response = Http::withToken($apiKey)
            ->timeout(30)
            ->post(self::BASE_URL . '/realtime/client_secrets', [
                'expires_after' => [
                    'anchor' => 'created_at',
                    'seconds' => 600,
                ],
                'session' => [
                    'type' => 'realtime',
                    'model' => 'gpt-realtime',
                    'instructions' => $instructions,
                    'audio' => [
                        'output' => [
                            'voice' => $voice,
                        ],
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenAI Realtime session creation failed: ' . $response->body());
        }

        return $response->json();
    }
}
