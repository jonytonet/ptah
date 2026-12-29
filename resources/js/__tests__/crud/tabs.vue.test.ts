import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/vue';
import { afterEach, describe, expect, it } from 'vitest';
import PtahCrud from '../../vue/PtahCrud.vue';
import { fakeApi } from '../fake-api';

const tabs = [
    { key: 'active', label: 'Active', icon: null, color: null },
    { key: 'late', label: 'Late', icon: 'bx bx-time', color: 'danger' },
];

const mount = async (screenKey = 'items', with_ = tabs) => {
    const fake = fakeApi([], with_);
    render(PtahCrud, { props: { screen: screenKey, api: fake.api, locale: 'en', toastMs: 0 } });
    await screen.findByText('Gama');
    const lists = () => fake.calls.filter((call) => call.method === 'GET' && /\/crud\/items\?|\/crud\/items$/.test(call.url)).map((call) => new URL(call.url, 'http://localhost').searchParams.get('tab'));

    return { ...fake, lists };
};

const bar = () => screen.getByRole('group', { name: 'Views of the list' });
const pressed = () => within(bar()).getAllByRole('button').filter((button) => button.getAttribute('aria-pressed') === 'true').map((button) => button.textContent);

afterEach(() => {
    cleanup();
    window.history.replaceState(null, '', '/');
});

describe('Tabs over the listing (Vue)', () => {
    it('shows "All" first, each with its count and color', async () => {
        await mount();

        expect(within(bar()).getAllByRole('button').map((button) => button.textContent)).toEqual(['All40', 'Active12', 'Late3']);
        expect(pressed()).toEqual(['All40']);
        const late = within(bar()).getByRole('button', { name: /Late/ });
        expect(late.querySelector('i')?.className).toBe('bx bx-time');
        expect(late.querySelector('.pc-tab-count')?.getAttribute('data-color')).toBe('danger');
    });

    it('a click lists the tab, and the address keeps it', async () => {
        window.history.replaceState({ kept: 1 }, '', '/items?x=1');
        const { lists } = await mount();
        await fireEvent.click(within(bar()).getByRole('button', { name: /Late/ }));

        await waitFor(() => expect(lists()).toEqual([null, 'late']));
        expect(window.location.search).toBe('?x=1&tab=late');
        expect(window.history.state).toEqual({ kept: 1 });
        await waitFor(() => expect(pressed()).toEqual(['Late3']));

        await fireEvent.click(within(bar()).getByRole('button', { name: /All/ }));
        await waitFor(() => expect(lists()).toEqual([null, 'late', '']));
        expect(window.location.search).toBe('?x=1');
    });

    it('opens on the tab of the address, with one request', async () => {
        window.history.replaceState(null, '', '/items?tab=active');
        const { lists } = await mount();

        expect(lists()).toEqual(['active']);
        expect(pressed()).toEqual(['Active12']);
    });

    it('a tab the screen does not have opens "All"', async () => {
        window.history.replaceState(null, '', '/items?tab=gone');
        await mount();

        expect(pressed()).toEqual(['All40']);
    });

    it('a screen without tabs has no bar', async () => {
        await mount('items', []);

        expect(screen.queryByRole('group', { name: 'Views of the list' })).toBeNull();
    });
});
