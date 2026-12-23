<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    public function test_it_proxies_a_chat_request(): void
    {
        $this->actingAs(new User(), 'api');

        Http::fake([
            config('ai.url') . '/chat' => Http::response([
                'answer' => 'Réponse test',
                'urgency' => 'normal',
                'sources' => [],
                'disclaimer' => 'Information sanitaire.',
            ], 200),
        ]);

        $response = $this->postJson('/api/ai/chat', [
            'message' => 'Comment prévenir le paludisme ?',
            'language' => 'fr',
            'conversation_id' => 'conversation-test',
            'consent' => true,
            'history' => [
                ...array_map(fn (int $index) => [
                    'role' => $index % 2 === 0 ? 'user' : 'assistant',
                    'content' => 'Échange synthétique '.$index,
                ], range(0, 8)),
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('answer', 'Réponse test');

        Http::assertSent(function ($request) {
            return $request->url() === config('ai.url') . '/chat'
                && $request->hasHeader('X-AI-TOKEN', config('ai.token'))
                && !isset($request['conversation_id'])
                && count($request['history']) === 8
                && $request['history'][0]['content'] === 'Échange synthétique 1';
        });
    }

    public function test_it_requires_explicit_consent(): void
    {
        $this->actingAs(new User(), 'api');

        $response = $this->postJson('/api/ai/chat', [
            'message' => 'Bonjour',
            'language' => 'fr',
            'consent' => false,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('consent');
    }

    public function test_sensitive_resources_reject_anonymous_requests(): void
    {
        $this->getJson('/api/patientes')->assertUnauthorized();
        $this->postJson('/api/ai/chat', [
            'message' => 'Bonjour',
            'language' => 'fr',
            'consent' => true,
        ])->assertUnauthorized();
    }
}
