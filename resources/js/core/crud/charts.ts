/**
 * The charts over the listing (`charts` in the config), over
 * `GET /crud/{screen}/charts`. They count the records of the listing. A click
 * on a bar filters the listing and the other charts; a second click takes the
 * filter off. The server answers them apart, after the records.
 */
import type { ListingChart, ListState } from '../types';

/** What a chart draws, whichever its type: one bar per point or group. */
export interface ChartBar {
    label: string;
    display: string;
    value: number;
    /** What a click filters by; null: this bar is no filter ("Others"). */
    filter: string | null;
    others: boolean;
}

export function chartBars(chart: ListingChart): ChartBar[] {
    return (chart.type === 'trend' ? (chart.points ?? []) : (chart.items ?? [])).map((bar) => ({
        label: bar.label,
        display: bar.display,
        value: Number(bar.value) || 0,
        filter: bar.filter ?? null,
        others: 'others' in bar && bar.others === true,
    }));
}

/** The height or width of a bar, in % of the highest. A small value is still seen; a negative one is not drawn. */
export function barSize(value: number, max: unknown): number {
    const top = Math.max(1, Number(max) || 1);

    return value > 0 ? Math.max(2, Math.round((1000 * value) / top) / 10) : 0;
}

/** The value a chart filters by now, or null. */
export const chartFilter = (list: Pick<ListState, 'charts'>, key: string): string | null => list.charts?.[key] ?? null;

export const hasChartFilters = (list: Pick<ListState, 'charts'>): boolean => Object.keys(list.charts ?? {}).length > 0;

/** The bar the arrows move to in a chart, or null when the key is another. */
export function barAt(key: string, index: number, count: number): number | null {
    const to = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: count - 1 }[key];

    return to === undefined ? null : Math.min(Math.max(to, 0), count - 1);
}

/** The charts with a filter on, for the line that takes each off. */
export function chartChips(charts: ListingChart[], list: Pick<ListState, 'charts'>): { key: string; text: string }[] {
    return charts.flatMap((chart) => {
        const value = chartFilter(list, chart.key);
        if (value === null) {
            return [];
        }
        // Between the click and the answer, the name is the one of the bar.
        const label = chartBars(chart).find((bar) => bar.filter === value)?.label ?? chart.selected?.label ?? '';

        return [{ key: chart.key, text: label === '' ? chart.label : `${chart.label}: ${label}` }];
    });
}

/** The dark amber of the texts reads as brown in a bar: a bar takes a lighter one. Undefined: the colour of the widgets. */
export const chartColor = (color?: string): string | undefined => (color === 'warn' ? 'color-mix(in srgb, var(--color-warn, #f59e0b) 60%, var(--ptah-warn-strong))' : undefined);

/** The points of a line, each over the middle of its bar, in a box of 100 by 100. */
export const linePoints = (bars: ChartBar[], max: unknown): string => bars.map((bar, index) => `${round((100 * (index + 0.5)) / bars.length)},${round(100 - barSize(bar.value, max))}`).join(' ');

/** The same line, closed on the base: what an area fills. */
export function areaPoints(bars: ChartBar[], max: unknown): string {
    const half = round(50 / bars.length);

    return `${half},100 ${linePoints(bars, max)} ${round(100 - half)},100`;
}

/** A slice of a donut: `dash` and `offset` are of a circle with 100 of length. */
export interface ChartSlice {
    bar: ChartBar;
    /** Its part of the whole, as text. */
    share: string;
    dash: string;
    offset: number;
    color: string;
}

/** From the colour of the chart to a lighter one, in the order of the bars; "Others" is grey. A negative value has no slice. */
export function chartSlices(bars: ChartBar[]): ChartSlice[] {
    const sum = bars.reduce((total, bar) => total + Math.max(0, bar.value), 0);
    const named = bars.filter((bar) => !bar.others).length;
    const gap = bars.filter((bar) => bar.value > 0).length > 1 ? 0.8 : 0;
    let start = 0;

    return bars.map((bar, index) => {
        const size = sum > 0 ? (100 * Math.max(0, bar.value)) / sum : 0;
        const drawn = Math.max(size - gap, size / 2);
        const slice = {
            bar,
            share: size > 0 && size < 1 ? '<1%' : `${Math.round(size)}%`,
            dash: `${round(drawn)} ${round(100 - drawn)}`,
            offset: round(25 - start),
            color: bar.others ? 'var(--pc-line-field)' : `color-mix(in srgb, var(--pc-chart) ${Math.round(100 - (60 * index) / Math.max(1, named - 1))}%, var(--pc-bg))`,
        };
        start += size;

        return slice;
    });
}

function round(value: number): number {
    return Math.round(value * 100) / 100;
}
