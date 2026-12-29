<?php

declare(strict_types=1);

namespace Ptah\Livewire\Permission;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Ptah\Livewire\Permission\Concerns\RequiresMasterAccess;
use Ptah\Models\Company;
use Ptah\Models\Role;
use Ptah\Models\UserRole;
use Ptah\Services\Permission\PermissionService;
use Ptah\Support\Impersonation;
use Ptah\Support\LikePattern;
use Ptah\Support\PtahPasswordReset;

#[Layout('ptah::layouts.forge-dashboard')]
class UserPermissionList extends Component
{
    use RequiresMasterAccess;
    use WithPagination;

    protected PermissionService $permissionService;

    public function boot(PermissionService $permissionService): void
    {
        $this->assertMasterAccess();
        $this->permissionService = $permissionService;
    }

    // ── Lista ──────────────────────────────────────────────────────────
    public string $search = '';

    public int $filterRole = 0;

    public int $filterCompany = 0;

    // ── Modal de bind user-role ────────────────────────────────────────
    public bool $showModal = false;

    // Locked: o id do usuario do modal de papeis chegava do cliente e addRole()
    // concedia papel (MASTER inclusive) a qualquer id, fora do
    // `user_query_scope` que a lista e o formulario respeitam (1.41.10).
    #[Locked]
    public ?int $bindingUserId = null;

    public string $bindingUserName = '';

    /** @var array[] Roles already assigned to the user */
    public array $assignedRoles = [];

    /** Novo bind a adicionar */
    public int $newRoleId = 0;

    public int $newCompanyId = 0;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    // ── User create / edit ─────────────────────────────────────────────
    //
    // Until 1.37.0 this screen could only bind roles; every project wrote its
    // own "users" CRUD by hand. Create and edit go through userQuery() — the
    // same query the list uses, `user_query_scope` included — so a master
    // limited to a subset of users by that scope cannot reach the others by
    // id. There is no "deactivate": the login does not read an active flag,
    // and a switch that changes nothing would be worse than none.

    public bool $showUserForm = false;

    #[Locked]
    public ?int $editingUserId = null;

    /** @var array{name?: string, email?: string, password?: string, send_link?: bool} */
    public array $userForm = [];

    /** @var array<string, string> */
    public array $userFormErrors = [];

    public function newUser(): void
    {
        $this->editingUserId = null;
        $this->userForm = ['name' => '', 'email' => '', 'password' => '', 'send_link' => $this->canSendPasswordLink()];
        $this->userFormErrors = [];
        $this->showUserForm = true;
    }

    public function editUser(int $userId): void
    {
        $user = $this->userQuery()?->find($userId);

        if (! $user) {
            return;
        }

        $this->editingUserId = (int) $user->getKey();
        $this->userForm = ['name' => (string) $user->getAttribute('name'), 'email' => (string) $user->getAttribute('email'), 'password' => '', 'send_link' => false];
        $this->userFormErrors = [];
        $this->showUserForm = true;
    }

