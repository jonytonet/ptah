import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/vue';
import { afterEach, describe, expect, it } from 'vitest';
import PtahCrud from '../../vue/PtahCrud.vue';
import { chartsApi } from './charts.fake';
import type { ChartsFake } from './charts.fake';

const mount = async (options: ChartsFake = {}) => {
    const fake = chartsApi(options);
    render(PtahCrud, { props: { screen: 'items', api: fake.api, locale: 'en', toastMs: 0 } });
    await screen.findByText('Gama');

    return fake;
};

const button = (name: string | RegExp) => screen.getByRole('button', { name });
const chart = (name: string) => screen.getByRole('group', { name });

afterEach(cleanup);

describe('Charts over the listing (Vue)', () => {
    it('shows each chart with its total and its bars', async () => {
        await mount();
        await screen.findByText('R$ 540,00');

        expect(within(chart('Revenue')).getAllByRole('button').map((bar) => bar.getAttribute('aria-label'))).toEqual(['01/2026: R$ 500,00', '02/2026: R$ 40,00']);
        // "Others" is not a filter, so it is no button.
        expect(within(chart('By status')).getAllByRole('button').map((bar) => bar.textContent)).toEqual(['Active2', 'Archived1']);
        expect(within(chart('By status')).getByText('Others')).toBeTruthy();
    });

    it('shows the records before the charts', async () => {
        let arrive = () => {};
        const { charts } = await mount({ wait: new Promise((resolve) => (arrive = resolve)) });

        expect(chart('Revenue').textContent).toBe('Revenue');
        expect(charts()).toEqual([{}]);
        arrive();
        await screen.findByText('R$ 540,00');
    });

    it('a click filters the records and the charts, and another takes the filter off', async () => {
        const { lists, charts } = await mount();
        await screen.findByText('R$ 540,00');
        fireEvent.click(button(/^Active/));

        await waitFor(() => expect(charts()).toEqual([{}, { status: '=active' }]));
        expect(lists()).toEqual([{}, { status: '=active' }]);
        expect(button(/^Active/).getAttribute('aria-pressed')).toBe('true');
        expect(button(/^Archived/).getAttribute('data-faded')).toBe('true');

        // The two together, and then each taken off: by its bar, and by the line over the charts.
        fireEvent.click(button('02/2026: R$ 40,00'));
        await waitFor(() => expect(charts().at(-1)).toEqual({ status: '=active', month: '=2026-02-01' }));
        fireEvent.click(button(/^Active/));
        await waitFor(() => expect(charts().at(-1)).toEqual({ month: '=2026-02-01' }));
        fireEvent.click(button('Remove the filter Revenue: 02/2026'));
        await waitFor(() => expect(charts().at(-1)).toEqual({}));
        expect(lists().at(-1)).toEqual({});
    });

    it('"Clear filters" takes them off too', async () => {
        const { lists } = await mount();
        await screen.findByText('R$ 540,00');
        expect(screen.queryByRole('button', { name: 'Clear filters' })).toBeNull();
        fireEvent.click(button(/^Active/));
        fireEvent.click((await screen.findAllByRole('button', { name: 'Clear filters' }))[0]);

        await waitFor(() => expect(lists().at(-1)).toEqual({}));
        expect(lists().length).toBeGreaterThan(2);
    });

    it('another order keeps the charts, and a search asks for them', async () => {
        const { lists, charts } = await mount();
        await screen.findByText('R$ 540,00');
        fireEvent.click(screen.getByText('Nome'));
        await waitFor(() => expect(lists().length).toBe(2));
        expect(charts().length).toBe(1);

        await fireEvent.input(screen.getByRole('searchbox'), { target: { value: 'alfa' } });
        await waitFor(() => expect(charts().length).toBe(2));
    });

    it('the button hides them, keeps the choice, and drops their filter', async () => {
        const { calls, lists, charts } = await mount();
        await screen.findByText('R$ 540,00');
        fireEvent.click(button(/^Active/));
        await waitFor(() => expect(charts().length).toBe(2));
        fireEvent.click(button('Charts'));

        await waitFor(() => expect(screen.queryByRole('group', { name: 'Revenue' })).toBeNull());
        await waitFor(() => expect(calls.find((call) => call.method === 'PUT')?.body).toEqual({ charts_hidden: true }));
        await waitFor(() => expect(lists().at(-1)).toEqual({}));
        expect(charts().length).toBe(2);

        fireEvent.click(button('Charts'));
        await screen.findByRole('group', { name: 'Revenue' });
        await waitFor(() => expect(charts().length).toBe(3));
    });

    it('does not ask for charts that are hidden', async () => {
        const { charts } = await mount({ hidden: true });

        expect(screen.queryByRole('group', { name: 'Revenue' })).toBeNull();
        expect(button('Charts').getAttribute('aria-pressed')).toBe('false');
        expect(charts()).toEqual([]);
    });

    it('"See numbers" shows the same as text', async () => {
        await mount();
        await screen.findByText('R$ 540,00');
        fireEvent.click(button('See numbers'));

        const table = await screen.findByRole('table', { name: 'By status' });
        expect(within(table).getAllByRole('row').map((row) => row.textContent)).toEqual(['Active2', 'Archived1', 'Others1']);
        fireEvent.click(button('See charts'));
        await waitFor(() => expect(screen.queryByRole('table', { name: 'By status' })).toBeNull());
    });

    it('the arrows move between the bars of the time', async () => {
        await mount();
        await screen.findByText('R$ 540,00');
        const [first, last] = within(chart('Revenue')).getAllByRole('button');
        expect([first.tabIndex, last.tabIndex]).toEqual([-1, 0]);
        last.focus();
        await fireEvent.keyDown(last, { key: 'ArrowLeft' });

        expect(document.activeElement).toBe(first);
        await waitFor(() => expect(chart('Revenue').querySelector('.pc-chart-read')?.textContent).toBe('01/2026: R$ 500,00'));
    });

    it('a line, an area, and a donut keep the buttons of the bars', async () => {
        const { charts } = await mount({ styles: ['area', 'donut'] });
        await screen.findByText('R$ 540,00');

        expect(chart('Revenue').querySelector('polyline')?.getAttribute('points')).toBe('25,0 75,92');
        expect(chart('Revenue').querySelector('polygon')?.getAttribute('points')).toBe('25,100 25,0 75,92 75,100');
        expect(within(chart('Revenue')).getAllByRole('button').length).toBe(2);
        expect(within(chart('By status')).getAllByRole('button').map((bar) => bar.textContent)).toEqual(['Active250%', 'Archived125%']);

        // A slice filters as its line does, and "Others" does not.
        const slices = [...chart('By status').querySelectorAll('circle[stroke-dasharray]')];
        expect(slices.map((slice) => slice.getAttribute('stroke-dasharray'))).toEqual(['49.2 50.8', '24.2 75.8', '24.2 75.8']);
        await fireEvent.click(slices[2]);
        await fireEvent.click(slices[0]);
        await waitFor(() => expect(charts()).toEqual([{}, { status: '=active' }]));
        expect(button(/^Active/).getAttribute('aria-pressed')).toBe('true');
        expect(slices[1].getAttribute('data-faded')).toBe('true');
    });

    it('a line has no fill', async () => {
        await mount({ styles: ['line', 'bar'] });
        await screen.findByText('R$ 540,00');

        expect(chart('Revenue').querySelector('polyline')).toBeTruthy();
        expect(chart('Revenue').querySelector('polygon')).toBeNull();
        expect(chart('By status').querySelector('svg')).toBeNull();
    });

    it('a failure stays in the charts: the records are there', async () => {
        await mount({ fails: true });

        expect((await screen.findAllByRole('alert')).length).toBe(2);
        expect(screen.getByText('Gama')).toBeTruthy();
    });

    it('a screen without charts asks for nothing', async () => {
        const { charts } = await mount({ without: true });

        expect(screen.queryByRole('button', { name: 'Charts' })).toBeNull();
        expect(charts()).toEqual([]);
    });
});
