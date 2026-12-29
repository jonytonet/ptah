import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { PtahLayout } from '../../react';
import { fakeApi } from '../fake-api';
import { adminLinks, fakeApiImpersonating, fakeApiWithShell } from '../shell-extras';

afterEach(cleanup);

describe('<PtahLayout> administration menu (React)', () => {
    // forge-navbar: the links live in the gear "Administração", not in the account menu.
    it('lists under the gear the links the server allowed, marking the current one', async () => {
        const view = render(
            <PtahLayout api={fakeApiWithShell(adminLinks).api} locale="pt_BR" path="/ptah-roles">
                <p>conteúdo</p>
            </PtahLayout>,
        );

        const gear = await screen.findByRole('button', { name: 'Administração' });
        expect(gear.getAttribute('title')).toBe('Administração');
        fireEvent.click(gear);
        expect(gear.getAttribute('aria-expanded')).toBe('true');

        const roles = screen.getByRole('link', { name: 'Perfis de Acesso' });
        expect(roles.getAttribute('href')).toBe('/ptah-roles');
        expect(roles.getAttribute('aria-current')).toBe('page');
        expect(screen.getByRole('link', { name: 'Gerenciar Menu' }).getAttribute('aria-current')).toBeNull();
        // The navbar's rule before "Gerenciar Menu", and each link with its Heroicon.
        expect(view.container.querySelectorAll('.pl-dropdown--admin hr')).toHaveLength(1);
        expect(roles.querySelector('svg')).toBeTruthy();

        // Not in the account menu any more.
        fireEvent.click(screen.getByRole('button', { name: 'Conta: Ana' }));
        expect(view.container.querySelector('.pl-dropdown--account')?.textContent).not.toContain('Perfis de Acesso');
    });

    it('shows no gear to who has no link and no company module', async () => {
        render(
            <PtahLayout api={fakeApi().api} locale="pt_BR" path="/items">
                <p>conteúdo</p>
            </PtahLayout>,
        );

        await screen.findByRole('button', { name: 'Conta: Ana' });
        expect(screen.queryByRole('button', { name: 'Administração' })).toBeNull();
    });

    it('keeps the gear only on a phone, for the companies, when there is no link', async () => {
        const api = fakeApiWithShell({ company_switcher: true, notifications: false, admin: [] }).api;
        render(<PtahLayout api={api} locale="pt_BR" path="/items"><p>conteúdo</p></PtahLayout>);
        expect((await screen.findByRole('button', { name: 'Administração' })).parentElement?.className).toContain('pl-hide-md');
        cleanup();

        const boot = { switcher: { companies: [{ id: 1, name: 'A', label: 'A' }], active_id: 1 } } as never;
        render(<PtahLayout api={api} boot={boot} locale="pt_BR" path="/items"><p>conteúdo</p></PtahLayout>);
        await screen.findByRole('button', { name: 'Conta: Ana' });
        expect(screen.queryByRole('button', { name: 'Administração' })).toBeNull();
    });

    it('draws the plain bell of the navbar when the server asks for it', async () => {
        render(
            <PtahLayout api={fakeApiWithShell({ ...adminLinks, static_bell: true }).api} locale="pt_BR" path="/items">
                <p>conteúdo</p>
            </PtahLayout>,
        );

        expect(await screen.findByRole('button', { name: 'Notificações' })).toBeTruthy();
    });
});

describe('inside the account of another person (React)', () => {
    afterEach(() => vi.unstubAllGlobals());

    it('keeps the way back on the screen', async () => {
        const assign = vi.fn();
        vi.stubGlobal('location', { ...window.location, assign });
        const fake = fakeApiImpersonating();
        render(
            <PtahLayout api={fake.api} locale="pt_BR" path="/items">
                <p>conteúdo</p>
            </PtahLayout>,
        );

        expect(await screen.findByText('Admin, você está na conta de Ana.')).toBeTruthy();
        fireEvent.click(screen.getByRole('button', { name: 'Voltar à minha conta' }));
        await waitFor(() => expect(assign).toHaveBeenCalledWith('/ptah-users-acl'));
        expect(fake.posts).toEqual([{ path: '/ptah-impersonation/stop', body: {} }]);
    });
});