    public function saveUser(): void
    {
        $userModel = $this->userModel();

        if ($userModel === null) {
            return;
        }

        $instance = new $userModel;
        $user = $this->editingUserId !== null ? $this->userQuery()?->find($this->editingUserId) : null;

        if ($this->editingUserId !== null && ! $user) {
            $this->showUserForm = false;

            return;
        }

        $validator = Validator::make($this->userForm, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(($instance->getConnectionName() ? $instance->getConnectionName().'.' : '').$instance->getTable(), 'email')->ignore($user?->getKey(), $instance->getKeyName())],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ], [], [
            'name' => __('ptah::ui.users_field_name'),
            'email' => __('ptah::ui.users_field_email'),
            'password' => __('ptah::ui.users_field_password'),
        ]);

        if ($validator->fails()) {
            $this->userFormErrors = array_map(fn (array $m) => $m[0], $validator->errors()->toArray());

            return;
        }

        $data = $validator->validated();
        $user ??= new $userModel;

        // forceFill: nome, e-mail e senha sao as colunas do contrato de auth do
        // Laravel; o $fillable do host nao deveria decidir se o admin consegue
        // criar um usuario.
        $user->forceFill(['name' => $data['name'], 'email' => $data['email']]);

        if (! empty($data['password'])) {
            $user->forceFill(['password' => Hash::make($data['password'])]);
        } elseif (! $user->exists) {
            // Ninguem conhece esta senha: o acesso vem do link (ou do "esqueci").
            $user->forceFill(['password' => Hash::make(Str::password(40))]);
        }

        $user->save();

        $message = __($this->editingUserId !== null ? 'ptah::ui.users_saved' : 'ptah::ui.users_created');

        if (! empty($this->userForm['send_link']) && ! $this->sendLinkTo((string) $user->getAttribute('email'))) {
            $message .= ' '.__('ptah::ui.users_link_failed');
        } elseif (! empty($this->userForm['send_link'])) {
            $message .= ' '.__('ptah::ui.users_link_sent');
        }

        $this->showUserForm = false;
        $this->dispatch('ptah-toast', title: $message, color: 'success');
    }

    public function sendPasswordLink(int $userId): void
    {
        $user = $this->userQuery()?->find($userId);

        if (! $user) {
            return;
        }

        $ok = $this->sendLinkTo((string) $user->getAttribute('email'));
        $this->dispatch('ptah-toast', title: __($ok ? 'ptah::ui.users_link_sent' : 'ptah::ui.users_link_failed'), color: $ok ? 'success' : 'danger');
    }

    // ── Enter as this user (Ptah\Support\Impersonation) ──────────────────

    #[Locked]
    public ?int $enteringUserId = null;

    #[Locked]
    public string $enteringUserName = '';

    public bool $showEnterForm = false;

    /** Opens the modal that asks for the reason; its form posts to ptah.impersonation.start, which checks everything again. */
    public function enterAs(int $userId): void
    {
        $user = $this->userQuery()?->find($userId);

        if (! $user || ! Impersonation::allowedFor($user)) {
            return;
        }

        $this->enteringUserId = (int) $user->getKey();
        $this->enteringUserName = (string) $user->getAttribute('name');
        $this->showEnterForm = true;
    }

    /**
     * The reset link is the same one "forgot password" sends, so it only works
     * where that page exists (auth module).
     */
    public function canSendPasswordLink(): bool
    {
        return Route::has(PtahPasswordReset::ROUTE);
    }

    protected function sendLinkTo(string $email): bool
    {
        if (! $this->canSendPasswordLink()) {
            return false;
        }

        try {
            return PtahPasswordReset::sendLink($email) === Password::RESET_LINK_SENT;
        } catch (\Throwable $e) {
            // Sem a tabela password_reset_tokens, sem mailer... a causa vai
            // para o log (ptah:last-error), nao so "confira o e-mail".
            report($e);

            return false;
        }
    }

    /**
     * @return class-string<Model>|null
     */
    protected function userModel(): ?string
    {
        $model = config('ptah.permissions.user_model', 'App\\Models\\User');

        return is_string($model) && class_exists($model) ? $model : null;
    }

    /**
     * The users this screen may show and touch: the list's query, with the
     * host's `user_query_scope`.
     */
    protected function userQuery(): ?Builder
    {
        $userModel = $this->userModel();

        if ($userModel === null) {
            return null;
        }

        $query = $userModel::query();

        if ($scopeClass = config('ptah.permissions.user_query_scope')) {
            if (class_exists($scopeClass)) {
                $query->withGlobalScope('ptah_user_scope', new $scopeClass);
            }
        }

        return $query;
    }

    // ── User role management modal ──────────────────────────────────────

    public function openUserModal(int $userId, string $userName): void
    {
        // O mesmo escopo da lista: um id fora dele nao abre o modal.
        $user = $this->userQuery()?->find($userId);
        if ($user === null) {
            return;
        }

        $this->bindingUserId = (int) $user->getKey();
        $this->bindingUserName = (string) ($user->name ?? $userName);
        $this->newRoleId = 0;
        $this->newCompanyId = 0;
        $this->loadAssignedRoles();
        $this->showModal = true;
    }

    public function loadAssignedRoles(): void
    {
        $this->assignedRoles = UserRole::with(['role', 'company'])
            ->where('user_id', $this->bindingUserId)
            ->active()
            ->get()
            ->map(fn (UserRole $ur) => [
                'id' => $ur->id,
                'role_id' => $ur->role_id,
                'role_name' => $ur->role?->name ?? '—',
                'role_master' => $ur->role?->is_master ?? false,
                'company_id' => $ur->company_id,
                'company_name' => $ur->company?->name ?? 'Global',
            ])
            ->toArray();
    }

    public function addRole(): void
    {
        if (! $this->newRoleId) {
            $this->dispatch('ptah-toast', title: __('ptah::ui.acl_select_role'), color: 'danger');

            return;
        }

        if ($this->bindingUserId === null || $this->userQuery()?->find($this->bindingUserId) === null) {
            return;
        }

        try {
            $companyIds = $this->newCompanyId ? [$this->newCompanyId] : [];
            $this->permissionService->syncRole($this->bindingUserId, $this->newRoleId, $companyIds);
            $this->dispatch('ptah-toast', title: __('ptah::ui.acl_role_added'), color: 'success');
            $this->newRoleId = 0;
            $this->newCompanyId = 0;
            $this->loadAssignedRoles();
        } catch (\Throwable $e) {
            $this->dispatch('ptah-toast', title: __('ptah::ui.acl_error', ['message' => $e->getMessage()]), color: 'danger');
        }
    }

    public function removeRole(int $userRoleId): void
    {
        try {
            // Amarrado ao usuario do modal: por id solto, apagava o papel de
            // qualquer usuario (1.41.10).
            $ur = UserRole::query()->where('user_id', $this->bindingUserId)->findOrFail($userRoleId);

            if ($ur->role?->is_master) {
                $this->dispatch('ptah-toast', title: __('ptah::ui.acl_master_cannot_remove'), color: 'danger');

                return;
            }

            $ur->delete();
            $this->dispatch('ptah-toast', title: __('ptah::ui.acl_role_removed'), color: 'success');
            $this->loadAssignedRoles();
            $this->permissionService->clearCache($this->bindingUserId);
        } catch (\Throwable $e) {
            $this->dispatch('ptah-toast', title: __('ptah::ui.acl_error', ['message' => $e->getMessage()]), color: 'danger');
        }
    }

    // ── Render ─────────────────────────────────────────────────────────

    #[Computed]
    public function rows(): LengthAwarePaginator
    {
        $query = $this->userQuery();

        if ($query === null) {
            return new LengthAwarePaginator([], 0, 20);
        }

        return $query
            ->when($this->search, fn ($q) => $q->where(function ($q2) {
                $q2->where('name', LikePattern::operator($q2), "%{$this->search}%")
                    ->orWhere('email', LikePattern::operator($q2), "%{$this->search}%");
            }))
            // By the package's own table: `whereHas('ptahUserRoles')` asked the
            // host's User model for a relation ptah never defined (500 there).
            ->when($this->filterRole, fn ($q) => $q->whereIn(
                $q->getModel()->getQualifiedKeyName(),
                UserRole::query()->where('role_id', $this->filterRole)->active()->select('user_id')
            ))
            ->orderBy('name')
            ->paginate(25);
    }

    #[Computed]
    public function roles()
    {
        return Role::active()->orderByRaw('is_master DESC')->orderBy('name')->get();
    }

    #[Computed]
    public function companies()
    {
        return Company::active()->orderBy('name')->get();
    }

    public function render()
    {
        return view('ptah::livewire.permission.user-permission-list', [
            'rows' => $this->rows,
            'roles' => $this->roles,
            'companies' => $this->companies,
        ]);
    }
}
