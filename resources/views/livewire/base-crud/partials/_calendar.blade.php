{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- ── Calendário (HasCrudBoards) — a mesma listagem, por data ───────── --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
@php
    $cal = $this->calendarGrid();
    $calMonth = \Carbon\CarbonImmutable::createFromFormat('!Y-m', $cal['month'])->locale(app()->getLocale());
    $weekdays = explode(',', __('ptah::ui.calendar_weekdays'));
@endphp
<div class="rounded-md border border-(--ptah-line-strong)" style="background: var(--ptah-surface)">
    <header class="flex items-center justify-between gap-2 px-3 py-2 border-b" style="border-color: var(--ptah-line); background: var(--ptah-panel)">
        <x-forge-button wire:click="calendarShift(-1)" color="dark" flat size="sm" :aria-label="__('ptah::ui.calendar_prev')" :title="__('ptah::ui.calendar_prev')"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.25" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg></x-forge-button>
        <div class="flex items-center gap-2">
            {{-- Only the first letter (1.68.0): `capitalize` made "Dezembro De 2026". --}}
            <h3 class="text-sm font-semibold first-letter:uppercase" style="color: var(--ptah-text-strong)">{{ $calMonth->translatedFormat('F Y') }}</h3>
            <x-forge-button wire:click="$set('calendarMonth', '')" color="dark" flat size="sm">{{ __('ptah::ui.calendar_today') }}</x-forge-button>
        </div>
        <x-forge-button wire:click="calendarShift(1)" color="dark" flat size="sm" :aria-label="__('ptah::ui.calendar_next')" :title="__('ptah::ui.calendar_next')"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.25" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></x-forge-button>
    </header>

    @if ($cal['empty'])
        <div class="flex flex-wrap items-center gap-2 px-3 pt-2 text-xs ptah-c-muted" role="status" data-ptah-calendar-empty>
            <span>{{ __('ptah::ui.calendar_empty_month') }}</span>
            @if ($cal['nearest'])
                <button type="button" wire:click="calendarGoTo('{{ $cal['nearest'] }}')" class="font-semibold underline underline-offset-2" style="color: var(--ptah-primary)">
                    {{ __('ptah::ui.calendar_go_nearest', ['month' => \Carbon\CarbonImmutable::createFromFormat('!Y-m', $cal['nearest'])->locale(app()->getLocale())->translatedFormat('F Y')]) }}
                </button>
            @endif
        </div>
    @endif

    @if ($cal['overflow'])
        <div class="px-3 pt-2"><x-forge-alert color="warn">{{ __('ptah::ui.calendar_overflow') }}</x-forge-alert></div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full table-fixed text-sm min-w-[640px]">
            <thead>
                <tr>
                    @foreach ($weekdays as $wd)
                        <th scope="col" class="px-2 py-1.5 text-xs font-semibold text-left ptah-c-muted">{{ $wd }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($cal['weeks'] as $week)
                    <tr>
                        @foreach ($week as $day)
                            <td wire:key="cal-{{ $day['date'] }}" class="align-top h-24 p-1 border-t"
                                style="border-color: var(--ptah-line); {{ $day['in_month'] ? '' : 'background: var(--ptah-surface-sunken)' }}">
                                <div class="text-xs tabular-nums mb-1 {{ $day['in_month'] ? '' : 'ptah-c-muted' }}"
                                    @if ($day['today']) style="color: var(--ptah-primary); font-weight: 700" aria-current="date" @endif>
                                    {{ $day['day'] }}
                                </div>
                                <ul class="space-y-0.5">
                                    @foreach (array_slice($day['items'], 0, 4) as $item)
                                        <li>
                                            <button type="button" wire:click="openEdit({{ json_encode($item['id']) }})"
                                                class="block w-full truncate rounded px-1 text-left text-xs hover:underline focus:outline-none focus-visible:underline"
                                                style="background: var(--ptah-primary-soft); color: var(--ptah-primary-strong)"
                                                title="{{ $item['title'] }}{{ $item['subtitle'] !== '' ? ' — '.$item['subtitle'] : '' }}">
                                                {{ $item['title'] }}
                                            </button>
                                        </li>
                                    @endforeach
                                    @if (count($day['items']) > 4)
                                        <li class="text-xs ptah-c-muted">+{{ count($day['items']) - 4 }}</li>
                                    @endif
                                </ul>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
