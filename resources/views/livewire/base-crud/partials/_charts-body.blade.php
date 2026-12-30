{{-- What chartsHtml() answers: the charts with their numbers. `numbers` is of
     the x-data in _charts.blade.php, which also listens to the clicks. --}}
@php
    $tones = ['primary' => 'var(--ptah-primary-strong)', 'success' => 'var(--ptah-success-strong)', 'danger' => 'var(--ptah-danger-strong)', 'warn' => 'color-mix(in srgb, var(--color-warn, #f59e0b) 60%, var(--ptah-warn-strong))'];
    $size = static fn (float|int $value, float|int $max): float => $value > 0 ? max(2, round(100 * $value / max(1, $max), 1)) : 0;
    // The same drawing as linePoints() and chartSlices() of the React and Vue screens.
    $points = fn (array $bars, float|int $max): string => implode(' ', array_map(fn (array $bar, int $at): string => round(100 * ($at + 0.5) / count($bars), 2).','.round(100 - $size($bar['value'], $max), 2), $bars, array_keys($bars)));
    $slices = static function (array $bars): array {
        $sum = array_sum(array_map(static fn (array $bar) => max(0, $bar['value']), $bars));
        $named = count(array_filter($bars, static fn (array $bar): bool => empty($bar['others'])));
        $gap = count(array_filter($bars, static fn (array $bar): bool => $bar['value'] > 0)) > 1 ? 0.8 : 0;
        $start = 0;
        foreach ($bars as $at => $bar) {
            $part = $sum > 0 ? 100 * max(0, $bar['value']) / $sum : 0;
            $drawn = max($part - $gap, $part / 2);
            $bars[$at] += [
                'share' => $part > 0 && $part < 1 ? '<1%' : round($part).'%',
                'dash' => round($drawn, 2).' '.round(100 - $drawn, 2),
                'offset' => round(25 - $start, 2),
                'tint' => empty($bar['others']) ? 'color-mix(in srgb, var(--ptah-chart) '.round(100 - 60 * $at / max(1, $named - 1)).'%, var(--ptah-surface))' : 'var(--ptah-line-field)',
            ];
            $start += $part;
        }

        return $bars;
    };
@endphp
<div class="ptah-charts-head">
    @foreach ($charts as $chart)
        @if ($chart['selected'] !== null)
            @php $chip = $chart['label'].': '.$chart['selected']['label']; @endphp
            <button type="button" class="ptah-charts-chip" data-chart="{{ $chart['key'] }}" data-value="{{ $chart['selected']['value'] }}"
                aria-label="{{ __('ptah::ui.charts_clear', ['label' => $chip]) }}">
                <span>{{ $chip }}</span>
                <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        @endif
    @endforeach
    <button type="button" class="ptah-charts-numbers" x-on:click="numbers = ! numbers" x-bind:aria-pressed="numbers ? 'true' : 'false'">
        <span x-show="! numbers">{{ __('ptah::ui.charts_numbers') }}</span><span x-show="numbers" x-cloak>{{ __('ptah::ui.charts_bars') }}</span>
    </button>
