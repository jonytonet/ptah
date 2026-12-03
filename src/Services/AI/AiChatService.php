<?php

declare(strict_types=1);

namespace Ptah\Services\AI;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;
use Prism\Prism\PrismManager;
use Prism\Prism\Streaming\Events\StepFinishEvent;
use Prism\Prism\Streaming\Events\TextDeltaEvent;
use Prism\Prism\Streaming\Events\ToolCallEvent;
use Prism\Prism\Streaming\Events\ToolResultEvent;
use Prism\Prism\Text\PendingRequest;
use Prism\Prism\ValueObjects\Media\Text;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;
use Prism\Prism\ValueObjects\ToolResult;
use Ptah\Contracts\AiConfirmableTool;
use Ptah\Contracts\AiToolContextAware;
use Ptah\Contracts\AiToolInterface;
use Ptah\Exceptions\AiProviderException;
use Ptah\Exceptions\AiRateLimitException;
use Ptah\Models\AiConversation;
use Ptah\Models\AiModelConfig;
use Ptah\Support\AI\AiToolContext;
use Ptah\Support\AI\ProviderFailure;

/**
 * Core AI chat service: builds the message thread, calls the Prism provider,
 * runs the agentic tool-calling loop, and persists the conversation.
 *
 * Conversations are persisted per authenticated user (user_id).
 * Guest users fall back to session_id.
 */
class AiChatService
{
    /** Default for `ptah.ai_agent.max_steps`. */
    private const MAX_TOOL_ITERATIONS = 5;

    public function __construct(
        private readonly AiProviderConfigService $configService,
        private readonly AiToolRegistry $toolRegistry,
    ) {}

    // ─────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────

