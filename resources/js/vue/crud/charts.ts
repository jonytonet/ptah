/**
 * The charts over the listing (_charts.blade.php): a click on a bar filters
 * the records and the other charts, a second click takes the filter off.
 * Mirrors react/crud/charts.tsx.
 */
import { defineComponent, h, ref } from 'vue';
import type { PropType, VNode } from 'vue';
import type { CrudController, CrudState, ListingChart } from '../../core';
import { areaPoints, barAt, barSize, chartBars, chartChips, chartColor, chartFilter, chartSlices, linePoints } from '../../core/crud/charts';
import type { ChartBar } from '../../core/crud/charts';
import { fillWords } from '../../core/crud/screen';
import type { ScreenWords } from '../../core/crud/screen';
import { tone } from '../dashboard';
import { Icon } from '../icons';

const shared = {
    crud: { type: Object as PropType<CrudController>, required: true as const },
    state: { type: Object as PropType<CrudState>, required: true as const },
    w: { type: Object as PropType<ScreenWords>, required: true as const },
};

/** The button of the toolbar that shows or hides them. */
export const PtahCrudChartsButton = defineComponent({
    name: 'PtahCrudChartsButton',
    props: shared,
    setup(props) {
        return () => {
            const { crud, state, w } = props;
            if ((state.schema?.charts?.length ?? 0) === 0) {
                return null;
            }
            const shown = crud.chartsShown;

            return h(
                'button',
                { type: 'button', class: ['pc-tbtn pc-tb-secondary', { 'pc-tbtn--on': shown }], title: w.charts, 'aria-label': w.charts, 'aria-pressed': shown, onClick: () => void crud.setChartsHidden(shown) },
                [h(Icon, { name: 'charts' }), h('span', { class: 'pc-tbtn-label' }, w.charts)],
            );
        };
    },
});

/** The bars over the time. One stop of Tab, and the arrows move between them. */
const Trend = defineComponent({
    name: 'PtahCrudTrend',
    props: {
        chart: { type: Object as PropType<ListingChart>, required: true as const },
        bars: { type: Array as PropType<ChartBar[]>, required: true as const },
        selected: { type: String as PropType<string | null>, default: null },
    },
    emits: ['pick'],
    setup(props, { emit }) {
        const at = ref<number | null>(null);

        return () => {
            const { bars, chart, selected } = props;
            const on = bars.findIndex((bar) => bar.filter === selected);
            const stop = Math.min(at.value ?? (on >= 0 ? on : bars.length - 1), bars.length - 1);
            const read = at.value ?? (on >= 0 ? on : null);

            const columns = h(
                    'div',
                    { class: 'pc-chart-bars', onMouseleave: () => (at.value = null) },
                    bars.map((bar, index) =>
                        h(
                            'button',
                            {
                                key: index,
                                type: 'button',
                                tabindex: index === stop ? 0 : -1,
                                'aria-label': `${bar.label}: ${bar.display}`,
                                'aria-pressed': bar.filter !== null && bar.filter === selected,
                                'data-faded': selected !== null && bar.filter !== selected,
                                onMouseenter: () => (at.value = index),
                                onFocus: () => (at.value = index),
                                onBlur: () => (at.value = null),
                                onClick: () => emit('pick', bar),
                                onKeydown: (event: KeyboardEvent) => {
                                    const next = barAt(event.key, index, bars.length);
                                    if (next !== null) {
                                        event.preventDefault();
                                        ((event.currentTarget as HTMLElement).parentElement?.children[next] as HTMLElement | undefined)?.focus();
                                    }
                                },
                            },
                            [h('span', { style: { height: `${barSize(bar.value, chart.max)}%` } })],
                        ),
                    ),
                );

            return [
                chart.style === 'line' || chart.style === 'area'
                    ? h('div', { class: 'pc-chart-plot', 'data-dots': bars.length <= 14 }, [
                          h('svg', { viewBox: '0 0 100 100', preserveAspectRatio: 'none', 'aria-hidden': 'true', 'data-faded': selected !== null }, [
                              chart.style === 'area' ? h('polygon', { points: areaPoints(bars, chart.max) }) : null,
                              h('polyline', { points: linePoints(bars, chart.max) }),
                          ]),
                          columns,
                      ])
                    : columns,
                h('div', { class: 'pc-chart-axis' }, [
                    h('span', bars[0]?.label),
                    read !== null && bars[read] ? h('span', { class: 'pc-chart-read' }, [`${bars[read].label}: `, h('b', bars[read].display)]) : null,
                    h('span', bars[bars.length - 1]?.label),
                ]),
            ];
        };
    },
});

