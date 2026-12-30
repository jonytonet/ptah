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
