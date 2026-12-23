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
                [
                    'role' => 'user',
                    'content' => 'Bonjour',
                ],
                [
                    'role' => 'assistant',
                    'content' => 'Bonjour, comment puis-je vous aider ?',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('answer', 'Réponse test');

        Http::assertSent(function ($request) {
            return $request->url() === config('ai.url') . '/chat'
                && $request->hasHeader('X-AI-TOKEN', config('ai.token'))
                && $request['history'][0]['role'] === 'user';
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
