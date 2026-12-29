<?php

declare(strict_types=1);

namespace Ptah\Livewire\AI;

use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Ptah\Models\AiModelConfig;
use Ptah\Services\AI\AiProviderConfigService;
use Ptah\Support\LikePattern;

#[Layout('ptah::layouts.forge-dashboard')]
class AiModelConfigList extends Component
{
    use WithPagination;

    protected AiProviderConfigService $configService;

    public function boot(AiProviderConfigService $configService): void
    {
        $this->configService = $configService;
        // A cada requisicao, nao so no mount: quem perdia `ai.config` no meio
        // da sessao ainda listava as configs por sort/search (1.41.11).
        $this->authorizeAiConfig();
    }

    public function mount(): void
    {
        $this->authorizeAiConfig();
    }

    /**
     * Fail-closed authorization for managing AI provider credentials.
     *
     * Must be called on EVERY mutating action, not only on mount(): in Livewire
     * mount() runs once, so without re-checking, a user whose permission was
     * revoked mid-session (or a crafted request on an already-mounted component)
     * could still create/update/delete API-key records.
     *
     * Why `read` and not a dedicated `manage`/`configure` verb: PermissionService::ACTIONS
     * is a whitelist whose entries are interpolated into a `can_{action}` COLUMN name
     * (anti-SQLi guard) — adding a verb means adding a column, i.e. a migration. This
     * package is already installed in production elsewhere and its migrations are
     * auto-discovered (loadMigrationsFrom in the service provider), so a new migration
     * would fire on the next `php artisan migrate` any consuming app happens to run, for
     * a feature that app may not even use. Instead, the CAPABILITY is expressed as its
     * own OBJECT (`ai.config`, a `page_object` an admin registers explicitly) and `read`
     * on that object is what's granted — the object, not the verb, carries the meaning
     * "may manage AI provider credentials". Do NOT "fix" this back to a `manage` verb
     * without adding the column via a migration a human reviews and runs by hand; doing
     * so silently makes this grant a no-op again for every non-MASTER user.
     */
    protected function authorizeAiConfig(): void
    {
        abort_unless(
            ptah_can('ai.config', 'read') || ptah_is_master(),
            403,
            trans('ptah::ui.permission_denied')
        );
    }

    // ── List ───────────────────────────────────────────────────────────
    public string $search = '';

    public string $sort = 'name';

    public string $direction = 'asc';

    // ── Modal ──────────────────────────────────────────────────────────
    public bool $showModal = false;

    public bool $isEditing = false;

    public ?int $editingId = null;

    // ── Form fields ────────────────────────────────────────────────────
    public string $name = '';

    public string $provider = 'openai';

    public string $model = 'gpt-4o-mini';

    public string $api_key = '';

    public string $api_endpoint = '';

    public int $max_tokens = 1024;

    public string $temperature = '0.70';

    public string $system_prompt = '';

    public string $notes = '';

    public bool $is_active = true;

    public bool $is_default = false;

    // ── Delete ─────────────────────────────────────────────────────────
    public ?int $deleteId = null;

    public bool $showDeleteModal = false;

    // ── Feedback ───────────────────────────────────────────────────────
    public string $successMsg = '';

    public string $errorMsg = '';

    /**
     * Supported providers (value => label).
     *
     * Each key must be a `Prism\Prism\Enums\Provider` value, because
     * AiChatService::resolveProvider() resolves it with `Provider::tryFrom()`.
     * Only text-capable providers belong here — Prism also ships ElevenLabs
     * (speech) and VoyageAI (embeddings), which have no chat handler.
     *
     * xAI is listed explicitly: routing Grok through the OpenAI provider sends
     * it to the Responses API (`/v1/responses`), which x.ai does not implement,
     * and the 422 that comes back explains nothing. Prism's dedicated XAI
     * provider posts to `chat/completions`.
     */
    public const PROVIDERS = [
        'openai' => 'OpenAI',
        'anthropic' => 'Anthropic (Claude)',
        'gemini' => 'Google Gemini',
        'xai' => 'xAI (Grok)',
        'deepseek' => 'DeepSeek',
        'groq' => 'Groq',
        'mistral' => 'Mistral',
        'openrouter' => 'OpenRouter',
        'perplexity' => 'Perplexity',
        'z' => 'z.ai (GLM)',
        'ollama' => 'Ollama (Local)',
        // Not a Prism provider: an alias resolved by
        // AiChatService::prismProviderSlug() onto a handler that speaks plain
        // `chat/completions`. This is the only option that works for the many
        // OpenAI-compatible platforms with no dedicated Prism provider —
        // Together, Fireworks, Cerebras, SambaNova, Azure OpenAI, vLLM,
        // LM Studio, llama.cpp, LocalAI — because Prism's `openai` provider
        // posts to `responses`, which none of them implement.
        'openai_compatible' => 'OpenAI-compatible (custom endpoint)',
    ];

    /**
     * Slugs that are ptah aliases rather than Prism providers, so the
     * "every UI slug is a real Provider value" guard knows to skip them.
     *
     * @var list<string>
     */
    public const ALIAS_PROVIDERS = ['openai_compatible'];