export const PtahCrudCharts = defineComponent({
    name: 'PtahCrudCharts',
    props: shared,
    setup(props) {
        const numbers = ref(false);

        const track = (bar: ChartBar, chart: ListingChart): VNode[] => [
            h('span', { class: 'pc-chart-row-head' }, [h('span', bar.label), h('span', bar.display)]),
            h('span', { class: 'pc-chart-track', 'aria-hidden': 'true' }, [h('span', { style: { width: `${barSize(bar.value, chart.max)}%` } })]),
        ];

        const row = (bar: ChartBar, selected: string | null, pick: (bar: ChartBar) => void, body: VNode[]): VNode => {
            return bar.filter === null
                ? h('div', { class: 'pc-chart-row pc-chart-row--others', 'data-faded': selected !== null }, body)
                : h('button', { type: 'button', class: 'pc-chart-row', 'aria-pressed': bar.filter === selected, 'data-faded': selected !== null && bar.filter !== selected, onClick: () => pick(bar) }, body);
        };

        /** The parts of the whole. The mouse may use the slices; the keyboard and a screen reader use the list. */
        const donut = (bars: ChartBar[], selected: string | null, pick: (bar: ChartBar) => void): VNode => {
            const slices = chartSlices(bars);

            return h('div', { class: 'pc-chart-donut' }, [
                h('svg', { viewBox: '0 0 40 40', 'aria-hidden': 'true' }, [
                    h('circle', { class: 'pc-chart-ring', cx: 20, cy: 20, r: 15.9155 }),
                    slices.map(({ bar, share, dash, offset, color }, at) =>
                        bar.value > 0
                            ? h(
                                  'circle',
                                  { key: at, cx: 20, cy: 20, r: 15.9155, pathLength: 100, 'stroke-dasharray': dash, 'stroke-dashoffset': offset, style: { stroke: color }, 'data-pick': bar.filter !== null, 'data-faded': selected !== null && bar.filter !== selected, onClick: () => pick(bar) },
                                  [h('title', `${bar.label}: ${bar.display} (${share})`)],
                              )
                            : null,
                    ),
                ]),
                h(
                    'ul',
                    { class: 'pc-chart-rows' },
                    slices.map(({ bar, share, color }, at) => h('li', { key: at }, [row(bar, selected, pick, [h('span', { class: 'pc-chart-row-head' }, [h('i', { style: { background: color } }), h('span', bar.label), h('span', bar.display), h('small', share)])])])),
                ),
            ]);
        };

        const card = (chart: ListingChart, index: number): VNode => {
            const { crud, state, w } = props;
            const title = `pc-chart-${crud.screen.replace(/\W/g, '-')}-${index}`;
            const loading = state.charts === null;
            const selected = chartFilter(state.list, chart.key);
            const bars = chartBars(chart);
            const trend = chart.type === 'trend';
            const pick = (bar: ChartBar) => bar.filter !== null && void crud.selectChart(chart.key, bar.filter);

            const body = () => {
                if (chart.error) {
                    return h('p', { class: 'pc-chart-error', role: 'alert' }, chart.error);
                }
                if (loading) {
                    return h('div', { class: 'pc-chart-wait pc-skeleton', 'aria-hidden': 'true' }, [h('span', { class: 'pc-skeleton-bar' })]);
                }
                if (selected === null && bars.every((bar) => bar.value === 0)) {
                    return h('p', { class: 'pc-chart-empty' }, w.chartsEmpty);
                }
                if (numbers.value) {
                    return h('div', { class: 'pc-chart-table' }, [
                        h('table', { 'aria-labelledby': title }, [
                            h(
                                'tbody',
                                bars.map((bar, at) => h('tr', { key: at, 'aria-selected': selected !== null && bar.filter === selected }, [h('th', { scope: 'row' }, bar.label), h('td', bar.display)])),
                            ),
                        ]),
                    ]);
                }

                return trend
                    ? h(Trend, { chart, bars, selected, onPick: pick })
                    : chart.style === 'donut'
                      ? donut(bars, selected, pick)
                      : h(
                          'ul',
                          { class: 'pc-chart-rows' },
                          bars.map((bar, at) => h('li', { key: at }, [row(bar, selected, pick, track(bar, chart))])),
                      );
            };

            return h('div', { key: chart.key, class: ['pc-chart', { 'pc-chart--wide': trend }], role: 'group', 'aria-labelledby': title, style: { '--pc-chart': chartColor(chart.color) ?? tone(chart.color ?? '') } }, [
                h('div', { class: 'pc-chart-head' }, [h('h3', { id: title }, chart.label), !loading && !chart.error ? h('strong', chart.display_total) : null]),
                body(),
            ]);
        };

        return () => {
            const { crud, state, w } = props;
            if (!crud.chartsShown) {
                return null;
            }
            // Their shape at once, so that the records do not move when the numbers arrive.
            const charts: ListingChart[] = state.charts ?? (state.schema?.charts ?? []);

            return h('section', { class: 'pc-charts', 'aria-label': w.charts, 'aria-busy': state.charts === null }, [
                h('div', { class: 'pc-charts-head' }, [
                    ...chartChips(charts, state.list).map((chip) =>
                        h(
                            'button',
                            { key: chip.key, type: 'button', class: 'pc-charts-chip', 'aria-label': fillWords(w.chartsClear, { label: chip.text }), onClick: () => void crud.selectChart(chip.key, chartFilter(state.list, chip.key) ?? '') },
                            [h('span', chip.text), h(Icon, { name: 'x', size: 12, strokeWidth: 2.5 })],
                        ),
                    ),
                    h('button', { type: 'button', class: 'pc-charts-numbers', 'aria-pressed': numbers.value, onClick: () => (numbers.value = !numbers.value) }, numbers.value ? w.chartsBars : w.chartsNumbers),
                ]),
                h('div', { class: 'pc-charts-grid' }, charts.map(card)),
            ]);
        };
    },
});
