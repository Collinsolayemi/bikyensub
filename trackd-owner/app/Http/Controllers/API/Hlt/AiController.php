<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Services\Hlt\OpenAIService;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(private readonly OpenAIService $openAI)
    {
    }

    public function translate(Request $request)
    {
        $validated = $request->validate([
            'text' => 'required|string|max:5000',
            'target_lang' => 'required|string|max:15',
            'source_lang' => 'nullable|string|max:15',
        ]);

        try {
            $result = $this->openAI->translate(
                $validated['text'],
                $validated['target_lang'],
                $validated['source_lang'] ?? null
            );

            return response()->json(['data' => $result]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    public function transcribe(Request $request)
    {
        $validated = $request->validate([
            'audio' => 'required|file|max:25600',
            'language' => 'nullable|string|max:15',
            'target_lang' => 'nullable|string|max:15',
        ]);

        try {
            $transcription = $this->openAI->transcribe(
                $request->file('audio'),
                $validated['language'] ?? null
            );

            $translatedText = null;
            if (!empty($validated['target_lang']) && !empty($transcription['text'])) {
                $tr = $this->openAI->translate(
                    $transcription['text'],
                    $validated['target_lang'],
                    $transcription['language'] ?? null
                );
                $translatedText = $tr['translated_text'];
            }

            return response()->json([
                'data' => [
                    'text' => $transcription['text'],
                    'language' => $transcription['language'],
                    'duration' => $transcription['duration'],
                    'translated_text' => $translatedText,
                    'target_lang' => $validated['target_lang'] ?? null,
                    'provider' => 'openai',
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    public function speech(Request $request)
    {
        $validated = $request->validate([
            'text' => 'required|string|max:4096',
            'target_lang' => 'nullable|string|max:15',
            'source_lang' => 'nullable|string|max:15',
            'voice' => 'sometimes|in:alloy,ash,ballad,coral,echo,fable,onyx,nova,sage,shimmer',
            'format' => 'sometimes|in:mp3,opus,aac,flac,wav,pcm',
            'response_type' => 'sometimes|in:binary,base64',
        ]);

        try {
            $spokenText = $validated['text'];
            if (!empty($validated['target_lang'])) {
                $tr = $this->openAI->translate(
                    $spokenText,
                    $validated['target_lang'],
                    $validated['source_lang'] ?? null
                );
                $spokenText = $tr['translated_text'];
            }

            $format = $validated['format'] ?? 'mp3';
            $audioBinary = $this->openAI->textToSpeech(
                $spokenText,
                $validated['voice'] ?? 'alloy',
                $format
            );

            if (($validated['response_type'] ?? 'binary') === 'base64') {
                return response()->json([
                    'data' => [
                        'text' => $spokenText,
                        'format' => $format,
                        'audio_base64' => base64_encode($audioBinary),
                        'provider' => 'openai',
                    ],
                ]);
            }

            $mime = match ($format) {
                'wav' => 'audio/wav',
                'opus' => 'audio/opus',
                'aac' => 'audio/aac',
                'flac' => 'audio/flac',
                default => 'audio/mpeg',
            };

            return response($audioBinary, 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => "inline; filename=\"speech.{$format}\"",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    public function realtimeSession(Request $request)
    {
        $validated = $request->validate([
            'source_lang' => 'sometimes|string|max:15',
            'target_lang' => 'sometimes|string|max:15',
            'voice' => 'sometimes|in:alloy,ash,ballad,coral,echo,fable,onyx,nova,sage,shimmer',
        ]);

        try {
            $session = $this->openAI->createRealtimeSession(
                $validated['source_lang'] ?? 'en',
                $validated['target_lang'] ?? 'hi',
                $validated['voice'] ?? 'alloy'
            );

            return response()->json(['data' => $session]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }
}
