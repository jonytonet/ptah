{{-- ── Linha de subtotal de um grupo (quebra) ───────────────────────────
     Espera no escopo: $visibleCols, $effectivePerms, $breakSums, $breakCount, $totAggs,
     $crudConfig. Alinha os valores às mesmas colunas do totalizador. --}}
<tr class="ptah-c-break_subtotal" wire:key="break-subtotal-{{ md5(json_encode($breakSums)) }}-{{ $breakCount }}-{{ $loop->index ?? 'end' }}">
    @if (!empty($masterDetails))
        <td class="ptah-no-print"></td>
    @endif
    @if ($canSelectRows)
        <td class="ptah-no-print"></td>
    @endif
    @foreach ($visibleCols as $stCol)
        @if (($stCol['colsTipo'] ?? '') !== 'action')
            @php
                $stField = $stCol['colsNomeFisico'] ?? '';
                $stVal   = $breakSums[$stField] ?? null;
                // A count is never money (1.66.1), as in the grand total.
                $stMoney = (($totAggs ?? [])[$stField] ?? 'sum') !== 'count';
            @endphp
            <td class="px-3 py-2 text-xs font-semibold whitespace-nowrap {{ $stCol['colsAlign'] ?? 'text-start' }}">
                @if ($loop->first && $stVal === null)
                    <span class="opacity-60">{{ __('ptah::ui.break_subtotal', ['n' => $breakCount]) }}</span>
                @elseif ($stVal !== null)
                    @if ($stMoney && ($stCol['colsRenderer'] ?? '') === 'money')
                        {{ $this->renderMoney($stCol, (float) $stVal) }}
                    @elseif ($stMoney && ($stCol['colsHelper'] ?? '') === 'currencyFormat')
                        {{ __('ptah::ui.currency_prefix') }}{{ number_format($stVal, 2, __('ptah::ui.number_dec_point'), __('ptah::ui.number_thousands')) }}
                    @else
                        {{ rtrim(rtrim(number_format($stVal, 2, __('ptah::ui.number_dec_point'), __('ptah::ui.number_thousands')), '0'), __('ptah::ui.number_dec_point')) }}
                    @endif
                @endif
            </td>
        @endif
    @endforeach
    @foreach (($raMerged ?? false) ? [] : $visibleCols as $stCol)
        @if (($stCol['colsTipo'] ?? '') === 'action')
            <td></td>
        @endif
    @endforeach
    @if ($raShowCol ?? ($effectivePerms['canUpdate'] || $effectivePerms['canDelete'] || ($effectivePerms['canCreate'] && ! $showTrashed)))
        <td class="ptah-no-print"></td>
    @endif
</tr>
