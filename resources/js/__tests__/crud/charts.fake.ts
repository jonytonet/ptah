import { PtahApi } from '../../core/api';
import type { ListingChart } from '../../core/types';
import { fakeApi, schema } from '../fake-api';

const definitions: Pick<ListingChart, 'key' | 'type' | 'style' | 'label'>[] = [
    { key: 'month', type: 'trend' as const, label: 'Revenue' },
    { key: 'status', type: 'breakdown' as const, label: 'By status' },
];

const answer = (selected: Record<string, string>, styles: ChartsFake['styles']): ListingChart[] => {
    const month = selected.month ? { value: selected.month, label: selected.month === '=2026-02-01' ? '02/2026' : '01/2026' } : null;
    const status = selected.status ? { value: selected.status, label: selected.status === '=active' ? 'Active' : 'Archived' } : null;

    return [
        {
            ...definitions[0],
            style: styles?.[0],
            color: 'primary',
            error: null,
            total: 540,
            display_total: 'R$ 540,00',
            max: 500,
            group: 'month',
            points: [
                { date: '2026-01-01', label: '01/2026', count: 1, value: 500, display: 'R$ 500,00', filter: '=2026-01-01' },
                { date: '2026-02-01', label: '02/2026', count: 2, value: 40, display: 'R$ 40,00', filter: '=2026-02-01' },
            ],
            selected: month,
        },
        {
            ...definitions[1],
            style: styles?.[1],
            color: 'success',
            error: null,
            total: 3,
            display_total: '3',
            max: 2,
            items: [
                { label: 'Active', value: 2, display: '2', filter: '=active' },
                { label: 'Archived', value: 1, display: '1', filter: '=archived' },
                { label: 'Others', value: 1, display: '1', filter: null, others: true },
            ],
            selected: status,
        },
    ];
};

export interface ChartsFake {
    hidden?: boolean;
    without?: boolean;
    /** How the two are drawn; without it, the answer of a server that knows only bars. */
    styles?: [ListingChart['style'], ListingChart['style']];
    fails?: boolean;
    /** Holds the answer of the charts until it resolves. */
    wait?: Promise<void>;
}

/** The server of fake-api.ts, with two charts over the listing. */
export function chartsApi(options: ChartsFake = {}) {
    const base = fakeApi();
    const calls: { method: string; path: string; charts: Record<string, string>; body: unknown }[] = [];
    let hidden = options.hidden ?? false;
    const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

    const api = new PtahApi({
        fetch: async (input, init = {}) => {
            const url = new URL(String(input), 'http://localhost');
            const path = url.pathname.replace('/ptah/api', '');
            const method = (init.method ?? 'GET').toUpperCase();
            const charts: Record<string, string> = {};
            url.searchParams.forEach((value, key) => {
                const name = /^charts\[(.+)\]$/.exec(key)?.[1];
                if (name) {
                    charts[name] = value;
                }
            });
            const body = typeof init.body === 'string' ? JSON.parse(init.body) : null;
            calls.push({ method, path, charts, body });

            if (path === '/crud/items/charts') {
                await options.wait;

                return options.fails ? json({ message: 'Server Error' }, 500) : json({ data: answer(charts, options.styles) });
            }
            const preferences = () => ({ ...schema.preferences, charts_hidden: hidden });
            if (path === '/crud/items/preferences' && method === 'PUT') {
                hidden = body?.charts_hidden ?? hidden;

                return json(preferences());
            }
            const response = await (base.api as unknown as { doFetch: typeof fetch }).doFetch(input, init);
            if (path === '/crud/items/schema') {
                return json({ ...(await response.json()), preferences: preferences(), ...(options.without ? {} : { charts: definitions }) });
            }
            if (path === '/crud/items' && method === 'GET' && !options.without) {
                const listing = await response.json();

                return json({ ...listing, state: { ...listing.state, charts: Object.keys(charts).length > 0 ? charts : [] } });
            }

            return response;
        },
    });
    const asked = (path: string) => calls.filter((call) => call.method === 'GET' && call.path === path).map((call) => call.charts);

    return { api, calls, lists: () => asked('/crud/items'), charts: () => asked('/crud/items/charts') };
}
