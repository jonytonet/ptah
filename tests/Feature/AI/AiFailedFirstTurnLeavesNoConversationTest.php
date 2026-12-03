<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\AI;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\TextResponseFake;
use Ptah\Exceptions\AiProviderException;
use Ptah\Models\AiConversation;
use Ptah\Models\AiModelConfig;
use Ptah\Services\AI\AiChatService;
use Ptah\Services\AI\AiProviderConfigService;
use Ptah\Services\AI\AiToolRegistry;
use Ptah\Tests\TestCase;

/**
 * 1.67.5: prepareTurn() created the conversation (and its title) before the
 * provider was called; a failure on the first turn left an empty conversation
 * in the history. A new conversation is saved with its first turn now.
 */
class AiFailedFirstTurnLeavesNoConversationTest extends TestCase
{
    private function service(): AiChatService
    {
        return new AiChatService(new AiProviderConfigService, new AiToolRegistry);
    }

    private function provider(): void
    {
        AiModelConfig::create(['name' => 'D', 'provider' => 'openai', 'model' => 'm', 'api_key' => 'k',
            'max_tokens' => 256, 'temperature' => 0.5, 'is_active' => true, 'is_default' => true]);
    }

    /** A real provider (no Prism fake) answering 401. */
    private function providerDown(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'bad key']], 401)]);
    }

    #[Test]
    public function a_failed_first_turn_creates_no_conversation_on_send(): void
    {
        $this->provider();
        $this->providerDown();

        try {
            $this->service()->send('oi', 'sess-f1', 1);
            $this->fail('The provider failure should have surfaced.');
        } catch (AiProviderException) {
        }

        $this->assertSame(0, AiConversation::count());
    }

    #[Test]
    public function a_failed_first_turn_creates_no_conversation_on_stream(): void
    {
        $this->provider();
        $this->providerDown();

        try {
            $this->service()->stream('oi', 'sess-f2', 1, null, fn () => null);
            $this->fail('The provider failure should have surfaced.');
        } catch (AiProviderException) {
        }

        $this->assertSame(0, AiConversation::count());
    }

    #[Test]
    public function a_successful_first_turn_saves_the_conversation_with_title_and_messages(): void
    {
        $this->provider();
        Prism::fake([TextResponseFake::make()->withText('ola')]);

        $result = $this->service()->send('primeira pergunta', 'sess-f3', 1);

        $conversation = AiConversation::findOrFail($result['conversationId']);
        $this->assertSame(1, AiConversation::count());
        $this->assertSame('primeira pergunta', $conversation->title);
        $this->assertSame(1, $conversation->user_id);
        $this->assertCount(2, $conversation->messages);
    }

    #[Test]
    public function a_failed_turn_on_an_existing_conversation_keeps_it_untouched(): void
    {
        $this->provider();
        $id = AiConversation::create(['user_id' => 1, 'session_id' => 'sess-f4', 'title' => 'um',
            'messages' => [['role' => 'user', 'content' => 'um'], ['role' => 'assistant', 'content' => 'ola']],
            'tokens_used' => 0])->id;

        $this->providerDown();
        try {
            $this->service()->send('dois', 'sess-f4', 1, $id);
        } catch (AiProviderException) {
        }

        $this->assertCount(2, AiConversation::findOrFail($id)->messages);
    }
}
