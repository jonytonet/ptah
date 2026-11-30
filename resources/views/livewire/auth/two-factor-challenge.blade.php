{{-- resources/views/livewire/auth/two-factor-challenge.blade.php --}}
<div class="w-full">

    <div class="text-center mb-6">
        <h2 class="text-xl font-semibold ptah-c-section_ttl">{{ __('ptah::ui.two_fa_page_title') }}</h2>
        <p class="text-sm ptah-c-phdr_sub mt-1">
            @if ($usingRecovery)
                {{ __('ptah::ui.two_fa_recovery_subtitle') }}
            @elseif ($method === 'email')
                {{ __('ptah::ui.two_fa_email_subtitle') }}
            @else
                {{ __('ptah::ui.two_fa_totp_subtitle') }}
            @endif
        </p>
    </div>

    {{-- O aviso do proprio login (1.64.0): codigo enviado, ou nao foi possivel enviar. --}}
    @if ($notice !== '' && ! session('code_sent'))
        <x-forge-alert :type="$noticeOk ? 'success' : 'warning'" class="mb-4">{{ $notice }}</x-forge-alert>
    @endif

    @if (session('code_sent'))
        <x-forge-alert type="success" class="mb-4">{{ session('code_sent') }}</x-forge-alert>
    @endif

    @if ($errorMsg)
        <x-forge-alert type="danger" class="mb-4">{{ $errorMsg }}</x-forge-alert>
    @endif

    <form wire:submit="verify" class="space-y-5">
        <x-forge-input
            :name="$usingRecovery ? 'recovery_code' : 'code'"
            :type="$usingRecovery ? 'text' : 'text'"
            :label="$usingRecovery ? __('ptah::ui.two_fa_recovery_code_label') : __('ptah::ui.two_fa_verification_label')"
            wire:model="code"
            :error="$errors->first('code')"
            required
            autofocus
        />

        <x-forge-button type="submit" color="primary" class="w-full" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('ptah::ui.two_fa_verify_btn') }}</span>
            <span wire:loading class="flex items-center justify-center gap-2">
                <x-forge-spinner size="sm" /> {{ __('ptah::ui.two_fa_verifying') }}
            </span>
        </x-forge-button>
    </form>

    <div class="mt-5 flex flex-col items-center gap-2 text-sm">
        <button
            type="button"
            wire:click="$set('usingRecovery', {{ $usingRecovery ? 'false' : 'true' }})"
            class="text-primary hover:underline font-medium"
        >
            @if ($usingRecovery)
                {{ $method === 'email' ? __('ptah::ui.two_fa_use_email_code') : __('ptah::ui.two_fa_use_authenticator') }}
            @else
                {{ __('ptah::ui.two_fa_use_recovery_code') }}
            @endif
        </button>

        {{-- So para quem usa e-mail (1.64.0): quem usa o aplicativo recebia um codigo
             por e-mail que esta tela recusava (ela confere o do aplicativo). --}}
        @if ($method === 'email')
            <button
                type="button"
                wire:click="sendEmailCode"
                class="ptah-c-muted_link hover:underline"
            >
                {{ __('ptah::ui.two_fa_resend_email') }}
            </button>
        @endif

        <a href="{{ route('ptah.auth.login') }}" class="ptah-c-muted_link hover:underline">
                {{ __('ptah::ui.two_fa_back_login') }}
        </a>
    </div>
</div>
