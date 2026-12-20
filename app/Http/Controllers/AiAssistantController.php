<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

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

        try {
            $response = Http::acceptJson()
                ->timeout(config('ai.timeout'))
                ->withHeaders([
                    'X-AI-TOKEN' => config('ai.token'),
                ])
                ->post(config('ai.url') . '/chat', $validated);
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
