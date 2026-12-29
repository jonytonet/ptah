import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/vue';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { PtahApi } from '../../core';
import type { PtahBoot } from '../../core';
import PtahLayout from '../../vue/PtahLayout.vue';
import { bootData } from '../navigation.fake';

const link = (label: string, url: string, trail: string[] = []) => ({ label, url, icon: '', target: '_self', breadcrumb: [...trail, label], path: '', search: [...trail, label].join(' ').toLowerCase() });

const mount = async (answer: (term: string) => Promise<Response> | Response, on = true) => {
    const asked: string[] = [];
    const doFetch = async (input: RequestInfo | URL) => {
        const url = new URL(String(input), 'http://localhost');
        if (url.pathname === '/ptah/search') {
            asked.push(url.searchParams.get('q') ?? '');

            return answer(asked[asked.length - 1]);
        }

        return new Response('{}', { status: 404 });
    };
    const api = new PtahApi({ fetch: doFetch as typeof fetch });
    const onNavigate = vi.fn();
    const menu = { ...bootData.menu, flat: [link('Clients', '/clients', ['Sales']), link('Items', '/items')], ...(on ? { search: { url: '/ptah/search' } } : {}) };
    const boot = { menu, me: bootData.me } as unknown as PtahBoot;
    render(PtahLayout, { props: { api, locale: 'en', path: '/items', onNavigate, boot }, slots: { default: '<p>page</p>' } });
    await screen.findByText('page');

    return { asked, onNavigate };
};
const found = () => new Response(JSON.stringify({ data: [{ screen: 'clients', title: 'Clients', url: '/clients', items: [{ id: 7, title: 'Clinic One', detail: 'active', url: '/clients?f[id]=7' }] }] }), { status: 200 });
const input = () => screen.getByRole<HTMLInputElement>('combobox', { name: 'Search screens and records' });
const options = () => screen.queryAllByRole('option').map((option) => `${option.getAttribute('aria-selected') === 'true' ? '> ' : ''}${option.textContent}`);
const key = (name: string) => fireEvent.keyDown(input(), { key: name });

afterEach(cleanup);

describe('Search everything (Vue)', () => {
    it('opens with Ctrl+K or the button, and Escape closes it', async () => {
        await mount(found);
        await fireEvent.keyDown(document.body, { key: 'k', ctrlKey: true });
        await waitFor(() => expect(document.activeElement).toBe(input()));
        expect(screen.getByText('Type at least 2 characters.')).toBeTruthy();
        await key('Escape');
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        await fireEvent.click(screen.getByRole('button', { name: 'Search everything' }));
        expect(await screen.findByRole('dialog', { name: 'Search everything' })).toBeTruthy();
    });

    it('finds the screens at once, then the records, and the arrows walk over both', async () => {
        const { asked, onNavigate } = await mount(found);
        await fireEvent.click(screen.getByRole('button', { name: 'Search everything' }));
        await screen.findByRole('dialog');
        await fireEvent.update(input(), 'cl');
        await fireEvent.update(input(), 'cli');
        await waitFor(() => expect(options()).toEqual(['> ClientsSales']));
        await waitFor(() => expect(options()).toEqual(['> ClientsSales', 'Clinic Oneactive']));
        expect(asked).toEqual(['cli']);
        expect(screen.getAllByRole('option')[1].getAttribute('href')).toBe('/clients?f[id]=7');

        await key('ArrowDown');
        await waitFor(() => expect(options()).toEqual(['ClientsSales', '> Clinic Oneactive']));
        await key('ArrowDown');
        await waitFor(() => expect(options()[0]).toBe('> ClientsSales'));
        await key('Enter');
        expect(onNavigate).toHaveBeenCalledWith('/clients');
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
    });

    it('says when nothing was found and when the search failed', async () => {
        await mount((term) => (term === 'zz' ? new Response('{"data":[]}', { status: 200 }) : new Response('{}', { status: 500 })));
        await fireEvent.click(screen.getByRole('button', { name: 'Search everything' }));
        await screen.findByRole('dialog');
        await fireEvent.update(input(), 'zz');
        expect(await screen.findByText('Nothing found.')).toBeTruthy();
        await fireEvent.update(input(), 'zzz');
        expect(await screen.findByText('The records could not be searched. Try again.')).toBeTruthy();
    });

    it('is not there when the server has it off', async () => {
        await mount(found, false);
        await fireEvent.keyDown(document.body, { key: 'k', ctrlKey: true });
        expect(screen.queryByRole('button', { name: 'Search everything' })).toBeNull();
        expect(screen.queryByRole('dialog')).toBeNull();
    });
});