    /**
     * Loads or creates the most-recent conversation for the given user/session.
     *
     * Authenticated users: latest conversation by user_id (survives session changes).
     * Guests: one conversation per session_id.
     */
    public function getOrCreateConversation(string $sessionId, ?int $userId = null): AiConversation
    {
        if ($userId) {
            $conversation = AiConversation::byUser($userId)->latest()->first();

            if ($conversation) {
                return $conversation;
            }

            return AiConversation::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'messages' => [],
                'tokens_used' => 0,
            ]);
        }

        return AiConversation::bySession($sessionId)->firstOrCreate(
            ['session_id' => $sessionId],
            ['messages' => [], 'tokens_used' => 0]
        );
    }

    /**
     * Finds the most recent conversation with messages for an authenticated user.
     * Returns null if the user has no conversation with messages yet.
     */
    public function findLatestConversation(int $userId): ?AiConversation
    {
        return AiConversation::byUser($userId)
            ->whereNotNull('title')
            ->latest()
            ->first();
    }

    /**
     * Lists conversations with messages for an authenticated user.
     * Returns lightweight data (no messages array) for the history panel.
     *
     * @return Collection<int, AiConversation>
     */
    public function getUserConversations(int $userId, int $limit = 20): Collection
    {
        return AiConversation::byUser($userId)
            ->whereNotNull('title')
            ->latest()
            ->limit($limit)
            ->get(['id', 'title', 'updated_at', 'tokens_used']);
    }

    /**
     * Loads a specific conversation that belongs to the given user.
     *
     * @throws ModelNotFoundException
     */
    public function loadConversation(int $conversationId, int $userId): AiConversation
    {
        return AiConversation::where('id', $conversationId)
            ->where('user_id', $userId)
            ->firstOrFail();
    }

    /**
     * Sends a user message to the AI provider and returns the assistant's response.
     *
     * @throws AiRateLimitException When the session exceeds the configured rate limit
     * @throws AiProviderException When no active provider is configured or the API call fails
     */
    /**
     * @param  array<int, array{path?: string, name?: string, mime?: string}>  $attachments
     */
    public function send(
        string $message,
        string $sessionId,
        ?int $userId = null,
        ?int $conversationId = null,
        ?int $configId = null,
        array $attachments = [],
    ): array {
        $ctx = $this->prepareTurn($message, $sessionId, $userId, $conversationId, $configId, $attachments);

        try {
            $response = $this->buildRequest($ctx)->asText();
            $text = (string) ($response->text ?? '');
            $results = [];
            foreach ($response->steps as $step) {
                array_push($results, ...$step->toolResults);
            }
            $inputTokens = $response->usage->promptTokens ?? 0;
            $outputTokens = $response->usage->completionTokens ?? 0;

            if (trim($text) === '' && $results !== []) {
                [$text, $in, $out] = $this->composeFromToolResults($ctx, $results);
                $inputTokens += $in;
                $outputTokens += $out;
            }
        } catch (\Throwable $e) {
            $this->logProviderFailure($ctx['config'], $e);

            throw $this->providerException($e);
        } finally {
            // Always restore the shared config (Octane / long-lived workers).
            $this->restoreConfig($ctx['restoreConfig']);
        }

        return $this->persistTurn(
            $ctx,
            $message,
            $this->orEmptyTurnNotice($ctx['config'], $text, $response->steps->count(), 'send', $results),
            $inputTokens,
            $outputTokens,
            $results,
        );
    }

    /**
     * Streaming variant of send(): yields the assistant's text incrementally via
     * the $onDelta callback, then persists the full conversation like send() does.
     *
     * @param  callable(string $delta, string $accumulated): void|null  $onDelta
     * @return array{text: string, conversationId: int}
     *
     * @throws AiRateLimitException|AiProviderException
     */
    /**
     * @param  array<int, array{path?: string, name?: string, mime?: string}>  $attachments
     */
    public function stream(
        string $message,
        string $sessionId,
        ?int $userId = null,
        ?int $conversationId = null,
        ?callable $onDelta = null,
        ?int $configId = null,
        array $attachments = [],
    ): array {
        $ctx = $this->prepareTurn($message, $sessionId, $userId, $conversationId, $configId, $attachments);

        $full = '';
        $inputTokens = 0;
        $outputTokens = 0;
        $toolCalls = 0;
        $toolResults = 0;
        $steps = 0;
        /** @var list<ToolResult> $results */
        $results = [];

        try {
            foreach ($this->buildRequest($ctx)->asStream() as $event) {
                if ($event instanceof ToolCallEvent) {
                    $toolCalls++;
                } elseif ($event instanceof ToolResultEvent) {
                    $toolResults++;
                    $results[] = $event->toolResult;
                } elseif ($event instanceof StepFinishEvent) {
                    $steps++;
                }

                $delta = $this->extractDelta($event);
                if ($delta !== '') {
                    $full .= $delta;
                    if ($onDelta) {
                        $onDelta($delta, $full);
                    }
                }

                // Usage is delivered on terminal events (StepFinish/StreamEnd).
                $usage = is_object($event) && isset($event->usage) ? $event->usage : null;
                if ($usage) {
                    $inputTokens = $usage->promptTokens ?? $inputTokens;
                    $outputTokens = $usage->completionTokens ?? $outputTokens;
                }
            }

            // O stream terminou sem texto e sem ter executado tool nenhuma
            // (xAI/Grok com historico: o pedido de tool se perdia no stream e
            // a resposta acabava vazia, sem excecao). O mesmo turno sem stream
            // funciona — refeito uma vez, com send(). Nunca depois de uma tool
            // ter rodado: refazer repetiria o efeito dela (o cadastro em dobro).
            if (trim($full) === '' && $toolResults === 0) {
                Log::warning('[Ptah AI] Stream ended without text; retrying the turn without streaming', [
                    'provider' => $ctx['config']->provider,
                    'model' => $ctx['config']->model,
                    'steps' => $steps,
                    'tool_calls' => $toolCalls,
                ]);

                $response = $this->buildRequest($ctx)->asText();
                $full = $response->text;
                $steps = $response->steps->count();
                $inputTokens += $response->usage->promptTokens;
                $outputTokens += $response->usage->completionTokens;

                if ($full !== '' && $onDelta) {
                    $onDelta($full, $full);
                }
            }

            // Uma tool rodou (talvez gravou) e o modelo nao escreveu nada:
            // uma chamada SEM tools so para redigir a resposta a partir dos
            // resultados — nao repete efeito nenhum (1.44.3).
            if (trim($full) === '' && $results !== []) {
                [$full, $in, $out] = $this->composeFromToolResults($ctx, $results);
                $inputTokens += $in;
                $outputTokens += $out;

                if ($full !== '' && $onDelta) {
                    $onDelta($full, $full);
                }
            }
        } catch (\Throwable $e) {
            $this->logProviderFailure($ctx['config'], $e);

            throw $this->providerException($e);
        } finally {
            $this->restoreConfig($ctx['restoreConfig']);
        }

        $final = $this->orEmptyTurnNotice($ctx['config'], $full, $steps, 'stream', $results);
        if ($final !== $full && $onDelta) {
            $onDelta($final, $final);
        }

        return $this->persistTurn($ctx, $message, $final, $inputTokens, $outputTokens, $results);
    }

    /**
     * The model ran tools and then wrote nothing. One more request, WITHOUT
     * tools, handing it what the tools returned and asking only for the
     * answer: it cannot call (and so repeat) anything. A failure here falls
     * back to the notice — never to an exception after a write succeeded.
     *
     * @param  list<ToolResult>  $results
     * @return array{0: string, 1: int, 2: int} [text, input tokens, output tokens]
     */
    private function composeFromToolResults(array $ctx, array $results): array
    {
        /** @var AiModelConfig $config */
        $config = $ctx['config'];
        $summary = array_map(function (ToolResult $r): array {
            $text = $this->clip($this->resultText($r->result), $this->toolResultBytes() ?: 8000);
            // O JSON da tool vai como estrutura, nao como string escapada.
            $decoded = json_decode($text, true);

            return ['tool' => $r->toolName, 'arguments' => $r->args, 'result' => is_array($decoded) ? $decoded : $text];
        }, $results);

        try {
            $response = Prism::text()
                ->using($this->resolveProvider($config->provider), $config->model)
                ->withSystemPrompt($ctx['systemPrompt'])
                ->withMessages(array_merge($ctx['prismMessages'], [new UserMessage(
                    "The tools below already ran in this turn — do not call any tool again. Using only their results, write the answer to the user's last message, in the user's language.\n\n"
                    .json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                )]))
                ->withMaxTokens($config->max_tokens)
                ->usingTemperature((float) $config->temperature)
                ->asText();

            return [(string) $response->text, $response->usage->promptTokens, $response->usage->completionTokens];
        } catch (\Throwable $e) {
            $this->logProviderFailure($config, $e);

            return ['', 0, 0];
        }
    }

    /**
     * A turn that ended without any text: a notice for the user (stored like
     * any answer, so the reopened conversation shows it too) instead of an
     * empty bubble, and a warning naming provider, model and steps.
     */
    /**
     * @param  list<ToolResult>  $results
     */
    private function orEmptyTurnNotice(AiModelConfig $config, string $text, int $steps, string $mode, array $results = []): string
    {
        if (trim($text) !== '') {
            return $text;
        }

        $tools = array_values(array_unique(array_map(fn (ToolResult $r): string => $r->toolName, $results)));

        // error, nao warning: com LOG_LEVEL=error em producao o warning sumia,
        // e o usuario ficava sem saber se a acao tinha gravado (1.44.3).
        Log::error('[Ptah AI] Turn ended without text', [
            'provider' => $config->provider,
            'model' => $config->model,
            'steps' => $steps,
            'max_steps' => $this->maxSteps(),
            'mode' => $mode,
            'tools_run' => $tools,
        ]);

        // Uma tool rodou: dizer isso. "Nao consegui concluir" depois de uma
        // gravacao levava a pessoa a confirmar de novo.
        return $tools !== []
            ? trans('ptah::ui.ai_empty_turn_after_tools', ['tools' => implode(', ', $tools)])
            : trans('ptah::ui.ai_empty_turn');
    }

    /** `ptah.ai_agent.tool_result_history_bytes` — 0 keeps no tool result in the history. */
    private function toolResultBytes(): int
    {
        return max(0, (int) config('ptah.ai_agent.tool_result_history_bytes', 8000));
    }

    private function resultText(mixed $result): string
    {
        return is_string($result) ? $result : (string) json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function clip(string $text, int $bytes): string
    {
        return strlen($text) > $bytes ? mb_strcut($text, 0, $bytes).'…[truncated]' : $text;
    }

    /**
     * What this turn's tools returned, as stored with the assistant message —
     * so the next turn still has the preview the user is confirming.
     *
     * @param  list<ToolResult>  $results
     * @return list<array{id: string, name: string, arguments: array<mixed>, result: string}>
     */
    private function toolRecords(array $results): array
    {
        $bytes = $this->toolResultBytes();
        if ($bytes === 0) {
            return [];
        }

        $records = [];
        foreach ($results as $r) {
            if (! $this->toolRegistry->keepsResultInHistory($r->toolName)) {
                continue;
            }
            $records[] = [
                'id' => $r->toolCallId,
                // OpenAI (Responses API) liga a chamada ao resultado pelo call_id, que o Prism traz
                // separado do id do item; sem ele o próximo turno é recusado ("call_id ... null").
                'result_id' => $r->toolCallResultId,
                'name' => $r->toolName,
                'arguments' => $r->args,
                'result' => $this->clip($this->resultText($r->result), $bytes),
            ];
        }

        return $records;
    }

    /**
     * A one-shot completion with the configured model, for a tool or job that
     * needs the model's help (suggest NCMs for these products, summarise this
     * text). Applies and restores the provider config like a chat turn, so it
     * works inside a turn and outside one (job, command). No tools, no
     * history, no conversation.
     *
     * @throws AiProviderException
     */
    public function complete(string $system, string $prompt, ?int $configId = null): string
    {
        $config = $this->configService->resolveForTurn($configId);
        if (! $config) {
            throw new AiProviderException(trans('ptah::ui.ai_widget_no_provider'));
        }

        $restore = $this->applyConfig($config);

        try {
            return (string) Prism::text()
                ->using($this->resolveProvider($config->provider), $config->model)
                ->withSystemPrompt($system)
                ->withPrompt($prompt)
                ->withMaxTokens($config->max_tokens)
                ->usingTemperature((float) $config->temperature)
                ->asText()
                ->text;
        } catch (\Throwable $e) {
            $this->logProviderFailure($config, $e);

            throw $this->providerException($e);
        } finally {
            $this->restoreConfig($restore);
        }
    }

    /** `ptah.ai_agent.max_steps` — flows that chain several lookups need more than 5. */
    private function maxSteps(): int
    {
        return max(1, min(50, (int) config('ptah.ai_agent.max_steps', self::MAX_TOOL_ITERATIONS)));
    }

    /**
     * Extracts the text delta from a Prism stream item, tolerating both the real
     * event-based API (TextDeltaEvent->delta) and the testing fake (stdClass->text).
     * Non-text events (tool calls, thinking, etc.) yield an empty string.
     */
    private function extractDelta(mixed $event): string
    {
        if ($event instanceof TextDeltaEvent) {
            return $event->delta;
        }

        if (is_object($event) && isset($event->text)) {
            return (string) $event->text;
        }

        if (is_string($event)) {
            return $event;
        }

        return '';
    }

    /**
     * Runs all guards, resolves the conversation, applies provider credentials and
     * builds the Prism message list. Shared by send() and stream().
     *
     * @return array{config: AiModelConfig, conversation: AiConversation, history: array<int, array<string, mixed>>, prismMessages: array<int, mixed>, systemPrompt: string, tools: array<int, mixed>, restoreConfig: array<string, mixed>}
     *
     * @throws AiRateLimitException|AiProviderException
     */
    /**
     * @param  array<int, array{path?: string, name?: string, mime?: string}>  $attachments
     */
    private function prepareTurn(string $message, string $sessionId, ?int $userId, ?int $conversationId, ?int $configId = null, array $attachments = []): array
    {
        // Previas de uma requisicao anterior (worker de vida longa) nao vazam
        // para este turno.
        app(AiConfirmationService::class)->takeStaged();

        // Guests may only use the chat when explicitly allowed.
        if (! $userId && ! config('ptah.ai_agent.allow_guests', false)) {
            throw new AiProviderException(trans('ptah::ui.ai_widget_no_provider'));
        }

        // Key by user when authenticated so it can't be bypassed by dropping the
        // session cookie; fall back to session_id for guests.
        $rateKey = $userId ? "ptah:ai:user:{$userId}" : "ptah:ai:sess:{$sessionId}";
        $limit = (int) config('ptah.ai_agent.rate_limit', 30);

        if (RateLimiter::tooManyAttempts($rateKey, $limit)) {
            throw new AiRateLimitException(trans('ptah::ui.ai_widget_rate_limit'));
        }
        RateLimiter::hit($rateKey, 60);

        // Optional per-user daily token budget.
        $this->assertWithinDailyTokenBudget($userId);

        // An explicit choice from the widget's provider picker, falling back to
        // the default. The id is client-supplied, so the service validates that
        // it names an ACTIVE config — see AiProviderConfigService::resolveForTurn().
        $config = $this->configService->resolveForTurn($configId);
        if (! $config) {
            throw new AiProviderException(trans('ptah::ui.ai_widget_no_provider'));
        }

        // Resolve conversation
        if ($conversationId && $userId) {
            $conversation = $this->loadConversation($conversationId, $userId);
        } elseif ($userId) {
            // Authenticated without an explicit conversation ID → a new record, but
            // only in memory: persistTurn() saves it. A turn that fails must not
            // leave an empty conversation in the history.
            $conversation = new AiConversation([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'messages' => [],
                'tokens_used' => 0,
            ]);
        } else {
            $conversation = $this->getOrCreateConversation($sessionId);
        }

        // Set title from first message (saved with the turn, by persistTurn()).
        if (! $conversation->title) {
            $conversation->title = Str::limit($message, 60);
        }

        // O corte vale so para o CONTEXTO mandado ao modelo. O registro guarda
        // tudo — ver persistTurn().
        $maxHistory = (int) config('ptah.ai_agent.max_history', 20);
        $history = array_slice($conversation->messages ?? [], -$maxHistory);

        // Apply provider credentials (restored by the caller after the request)
        $restoreConfig = $this->applyConfig($config);

        // Extend execution time for local/slow AI providers — but only where
        // there is a limit to extend.
        //
        // Unguarded, this call was actively harmful in CLI: `php artisan`,
        // queue workers and PHPUnit all run with max_execution_time = 0
        // (unlimited), so set_time_limit(300) IMPOSED a 300s ceiling on the
        // whole process where none existed. That is what killed test runs
        // mid-suite with "Maximum execution time of 300 seconds exceeded"
        // pointing at unrelated files (a docblock parser, a query grammar) —
        // the timer started here and expired somewhere else entirely.
        //
        // It also must never LOWER an existing limit: a host that already
        // grants 600s to this endpoint should keep it.
        $currentLimit = (int) ini_get('max_execution_time');

        if (PHP_SAPI !== 'cli' && $currentLimit > 0 && $currentLimit < 300) {
            set_time_limit(300);
        }

        $prismMessages = $this->buildPrismMessages($history);

        // Anexos entram como partes ADICIONAIS da mensagem do usuario, nao como
        // uma mensagem separada: o modelo tem de ver o arquivo junto da pergunta
        // que fala dele.
        //
        // As `notes` sao o cuidado que separa resposta honesta de resposta
        // inventada. Se um arquivo nao pudo ser enviado nem extraido (PDF em
        // provedor que nao aceita documento e sem smalot/pdfparser instalado), o
        // turno leva um aviso EM TEXTO dizendo isso. Sem essa nota, o modelo
        // recebe uma pergunta sobre um arquivo que nunca chegou e responde com
        // toda a confianca sobre um conteudo que imaginou.
        $attachmentParts = [];
        $attachmentNames = [];

        if ($attachments !== []) {
            $built = app(AiAttachmentService::class)->toPrismParts($attachments, (string) $config->provider);
            $attachmentParts = $built['parts'];
            $attachmentNames = array_values(array_filter(array_map(
                fn (array $a): string => (string) ($a['name'] ?? ''),
                $attachments
            )));

            foreach ($built['notes'] as $note) {
                $attachmentParts[] = new Text($note);
            }
        }

        $prismMessages[] = new UserMessage($message, $attachmentParts);

        $systemPrompt = $config->system_prompt
            ?: config('ptah.ai_agent.system_prompt', 'You are a helpful assistant.');

        return [
            'config' => $config,
            'conversation' => $conversation,
            'history' => $history,
            'prismMessages' => $prismMessages,
            'systemPrompt' => $systemPrompt,
            'tools' => $this->toolRegistry->getPrismTools(),
            'restoreConfig' => $restoreConfig,
            'attachmentNames' => $attachmentNames,
        ];
    }

    /**
     * Builds the Prism text request from a prepared turn context.
     *
     * @param  array{config: AiModelConfig, prismMessages: array<int, mixed>, systemPrompt: string, tools: array<int, mixed>}  $ctx
     */
    private function buildRequest(array $ctx): PendingRequest
    {
        /** @var AiModelConfig $config */
        $config = $ctx['config'];

        $request = Prism::text()
            ->using($this->resolveProvider($config->provider), $config->model)
            ->withSystemPrompt($ctx['systemPrompt'])
            ->withMessages($ctx['prismMessages'])
            ->withMaxTokens($config->max_tokens)
            ->usingTemperature((float) $config->temperature)
            ->withMaxSteps($this->maxSteps());

        // O widget nao mostra o raciocinio do modelo. No stream do xAI, extrai-lo
        // custava a chamada de tool que viesse no mesmo pedaco (o handler
        // emitia o raciocinio e pulava o resto). A opcao so muda a leitura
        // do stream, nao o pedido.
        if ($this->prismProviderSlug($config->provider) === 'xai') {
            $request = $request->withProviderOptions(['thinking' => ['enabled' => false]]);
        }

        if (! empty($ctx['tools'])) {
            $request = $request->withTools($ctx['tools']);
        }

        return $request;
    }

    /**
     * Persists the user + assistant turn and returns the result payload.
     *
     * @param  array{config: AiModelConfig, conversation: AiConversation, history: array<int, mixed>}  $ctx
     * @return array{text: string, conversationId: int}
     */
    /**
     * @param  list<ToolResult>  $results
     */
    private function persistTurn(array $ctx, string $message, string $finalText, int $inputTokens, int $outputTokens, array $results = []): array
    {
        /** @var AiConversation $conversation */
        $conversation = $ctx['conversation'];
        /** @var AiModelConfig $config */
        $config = $ctx['config'];

        // Os NOMES dos anexos ficam no historico para a conversa reaberta
        // mostrar o que foi anexado. Os arquivos em si nao: eram temporarios e
        // ja nao existem. buildPrismMessages() le apenas `content`, entao esta
        // chave extra nao volta para o modelo em turnos seguintes.
        $userMessage = ['role' => 'user', 'content' => $message];

        if (($ctx['attachmentNames'] ?? []) !== []) {
            $userMessage['attachments'] = $ctx['attachmentNames'];
        }

        // A partir do historico COMPLETO, nao do recorte mandado ao modelo: com
        // o recorte, a partir da 11a troca cada resposta apagava do banco as
        // mensagens mais antigas, e a conversa reaberta perdia o comeco
        // (1.44.2, PetPlace). Lido de novo do banco: outro turno pode ter
        // gravado entre a preparacao e aqui.
        $stored = $conversation->exists ? ($conversation->fresh()->messages ?? []) : [];
        $assistant = ['role' => 'assistant', 'content' => $finalText];
        // O que as tools devolveram neste turno, para o proximo turno ainda
        // ter a previa que a pessoa esta confirmando (1.44.3). O widget nao
        // mostra; buildPrismMessages() reenvia ao modelo.
        if (($records = $this->toolRecords($results)) !== []) {
            $assistant['tools'] = $records;
        }

        // Previas de tools confirmaveis deste turno: viram cartoes com
        // Confirmar/Cancelar no widget (1.45.0).
        $confirmations = app(AiConfirmationService::class)->takeStaged();
        if ($confirmations !== []) {
            $assistant['confirmations'] = $confirmations;
        }

        $newMessages = array_merge(array_values($stored), [$userMessage, $assistant]);

        // Um teto proprio de armazenamento, bem maior que o do contexto, para
        // a coluna JSON nao crescer sem fim. 0 = sem limite.
        $maxStored = (int) config('ptah.ai_agent.max_stored_messages', 500);
        if ($maxStored > 0 && count($newMessages) > $maxStored) {
            $newMessages = array_slice($newMessages, -$maxStored);
        }

        $conversation->fill([
            'messages' => $newMessages,
            'provider_used' => $config->provider,
            'model_used' => $config->model,
            'tokens_used' => $conversation->tokens_used + $inputTokens + $outputTokens,
        ])->save();

        if ($confirmations !== []) {
            app(AiConfirmationService::class)->bindToConversation($confirmations, (int) $conversation->id);
        }

        return ['text' => $finalText, 'conversationId' => $conversation->id, 'confirmations' => $confirmations];
    }

    // ── Comandos e confirmacoes (1.45.0) ─────────────────────────────────────

    /**
     * The `/commands` this user may run — for the widget's autocomplete.
     *
     * @return list<array{name: string, description: string}>
     */
    public function availableCommands(): array
    {
        $out = [];
        foreach ((array) config('ptah.ai_agent.commands', []) as $name => $def) {
            if (is_string($name) && is_array($def) && $this->commandAllowed($def)) {
                $out[] = ['name' => $name, 'description' => (string) ($def['description'] ?? '')];
            }
        }

        return $out;
    }

    /** @param  array<string, mixed>  $def */
    private function commandAllowed(array $def): bool
    {
        $class = (string) ($def['tool'] ?? '');
        if (! class_exists($class) || ! is_subclass_of($class, AiToolInterface::class)) {
            return false;
        }

        $permission = $def['permission'] ?? null;
        if (is_array($permission) && $permission !== [] && config('ptah.modules.permissions') && function_exists('ptah_can')) {
            [$key, $action] = array_pad(array_values($permission), 2, 'read');
            if (! ptah_can((string) $key, (string) $action)) {
                return false;
            }
        }

        return AiToolRegistry::allows($class, AiToolContext::current());
    }

    /**
     * Runs a `/command`: its tool is called directly — the model does not choose
     * it, so a confirmation does not depend on it obeying a prompt — and the
     * model only words the answer from the result. A confirmable tool yields
     * its preview card.
     *
     * @return array{text: string, conversationId: int, confirmations: list<array<string, mixed>>}
     *
     * @throws AiRateLimitException|AiProviderException
     */
    public function runCommand(string $name, string $sessionId, ?int $userId = null, ?int $conversationId = null, ?int $configId = null): array
    {
        $def = config('ptah.ai_agent.commands.'.$name);
        if (! is_array($def) || ! $this->commandAllowed($def)) {
            throw new AiProviderException(trans('ptah::ui.ai_command_unknown', ['command' => '/'.$name]));
        }

        $ctx = $this->prepareTurn('/'.$name, $sessionId, $userId, $conversationId, $configId);
        $class = (string) $def['tool'];
        $arguments = (array) ($def['arguments'] ?? []);
        $context = AiToolContext::current();

        try {
            $tool = app($class);
            if ($tool instanceof AiToolContextAware) {
                $tool->withContext($context);
            }

            $output = $tool instanceof AiConfirmableTool
                ? app(AiConfirmationService::class)->stage($class, $tool, $arguments, $context)
                : $tool->execute($arguments);

            $result = new ToolResult('cmd_'.Str::random(12), $tool->name(), $arguments, (string) json_encode($output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            [$text, $in, $out] = $this->composeFromToolResults($ctx, [$result]);
        } catch (AiProviderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('[Ptah AI] Command failed', ['command' => $name, 'exception' => $e::class, 'message' => $e->getMessage()]);
            $this->restoreConfig($ctx['restoreConfig']);

            throw new AiProviderException(trans('ptah::ui.ai_tool_failed', ['tool' => '/'.$name]), previous: $e);
        }

        $this->restoreConfig($ctx['restoreConfig']);

        // Sem redacao do modelo (provedor fora, resposta vazia): o resumo da
        // previa, ou o aviso de que o comando rodou.
        if (trim($text) === '') {
            $text = is_array($output) && is_string($output['summary'] ?? null) && $output['summary'] !== ''
                ? $output['summary']
                : trans('ptah::ui.ai_empty_turn_after_tools', ['tools' => '/'.$name]);
        }

        return $this->persistTurn($ctx, '/'.$name, $text, $in, $out, [$result]);
    }

    /**
     * The user clicked Confirm (or Cancel) on a preview card. Runs the write
     * once (see AiConfirmationService), marks the card and, on confirm, adds
     * the outcome to the conversation — with the result as a tool record, so
     * the model knows what was written.
     *
     * @return array{status: string, message: string, messages: list<array<string, mixed>>}
     */
    public function resolveConfirmation(int $conversationId, int $userId, string $token, bool $confirm): array
    {
        $conversation = $this->loadConversation($conversationId, $userId);
        $messages = array_values((array) ($conversation->fresh()->messages ?? []));

        // O cartao primeiro: de outra conversa, nao existe aqui; ja resolvido
        // (segundo clique, outra aba), nada muda — nem o status, nem a conversa.
        $at = null;
        foreach ($messages as $i => $msg) {
            foreach ((array) ($msg['confirmations'] ?? []) as $j => $card) {
                if (($card['token'] ?? null) === $token) {
                    $at = [$i, $j];
                }
            }
        }

        if ($at === null) {
            return ['status' => 'denied', 'message' => trans('ptah::ui.ai_confirm_denied'), 'messages' => $messages];
        }

        $current = (string) ($messages[$at[0]]['confirmations'][$at[1]]['status'] ?? 'pending');
        if ($current !== 'pending') {
            return ['status' => $current, 'message' => '', 'messages' => $messages];
        }

        $service = app(AiConfirmationService::class);
        if ($confirm) {
            $outcome = $service->commit($token, $conversationId);
        } else {
            $outcome = $service->cancel($token, $conversationId)
                ? ['status' => 'cancelled', 'message' => trans('ptah::ui.ai_confirm_cancelled'), 'tool' => '', 'result' => []]
                : ['status' => 'expired', 'message' => trans('ptah::ui.ai_confirm_expired'), 'tool' => '', 'result' => []];
        }

        if ($outcome['status'] === 'denied') {
            return ['status' => 'denied', 'message' => $outcome['message'], 'messages' => $messages];
        }

        $messages[$at[0]]['confirmations'][$at[1]]['status'] = $outcome['status'];

        $reply = ['role' => 'assistant', 'content' => $outcome['message']];
        if ($outcome['status'] === 'confirmed') {
            $reply['tools'] = $this->toolRecords([new ToolResult('confirm_'.substr($token, 0, 12), $outcome['tool'], [], (string) json_encode($outcome['result'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))]);
        }
        $messages[] = $reply;

        $conversation->update(['messages' => $messages]);

        return ['status' => $outcome['status'], 'message' => $outcome['message'], 'messages' => $messages];
    }

    /**
     * The exception the caller (widget, controller) receives.
     *
     * The provider's raw body goes to the log unconditionally, but it is only
     * appended to the MESSAGE while `APP_DEBUG` is on: this message reaches the
     * chat widget, and a body can carry internal detail an end user has no
     * business seeing. A developer chasing a provider rejection gets it inline;
     * everyone else gets the translated sentence.
     */
    private function providerException(\Throwable $e): AiProviderException
    {
        $failure = ProviderFailure::from($e);

        // The actionable sentence, not the provider's raw string. `OpenAI Error
        // [422]: Unknown error` told a user nothing and an administrator nothing;
        // "the provider rejected the request" plus a log line naming the reason
        // and carrying the body tells both of them where to look.
        $message = $failure->message();

        // The technical detail is appended for a developer, and (1.56.1) for
        // whoever may manage the AI providers — the person who fixes it: the
        // provider's own sentence ("The model ` gpt-x` does not exist") says
        // what the translated one cannot. Not for an end user: a response body
        // can carry internal detail. The log gets it either way.
        if (config('app.debug') || $this->viewerManagesAiConfig()) {
            $detail = trim($e->getMessage().' '.($failure->body ?? ''));

            if ($detail !== '') {
                $message .= ' — '.$detail;
            }
        }

        return new AiProviderException($message, previous: $e);
    }

    /** Same rule as the AI provider screen (AiModelConfigList::authorizeAiConfig). */
    private function viewerManagesAiConfig(): bool
    {
        try {
            return auth()->check() && (ptah_can('ai.config', 'read') || ptah_is_master());
        } catch (\Throwable) {
            return false;
        }
    }

    private function logProviderFailure(AiModelConfig $config, \Throwable $e): void
    {
        Log::error('[Ptah AI] Provider call failed', array_merge([
            'provider' => $config->provider,
            'model' => $config->model,
            'exception' => $e::class,
            'message' => $e->getMessage(),
        ], ProviderFailure::from($e)->logContext()));
    }

    /**
     * Creates a new empty conversation for the given user/session.
     * For authenticated users, creates a new record (preserves history).
     * For guests, clears the existing session conversation.
     */
    public function newConversation(string $sessionId, ?int $userId = null): AiConversation
    {
        if ($userId) {
            return AiConversation::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'messages' => [],
                'tokens_used' => 0,
            ]);
        }

        $conversation = $this->getOrCreateConversation($sessionId);
        $conversation->update(['messages' => [], 'tokens_used' => 0, 'title' => null]);

        return $conversation;
    }

    // ─────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────

    /**
     * Applies the provider's API key and optional custom endpoint to the
     * application config so Prism can pick them up for this request.
     */
    private function applyConfig(AiModelConfig $config): array
    {
        // Through the alias map, so `openai_compatible` writes into the Prism
        // provider that actually carries it — otherwise there is no
        // `prism.providers.openai_compatible` block and neither the key nor the
        // endpoint would land anywhere. See prismProviderSlug().
        $provider = $this->prismProviderSlug($config->provider);
        $applied = [];

        // Both maps this method used to carry are gone, and that is the fix.
        //
        // Every provider block in Prism's own config uses the SAME two keys —
        // `api_key` and `url` (see vendor/prism-php/prism/config/prism.php:
        // openai, anthropic, ollama, mistral, groq, xai, gemini, deepseek,
        // openrouter, perplexity, z … all `url`). The old endpoint map wrote
        // `prism.providers.openai.base_url` and `…anthropic.base_url`, keys
        // NOTHING reads, so the `api_endpoint` a user typed into /ptah-ai/models
        // was silently discarded for those two providers and Prism kept calling
        // api.openai.com. Only `ollama` worked, because it happened to be
        // spelled `.url`.
        //
        // Deriving the paths from the provider name instead of listing them
        // also means a provider added to Prism upstream works here with no
        // change — which is how the key map had drifted behind the roster.
        if (config()->has("prism.providers.{$provider}")) {
            // Only overwrite when this config actually carries a key: writing
            // null would blank out the host's env credential for providers that
            // legitimately have none saved (Ollama), and the env fallback is the
            // correct value in that case.
            if ($config->api_key !== null && $config->api_key !== '') {
                $keyPath = "prism.providers.{$provider}.api_key";
                $applied[$keyPath] = config($keyPath);
                config([$keyPath => $config->api_key]);
            }

            if ($config->api_endpoint) {
                $urlPath = "prism.providers.{$provider}.url";
                $applied[$urlPath] = config($urlPath);
                config([$urlPath => $config->api_endpoint]);
            }
        }

        // Ollama with no endpoint saved: fall back to the default, WITHOUT the
        // `/api` suffix this line used to add. Prism's Ollama handlers post to
        // the relative path `api/chat` on top of the base url, so
        // `http://localhost:11434/api` produced `…/api/api/chat` and every
        // default Ollama install failed until the host set OLLAMA_URL by hand.
        // This matches Prism's own default for the same key.
        if (! $config->api_endpoint && $provider === 'ollama') {
            $applied['prism.providers.ollama.url'] = config('prism.providers.ollama.url');
            config(['prism.providers.ollama.url' => env('OLLAMA_URL', 'http://localhost:11434')]);
        }

        // Original values, so the caller can restore them after the request.
        // Without this, on long-lived workers (Octane) the API key would persist
        // in the shared config between requests.
        return $applied;
    }

    /**
     * Restores config keys to their pre-request values (Octane safety).
     *
     * @param  array<string, mixed>  $original
     */
    private function restoreConfig(array $original): void
    {
        foreach ($original as $key => $value) {
            config([$key => $value]);
        }
    }

    /**
     * Enforces the optional per-user daily token budget.
     * `ptah.ai_agent.daily_token_limit` = 0 (default) disables the cap.
     * Guests are not subject to the budget (they are already rate-limited).
     *
     * @throws AiRateLimitException
     */
    private function assertWithinDailyTokenBudget(?int $userId): void
    {
        $limit = (int) config('ptah.ai_agent.daily_token_limit', 0);

        if ($limit <= 0 || ! $userId) {
            return;
        }

        $usedToday = (int) AiConversation::byUser($userId)
            ->whereDate('updated_at', now()->toDateString())
            ->sum('tokens_used');

        if ($usedToday >= $limit) {
            throw new AiRateLimitException(trans('ptah::ui.ai_widget_rate_limit'));
        }
    }

    /** Maps our provider string to Prism's Provider enum. */
    private function resolveProvider(string $provider): Provider
    {
        $slug = $this->prismProviderSlug($provider);

        // `Provider` is a string-backed enum whose values are exactly the
        // provider slugs stored in ai_model_configs, so tryFrom() resolves the
        // whole roster — including the ones the old match() had fallen behind
        // (xai, deepseek, openrouter, perplexity, z, voyageai) and any provider
        // Prism adds later.
        //
        // Falling through to OpenAI is not a harmless default: the OpenAI
        // handler posts to `responses` (the Responses API), which
        // OpenAI-compatible providers generally do not implement. x.ai answered
        // that with a 422 and no explanation, which is what made Grok look
        // unsupportable — while Prism has had a dedicated Provider::XAI, posting
        // to `chat/completions`, all along. OpenAI remains the fallback only for
        // a slug Prism does not know at all.
        return Provider::tryFrom($slug) ?? Provider::OpenAI;
    }

    /**
     * ptah provider slug => the Prism provider slug that carries it.
     *
     * Only one entry, and it exists because Prism has no generic
     * OpenAI-compatible provider. Together, Fireworks, Cerebras, SambaNova,
     * Azure OpenAI, vLLM, LM Studio, llama.cpp and LocalAI all speak plain
     * `chat/completions`, and Prism's `openai` provider posts to `responses`
     * (the Responses API), which none of them implement — so pointing `openai`
     * at a custom endpoint fails with the same unexplained 422 that made Grok
     * look unsupportable.
     *
     * `xai` is the vehicle because its handler builds the vanilla payload —
     * model, messages, max_tokens, temperature, top_p, tools, tool_choice — with
     * no provider-specific field or header, and posts to `chat/completions`. The
     * `api_endpoint` is required for this slug (enforced in AiModelConfigList),
     * since there is no sensible default for "somebody else's server".
     *
     * The cost, stated plainly: a config using this slug writes its key and url
     * into `prism.providers.xai.*` for the duration of the turn (restored
     * afterwards by restoreConfig(), like every other provider). A host holding
     * both an `openai_compatible` and an `xai` config is unaffected because only
     * one config is active per turn. The clean fix is upstream — a
     * `Provider::OpenAICompatible`, or a flag on the OpenAI provider to use
     * `chat/completions` — and this alias should be deleted when it lands.
     */
    private const PROVIDER_ALIASES = [
        'openai_compatible' => 'xai',
    ];

    private function prismProviderSlug(string $provider): string
    {
        $slug = strtolower($provider);

        return self::PROVIDER_ALIASES[$slug] ?? $slug;
    }

    /**
     * Whether the provider behind this config can stream.
     *
     * `ptah.ai_agent.stream` defaults to true, and Prism's base provider throws
     * `unsupportedProviderAction` from `stream()` — so a provider that ships no
     * Stream handler breaks the chat outright under the package's own default.
     * Today `z` is the only text-capable provider in that position, but the
     * check is on the class rather than a hardcoded list so a provider that
     * loses (or gains) streaming in a Prism release is handled without a change
     * here.
     *
     * Detection is a reflection on the resolved provider instance: if `stream()`
     * is still the base class's, it can only throw.
     */
    public function supportsStreaming(?int $configId = null): bool
    {
        $config = $this->configService->resolveForTurn($configId);

        if (! $config) {
            return false;
        }

        try {
            $instance = app(PrismManager::class)
                ->resolve($this->resolveProvider($config->provider));

            $declaring = (new \ReflectionMethod($instance, 'stream'))
                ->getDeclaringClass()
                ->getName();

            return $declaring !== \Prism\Prism\Providers\Provider::class;
        } catch (\Throwable) {
            // Cannot tell — assume no, so the caller takes the non-streaming
            // path that every text provider supports.
            return false;
        }
    }

    /**
     * Converts our simple DB message format to Prism ValueObject messages.
     *
     * @param  array<int, array<string, mixed>>  $history  {role, content, tools?} as stored by persistTurn()
     * @return list<UserMessage|AssistantMessage>
     */
    private function buildPrismMessages(array $history): array
    {
        $out = [];

        foreach ($history as $msg) {
            if (($msg['role'] ?? '') !== 'assistant') {
                $out[] = new UserMessage($msg['content'] ?? '');

                continue;
            }

            // As tools daquele turno voltam como CONTEXTO EM TEXTO, nunca como
            // pares function_call/function_call_output (1.58.4). Repetir os
            // pares de um turno antigo quebrava na OpenAI: o item "fc_..." e
            // resolvido pelo que ela guardou (com o call_id original) e o
            // resultado reconstruido nao casava ("No tool output found for
            // function call call_..."); item expirado ou modelo de raciocinio
            // (exige o item de reasoning) quebrariam do mesmo jeito. Gravadas
            // DENTRO da mensagem do assistente: o corte do max_history nunca
            // separa uma chamada do seu resultado.
            $tools = array_values(array_filter((array) ($msg['tools'] ?? []), fn ($t) => is_array($t) && isset($t['id'], $t['name'])));
            if ($tools !== []) {
                $out[] = new AssistantMessage($this->toolContext($tools));
            }

            $out[] = new AssistantMessage($msg['content'] ?? '');
        }

        return $out;
    }

    /**
     * What the tools of a past turn returned, as text the model reads on the
     * next turns (the ids it showed, the preview the user is answering).
     *
     * @param  list<array<string, mixed>>  $tools
     */
    private function toolContext(array $tools): string
    {
        $lines = array_map(function (array $t): string {
            $arguments = json_encode((array) ($t['arguments'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

            return '- '.$t['name'].' '.$arguments.' => '.(string) ($t['result'] ?? '');
        }, $tools);

        return "[Internal note, not shown to the user: tools I ran in this turn and what they returned. They already ran; call a tool again only for new data.]\n".implode("\n", $lines);
    }
}
