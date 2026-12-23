<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Arr;

class AiAssistantController extends Controller
{
    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'language' => ['required', 'string', 'in:fr,wo,pulaar,serere,diola,mandingue'],
            'conversation_id' => ['nullable', 'string', 'max:100'],
            'consent' => ['accepted'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $aiPayload = Arr::only($validated, [
            'message',
            'language',
            'consent',
            'history',
        ]);
        if (isset($aiPayload['history'])) {
            $aiPayload['history'] = array_slice($aiPayload['history'], -8);
        }

        try {
            $response = Http::acceptJson()
                ->timeout(max(1, min(60, (int) config('ai.timeout', 30))))
                ->withHeaders([
                    'X-AI-TOKEN' => config('ai.token'),
                ])
                ->post(config('ai.url') . '/chat', $aiPayload);
        } catch (ConnectionException $exception) {
            return response()->json([
                'error' => 'Le service IA est temporairement indisponible.',
            ], 503);
        }

        if (!$response->successful()) {
            return response()->json([
                'error' => 'La réponse du service IA a échoué.',
            ], 502);
        }

        return response()->json($response->json());
    }
}