    // ── Rules ──────────────────────────────────────────────────────────

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'provider' => 'required|in:'.implode(',', array_keys(self::PROVIDERS)),
            'model' => 'required|string|max:100',
            'api_key' => ($this->isEditing || $this->provider === 'ollama') ? 'nullable|string' : 'required|string',
            // Required for the OpenAI-compatible alias: there is no sensible
            // default for somebody else's server, and without it the request
            // would silently go to the carrier provider's own endpoint.
            'api_endpoint' => ($this->provider === 'openai_compatible' ? 'required' : 'nullable').'|url|max:500',
            'max_tokens' => 'required|integer|min:1|max:128000',
            'temperature' => 'required|numeric|min:0|max:2',
            'system_prompt' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    // ── Lifecycle ──────────────────────────────────────────────────────

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        $this->direction = ($this->sort === $column && $this->direction === 'asc') ? 'desc' : 'asc';
        $this->sort = $column;
    }

    // ── CRUD ───────────────────────────────────────────────────────────

    public function create(): void
    {
        $this->authorizeAiConfig();
        $this->resetForm();
        $this->isEditing = false;
        $this->showModal = true;
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $this->authorizeAiConfig();
        $config = AiModelConfig::findOrFail($id);

        $this->editingId = $id;
        $this->name = $config->name;
        $this->provider = $config->provider;
        $this->model = $config->model;
        $this->api_key = '';   // never pre-fill the encrypted key
        $this->api_endpoint = $config->api_endpoint ?? '';
        $this->max_tokens = $config->max_tokens;
        $this->temperature = number_format((float) $config->temperature, 2);
        $this->system_prompt = $config->system_prompt ?? '';
        $this->notes = $config->notes ?? '';
        $this->is_active = $config->is_active;
        $this->is_default = $config->is_default;

        $this->isEditing = true;
        $this->showModal = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeAiConfig();

        // 1.56.1: a pasted " gpt-4o-mini" was saved as-is and failed only on the
        // first chat message. Nothing that travels to a provider has a valid
        // space at its edges — the model, the key, the endpoint — and the user
        // cannot see the character, so it is trimmed instead of refused.
        $this->model = trim($this->model);
        $this->api_key = trim($this->api_key);
        $this->api_endpoint = trim($this->api_endpoint);

        $data = $this->validate();

        try {
            $data['temperature'] = (float) $data['temperature'];

            if ($this->isEditing) {
                $config = AiModelConfig::findOrFail($this->editingId);

                // Keep existing API key when the field is left blank on edit
                if (empty($data['api_key'])) {
                    unset($data['api_key']);
                }

                $this->configService->update($config, $data);
                $this->successMsg = __('ptah::ui.ai_config_updated');
            } else {
                $this->configService->create($data);
                $this->successMsg = __('ptah::ui.ai_config_created');
            }

            $this->showModal = false;
            $this->resetForm();
        } catch (\Throwable $e) {
            $this->errorMsg = $e->getMessage();
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeAiConfig();
        $this->deleteId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $this->authorizeAiConfig();

        if (! $this->deleteId) {
            return;
        }

        try {
            $config = AiModelConfig::findOrFail($this->deleteId);
            $this->configService->delete($config);
            $this->successMsg = __('ptah::ui.ai_config_deleted');
            $this->showDeleteModal = false;
            $this->deleteId = null;
        } catch (\Throwable $e) {
            $this->errorMsg = $e->getMessage();
        }
    }

    public function setDefault(int $id): void
    {
        $this->authorizeAiConfig();

        try {
            $this->configService->setDefault($id);
            $this->successMsg = __('ptah::ui.ai_config_set_default_ok');
        } catch (\Throwable $e) {
            $this->errorMsg = $e->getMessage();
        }
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    // ── Query ──────────────────────────────────────────────────────────

    #[Computed]
    public function rows(): LengthAwarePaginator
    {
        return AiModelConfig::query()
            ->when($this->search, fn ($q) => $q->where(function ($q2) {
                $q2->where('name', LikePattern::operator($q2), "%{$this->search}%")
                    ->orWhere('provider', LikePattern::operator($q2), "%{$this->search}%")
                    ->orWhere('model', LikePattern::operator($q2), "%{$this->search}%");
            }))
            ->orderBy($this->sort, $this->direction)
            ->paginate(20);
    }

    // ── Render ─────────────────────────────────────────────────────────

    public function render()
    {
        return view('ptah::livewire.ai.ai-model-config-list', [
            'rows' => $this->rows,
            'providers' => self::PROVIDERS,
        ])->title(__('ptah::ui.ai_config_title'));
    }

    // ── Private ────────────────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->reset([
            'editingId', 'name', 'provider', 'model', 'api_key', 'api_endpoint',
            'max_tokens', 'temperature', 'system_prompt', 'notes',
            'is_active', 'is_default', 'errorMsg',
        ]);
        $this->provider = 'openai';
        $this->model = 'gpt-4o-mini';
        $this->max_tokens = 1024;
        $this->temperature = '0.70';
        $this->is_active = true;
        $this->is_default = false;
    }
}
