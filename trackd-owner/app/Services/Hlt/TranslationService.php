<?php

namespace App\Services\Hlt;

use Illuminate\Support\Facades\Log;

class TranslationService
{
    public function __construct(private readonly OpenAIService $openAI)
    {
    }

    /**
     * Translate text using OpenAI Chat Completions, with safe passthrough fallback.
     */
    public function translate(string $text, string $targetLang, ?string $sourceLang = null): array
    {
        try {
            return $this->openAI->translate($text, $targetLang, $sourceLang);
        } catch (\Throwable $e) {
            Log::warning('HLT OpenAI translation fallback triggered', ['error' => $e->getMessage()]);

            return [
                'translated_text' => $text,
                'detected_source_lang' => $sourceLang ?? 'en',
                'provider' => 'passthrough',
            ];
        }
    }
}
