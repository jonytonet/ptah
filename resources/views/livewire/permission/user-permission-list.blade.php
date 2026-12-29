{{-- ptah::livewire.permission.user-permission-list --}}
<div>
    <x-forge-page-header
        :title="__('ptah::ui.user_perm_title')"
        :subtitle="__('ptah::ui.user_perm_subtitle')"
    />

    <div class="ptah-module-toolbar flex flex-wrap items-center gap-2 px-4 py-3 mb-4 border rounded-md">
        <div class="flex-1 min-w-[180px] max-w-xs">
            <x-forge-input
                wire:model.live.debounce.300ms="search"
                type="search"
                :placeholder="__('ptah::ui.user_perm_search_ph')"
                iconBefore='<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 105 11a6 6 0 0012 0z"/></svg>'
            />
        </div>
        <div class="ml-auto order-last shrink-0">
            <x-forge-button wire:click="newUser" color="primary" size="sm">{{ __('ptah::ui.users_new') }}</x-forge-button>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="text-xs font-medium text-slate-500 whitespace-nowrap">{{ __('ptah::ui.user_perm_filter_role') }}</span>
            <div class="w-44">
                <x-forge-select
                    wire:model.live="filterRole"
                    :options="collect([['value' => 0, 'label' => __('ptah::ui.user_perm_all_roles')]])->concat($roles->map(fn($r) => ['value' => $r->id, 'label' => ($r->is_master ? '👑 ' : '') . $r->name]))->toArray()"
                />
            </div>
        </div>
    </div>

    <div class="ptah-module-table overflow-x-auto border rounded-md">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b-2 border-slate-200">
                <tr>
                    <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('ptah::ui.user_perm_col_user') }}</th>
                    <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('ptah::ui.user_perm_col_roles') }}</th>
                    <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('ptah::ui.user_perm_col_actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $user)
                    <tr class="transition-colors hover:bg-slate-50/70">
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-purple-400 to-blue-500 flex items-center justify-center text-white text-xs font-bold shrink-0">
                                    {{ strtoupper(substr($user->name ?? '?', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-medium text-slate-800">{{ $user->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5">
                            @php
                                $userRoles = \Ptah\Models\UserRole::with(['role','company'])
                                    ->where('user_id', $user->id)
                                    ->active()
                                    ->get();
                            @endphp
                            <div class="flex flex-wrap gap-1">
                                @forelse ($userRoles as $ur)
                                    <span class="inline-flex items-center text-xs font-medium px-2 py-0.5 rounded-full {{ $ur->role?->is_master ? 'bg-amber-100 text-amber-700' : 'bg-blue-50 text-blue-600' }}">
                                        {{ $ur->role?->is_master ? '👑 ' : '' }}{{ $ur->role?->name }}
                                        @if ($ur->company)
                                            <span class="ml-1 text-slate-400">· {{ $ur->company->name }}</span>
                                        @endif
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">{{ __('ptah::ui.user_perm_no_roles') }}</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                            <button wire:click="editUser({{ (int) $user->getKey() }})"
                                class="ptah-c-mod_btn_soft inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md transition-colors">
                                {{ __('ptah::ui.users_edit') }}
                            </button>
                            <button wire:click="openUserModal({{ $user->id }}, '{{ addslashes($user->name) }}')"
                                class="ptah-c-mod_btn_soft inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md transition-colors">
                                {{ __('ptah::ui.user_perm_manage_btn') }}
                            </button>
                            @if ($this->canSendPasswordLink())
                                <button wire:click="sendPasswordLink({{ (int) $user->getKey() }})"
                                    wire:confirm="{{ __('ptah::ui.users_link_confirm', ['email' => $user->email]) }}"
                                    class="ptah-c-mod_btn_soft inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md transition-colors">
                                    {{ __('ptah::ui.users_send_link') }}
                                </button>
                            @endif
                            @if (\Ptah\Support\Impersonation::allowedFor($user))
                                <button wire:click="enterAs({{ (int) $user->getKey() }})"
                                    class="ptah-c-mod_btn_soft inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md transition-colors">
                                    {{ __('ptah::ui.users_enter') }}
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="flex items-center justify-center w-16 h-16 rounded-md bg-slate-100">
                                    <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.user_perm_empty') }}</p>
                                    <p class="text-xs mt-0.5 text-slate-400">{{ __('ptah::ui.user_perm_empty_hint') }}</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($rows->hasPages())
    <div class="flex items-center justify-between mt-4 text-sm ptah-c-pag">
        <span>{{ __('ptah::ui.company_pagination', ['first' => $rows->firstItem(), 'last' => $rows->lastItem(), 'total' => $rows->total()]) }}</span>
        <div>{{ $rows->links('ptah::components.forge-pagination') }}</div>
    </div>
    @endif

    {{-- Modal criar / editar usuário --}}
    @if ($showUserForm)
        <x-forge-modal wire:model="showUserForm" :title="$editingUserId ? __('ptah::ui.users_edit_title') : __('ptah::ui.users_new_title')" size="md">
            <div class="space-y-4">
                <x-forge-input wire:model.blur="userForm.name" name="userForm.name" :label="__('ptah::ui.users_field_name')" :error="$userFormErrors['name'] ?? null" required />
                <x-forge-input wire:model.blur="userForm.email" name="userForm.email" type="email" :label="__('ptah::ui.users_field_email')" :error="$userFormErrors['email'] ?? null" required />
                <x-forge-input wire:model.blur="userForm.password" name="userForm.password" type="password" autocomplete="new-password"
                    :label="__('ptah::ui.users_field_password')" :error="$userFormErrors['password'] ?? null" />
                <p class="text-xs ptah-c-muted">{{ $editingUserId ? __('ptah::ui.users_password_hint_edit') : __('ptah::ui.users_password_hint_new') }}</p>
                @if ($this->canSendPasswordLink())
                    <x-forge-switch wire:model.live="userForm.send_link" name="userForm.send_link" :label="__('ptah::ui.users_send_link_on_save')" />
                @endif
            </div>
            <x-slot name="footer">
                <x-forge-button wire:click="$set('showUserForm', false)" color="dark" flat>{{ __('ptah::ui.btn_cancel') }}</x-forge-button>
                <x-forge-button wire:click="saveUser" wire:loading.attr="disabled" color="primary">{{ __('ptah::ui.btn_save') }}</x-forge-button>
            </x-slot>
        </x-forge-modal>
    @endif

    {{-- Enter as this user: a plain form, so the page loads again as the other person --}}
    @if ($showEnterForm)
        <x-forge-modal wire:model="showEnterForm" :title="__('ptah::ui.users_enter_title', ['name' => $enteringUserName])" size="md">
            <form id="ptah-enter-form" method="POST" action="{{ \Ptah\Support\Impersonation::url('start') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="user_id" value="{{ $enteringUserId }}">
                <p class="text-sm ptah-c-muted">{{ __('ptah::ui.users_enter_hint') }}</p>
                <x-forge-textarea name="reason" :label="__('ptah::ui.users_enter_reason')" rows="3" maxlength="{{ \Ptah\Support\Impersonation::REASON_MAX }}" required />
            </form>
            <x-slot name="footer">
                <x-forge-button wire:click="$set('showEnterForm', false)" color="dark" flat>{{ __('ptah::ui.btn_cancel') }}</x-forge-button>
                <x-forge-button type="submit" form="ptah-enter-form" color="primary">{{ __('ptah::ui.users_enter_btn') }}</x-forge-button>
            </x-slot>
        </x-forge-modal>
    @endif

    {{-- Modal de gestão de roles do usuário --}}
    <div x-data="{ open: @entangle('showModal') }">
        <x-forge-modal :title="__('ptah::ui.user_perm_modal_prefix') . ' ' . $bindingUserName" size="lg">
            <div class="ptah-c-mod_modal space-y-5">
                {{-- Roles atuais --}}
                <div>
                    <h3 class="text-sm font-semibold text-slate-700 mb-2">{{ __('ptah::ui.user_perm_assigned_roles') }}</h3>
                    @if ($assignedRoles)
                        <div class="space-y-1">
                            @foreach ($assignedRoles as $ar)
                                <div class="flex items-center justify-between px-3 py-2 rounded-md bg-slate-50 border border-slate-200">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium {{ $ar['role_master'] ? 'text-amber-600' : 'text-slate-800' }}">
                                            {{ $ar['role_master'] ? '👑 ' : '' }}{{ $ar['role_name'] }}
                                        </span>
                                        <span class="text-xs text-slate-400">·</span>
                                        <span class="text-xs text-slate-500">{{ $ar['company_name'] }}</span>
                                    </div>
                                    @if (!$ar['role_master'])
                                        <button wire:click="removeRole({{ $ar['id'] }})" class="text-red-400 hover:text-red-600 text-xs font-medium transition-colors">
                                            {{ __('ptah::ui.user_perm_remove_btn') }}
                                        </button>
                                    @else
                                        <span class="text-xs text-amber-500">{{ __('ptah::ui.user_perm_protected') }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-400 italic">{{ __('ptah::ui.user_perm_no_assigned') }}</p>
                    @endif
                </div>

                {{-- Adicionar novo --}}
                <div class="border-t border-slate-200 pt-4">
                    <h3 class="text-sm font-semibold text-slate-700 mb-3">{{ __('ptah::ui.user_perm_add_role') }}</h3>
                    <div class="grid grid-cols-2 gap-3">
                        <x-forge-select
                            :label="__('ptah::ui.user_perm_form_role')"
                            wire:model="newRoleId"
                            :options="$roles->map(fn($r)=>['value'=>$r->id,'label'=>($r->is_master?'👑 ':''). $r->name])->prepend(['value'=>0,'label'=>__('ptah::ui.select_placeholder')])->toArray()"
                        />
                        <x-forge-select
                            :label="__('ptah::ui.user_perm_company_label')"
                            wire:model="newCompanyId"
                            :options="$companies->map(fn($c)=>['value'=>$c->id,'label'=>$c->name])->prepend(['value'=>0,'label'=>__('ptah::ui.user_perm_global')])->toArray()"
                        />
                    </div>
                    <div class="mt-3">
                        <x-forge-button wire:click="addRole" color="primary" size="sm">{{ __('ptah::ui.user_perm_add_btn') }}</x-forge-button>
                    </div>
                </div>
            </div>
            <x-slot name="footer">
                <x-forge-button color="light" @click="open = false">{{ __('ptah::ui.user_perm_close_btn') }}</x-forge-button>
            </x-slot>
        </x-forge-modal>
    </div>
</div>


