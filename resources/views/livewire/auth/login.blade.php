{{-- resources/views/livewire/auth/login.blade.php --}}
<div class="w-full">

    <div class="text-center mb-6">
        <h2 class="text-xl font-semibold ptah-c-section_ttl">{{ __('ptah::ui.login_title') }}</h2>
        <p class="text-sm ptah-c-phdr_sub mt-1">{{ __('ptah::ui.login_subtitle') }}</p>
    </div>

    {{-- Status message (após reset de senha) --}}
    @if (session('status'))
        <x-forge-alert type="success" class="mb-4">{{ session('status') }}</x-forge-alert>
    @endif

    {{-- Error --}}
    @if ($errorMessage)
        <x-forge-alert type="danger" class="mb-4">{{ $errorMessage }}</x-forge-alert>
    @endif

    {{-- Formulário --}}
    <form wire:submit="login" class="space-y-5">
        <x-forge-input
            name="email"
            type="email"
            :label="__('ptah::ui.users_field_email')"
            wire:model="email"
            :error="$errors->first('email')"
            required
            autofocus
        />

        <x-forge-input
            name="password"
            type="password"
            :label="__('ptah::ui.login_password')"
            wire:model="password"
            :error="$errors->first('password')"
            required
        />

        <div class="flex items-center justify-between text-sm">
            @if (config('ptah.auth.remember_me', true))
            <label class="flex items-center gap-2 cursor-pointer ptah-c-form_lbl">
                <input type="checkbox" wire:model="remember" class="rounded ptah-c-form_border text-primary focus:ring-primary/30">
                {{ __('ptah::ui.login_remember_me') }}
            </label>
            @endif
            <a href="{{ route('ptah.auth.forgot-password') }}" class="ml-auto text-primary hover:underline font-medium">
                {{ __('ptah::ui.login_forgot') }}
            </a>
        </div>

        <x-forge-button type="submit" color="primary" class="w-full" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('ptah::ui.login_btn') }}</span>
            <span wire:loading class="flex items-center justify-center gap-2">
                <x-forge-spinner size="sm" /> {{ __('ptah::ui.login_btn_loading') }}
            </span>
        </x-forge-button>
    </form>
</div>
