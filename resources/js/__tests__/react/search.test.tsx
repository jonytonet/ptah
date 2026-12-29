import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { PtahApi } from '../../core';
import type { PtahBoot } from '../../core';
import { PtahLayout } from '../../react';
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
    render(
        <PtahLayout api={api} locale="en" path="/items" onNavigate={onNavigate} boot={boot}>
            <p>page</p>
        </PtahLayout>,
    );
    await screen.findByText('page');

    return { asked, onNavigate };
};
const found = () => new Response(JSON.stringify({ data: [{ screen: 'clients', title: 'Clients', url: '/clients', items: [{ id: 7, title: 'Clinic One', detail: 'active', url: '/clients?f[id]=7' }] }] }), { status: 200 });
const input = () => screen.getByRole<HTMLInputElement>('combobox', { name: 'Search screens and records' });
const options = () => screen.queryAllByRole('option').map((option) => `${option.getAttribute('aria-selected') === 'true' ? '> ' : ''}${option.textContent}`);
const key = (name: string) => fireEvent.keyDown(input(), { key: name });

afterEach(cleanup);

describe('Search everything (React)', () => {
    it('opens with Ctrl+K or the button, and Escape closes it', async () => {
        await mount(found);
        fireEvent.keyDown(document.body, { key: 'k', ctrlKey: true });
        await waitFor(() => expect(document.activeElement).toBe(input()));
        expect(screen.getByText('Type at least 2 characters.')).toBeTruthy();
        key('Escape');
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        fireEvent.click(screen.getByRole('button', { name: 'Search everything' }));
        expect(await screen.findByRole('dialog', { name: 'Search everything' })).toBeTruthy();
    });

    it('finds the screens at once, then the records, and the arrows walk over both', async () => {
        const { asked, onNavigate } = await mount(found);
        fireEvent.click(screen.getByRole('button', { name: 'Search everything' }));
        await screen.findByRole('dialog');
        fireEvent.change(input(), { target: { value: 'cl' } });
        fireEvent.change(input(), { target: { value: 'cli' } });
        await waitFor(() => expect(options()).toEqual(['> ClientsSales']));
        await waitFor(() => expect(options()).toEqual(['> ClientsSales', 'Clinic Oneactive']));
        expect(asked).toEqual(['cli']);
        expect(screen.getAllByRole('option')[1].getAttribute('href')).toBe('/clients?f[id]=7');

        key('ArrowDown');
        await waitFor(() => expect(options()).toEqual(['ClientsSales', '> Clinic Oneactive']));
        key('ArrowDown');
        await waitFor(() => expect(options()[0]).toBe('> ClientsSales'));
        key('Enter');
        expect(onNavigate).toHaveBeenCalledWith('/clients');
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
    });

    it('says when nothing was found and when the search failed', async () => {
        await mount((term) => (term === 'zz' ? new Response('{"data":[]}', { status: 200 }) : new Response('{}', { status: 500 })));
        fireEvent.click(screen.getByRole('button', { name: 'Search everything' }));
        await screen.findByRole('dialog');
        fireEvent.change(input(), { target: { value: 'zz' } });
        expect(await screen.findByText('Nothing found.')).toBeTruthy();
        fireEvent.change(input(), { target: { value: 'zzz' } });
        expect(await screen.findByText('The records could not be searched. Try again.')).toBeTruthy();
    });

    it('is not there when the server has it off', async () => {
        await mount(found, false);
        fireEvent.keyDown(document.body, { key: 'k', ctrlKey: true });
        expect(screen.queryByRole('button', { name: 'Search everything' })).toBeNull();
        expect(screen.queryByRole('dialog')).toBeNull();
    });
});