</div>
<div class="ptah-charts-grid">
    @foreach ($charts as $i => $chart)
        @php
            $trend = $chart['type'] === 'trend';
            $bars = $chart['points'] ?? $chart['items'] ?? [];
            $on = $chart['selected']['value'] ?? null;
            $titleId = 'ptah-chart-'.$id.'-'.$i;
            $onAt = $on === null ? false : array_search($on, array_column($bars, 'filter'), true);
        @endphp
        <div class="ptah-chart {{ $trend ? 'ptah-chart-wide' : '' }}" role="group" aria-labelledby="{{ $titleId }}" style="--ptah-chart: {{ $tones[$chart['color']] }}">
            <div class="ptah-chart-head">
                <h3 id="{{ $titleId }}">{{ $chart['label'] }}</h3>
                @if ($chart['error'] === null)<strong>{{ $chart['display_total'] }}</strong>@endif
            </div>
            @if ($chart['error'] !== null)
                <p class="ptah-chart-error" role="alert">{{ $chart['error'] }}</p>
            @elseif ($on === null && array_filter(array_column($bars, 'value')) === [])
                <p class="ptah-chart-empty">{{ __('ptah::ui.charts_empty') }}</p>
            @else
                <div class="ptah-chart-table" x-show="numbers" x-cloak>
                    <table aria-labelledby="{{ $titleId }}">
                        <tbody>
                            @foreach ($bars as $bar)
                                <tr @if ($on !== null && $bar['filter'] === $on) aria-selected="true" @endif><th scope="row">{{ $bar['label'] }}</th><td>{{ $bar['display'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($trend)
                    @php $line = in_array($chart['style'], ['line', 'area'], true); @endphp
                    <div class="ptah-chart-time" x-show="! numbers">
                        @if ($line)
                            <div class="ptah-chart-plot" data-dots="{{ count($bars) <= 14 ? 'true' : 'false' }}">
                                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" data-faded="{{ $on === null ? 'false' : 'true' }}">
                                    @php $path = $points($bars, $chart['max']); $half = round(50 / count($bars), 2); @endphp
                                    @if ($chart['style'] === 'area')<polygon points="{{ $half }},100 {{ $path }} {{ 100 - $half }},100"/>@endif
                                    <polyline points="{{ $path }}"/>
                                </svg>
                        @endif
                        <div class="ptah-chart-bars">
                            @foreach ($bars as $at => $bar)
                                <button type="button" data-chart="{{ $chart['key'] }}" data-value="{{ $bar['filter'] }}"
                                    tabindex="{{ $at === ($onAt === false ? count($bars) - 1 : $onAt) ? 0 : -1 }}"
                                    aria-label="{{ $bar['label'] }}: {{ $bar['display'] }}" aria-pressed="{{ $bar['filter'] === $on ? 'true' : 'false' }}"
                                    data-faded="{{ $on !== null && $bar['filter'] !== $on ? 'true' : 'false' }}"><span style="height: {{ $size($bar['value'], $chart['max']) }}%"></span></button>
                            @endforeach
                        </div>
                        @if ($line)</div>@endif
                        <div class="ptah-chart-axis">
                            <span>{{ $bars[0]['label'] }}</span>
                            @php $read = $onAt === false ? '' : $bars[$onAt]['label'].': '.$bars[$onAt]['display']; @endphp
                            <span class="ptah-chart-read" data-on="{{ $read }}">{{ $read }}</span>
                            <span>{{ $bars[count($bars) - 1]['label'] }}</span>
                        </div>
                    </div>
                @else
                    @php $donut = $chart['style'] === 'donut'; @endphp
                    @if ($donut)
                        @php $bars = $slices($bars); @endphp
                        <div class="ptah-chart-donut" x-show="! numbers">
                            <svg viewBox="0 0 40 40" aria-hidden="true">
                                <circle class="ptah-chart-ring" cx="20" cy="20" r="15.9155"/>
                                @foreach ($bars as $bar)
                                    @if ($bar['value'] > 0)
                                        <circle cx="20" cy="20" r="15.9155" pathLength="100" stroke-dasharray="{{ $bar['dash'] }}" stroke-dashoffset="{{ $bar['offset'] }}" style="stroke: {{ $bar['tint'] }}"
                                            @if ($bar['filter'] !== null) data-chart="{{ $chart['key'] }}" data-value="{{ $bar['filter'] }}" data-pick="true" @endif
                                            data-faded="{{ $on !== null && $bar['filter'] !== $on ? 'true' : 'false' }}"><title>{{ $bar['label'] }}: {{ $bar['display'] }} ({{ $bar['share'] }})</title></circle>
                                    @endif
                                @endforeach
                            </svg>
                    @endif
                    <ul class="ptah-chart-rows" @unless ($donut) x-show="! numbers" @endunless>
                        @foreach ($bars as $bar)
                            @php $tag = $bar['filter'] === null ? 'div' : 'button'; @endphp
                            <li>
                                <{{ $tag }} class="ptah-chart-row {{ $bar['filter'] === null ? 'ptah-chart-row-others' : '' }}"
                                    @if ($bar['filter'] !== null) type="button" data-chart="{{ $chart['key'] }}" data-value="{{ $bar['filter'] }}" aria-pressed="{{ $bar['filter'] === $on ? 'true' : 'false' }}" @endif
                                    data-faded="{{ $on !== null && $bar['filter'] !== $on ? 'true' : 'false' }}">
                                    @if ($donut)
                                        <span class="ptah-chart-row-head"><i style="background: {{ $bar['tint'] }}"></i><span>{{ $bar['label'] }}</span><span>{{ $bar['display'] }}</span><small>{{ $bar['share'] }}</small></span>
                                    @else
                                        <span class="ptah-chart-row-head"><span>{{ $bar['label'] }}</span><span>{{ $bar['display'] }}</span></span>
                                        <span class="ptah-chart-track" aria-hidden="true"><span style="width: {{ $size($bar['value'], $chart['max']) }}%"></span></span>
                                    @endif
                                </{{ $tag }}>
                            </li>
                        @endforeach
                    </ul>
                    @if ($donut)</div>@endif
                @endif
            @endif
        </div>
    @endforeach
</div>
