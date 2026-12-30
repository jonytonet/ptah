import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { PtahApi, PtahPanel } from '../../react';
import { detailServer, panelServer } from '../panel.fake';

afterEach(cleanup);

describe('PtahPanel (React)', () => {
    it('puts the problem first, shows the history, and runs it now', async () => {
        const fetch = panelServer();
        const { container } = render(<PtahPanel screen="ptah-health" locale="pt_BR" api={new PtahApi({ fetch: fetch as unknown as typeof globalThis.fetch })} />);

        expect(await screen.findByText('1 problema')).toBeTruthy();
        expect(screen.getByText('Verificado há 3 minutos')).toBeTruthy();
        expect([...container.querySelectorAll('.pn-label')].map((label) => label.textContent)).toEqual(['ERP', 'Banco de dados']);
        expect(screen.getByText('Começou há 3 horas')).toBeTruthy();
        expect(screen.getByRole('img', { name: 'Histórico: 2 períodos, 1 com problema' })).toBeTruthy();

        fireEvent.click(screen.getByRole('button', { name: 'Verificar agora' }));
        expect(await screen.findByText('Tudo certo', { selector: 'h2' })).toBeTruthy();
        expect(fetch.mock.calls.at(-1)?.[0]).toBe('/ptah/api/panels/ptah-health/run');
        expect(container.querySelector('.pn-urgent')).toBeNull();
    });

    it('opens a card: the reason, the failures, the bars, and the problems', async () => {
        const fetch = detailServer();
        const { container } = render(<PtahPanel screen="ptah-health" locale="pt_BR" api={new PtahApi({ fetch: fetch as unknown as typeof globalThis.fetch })} />);

        fireEvent.click(await screen.findByRole('button', { name: 'ERP: Ver o motivo e o histórico' }));
        const dialog = screen.getByRole('dialog', { name: 'ERP' });
        expect(await within(dialog).findByText('Tarefas que falharam')).toBeTruthy();
        expect(dialog.getAttribute('data-size')).toBe('side');
        expect(dialog.querySelector('.pn-reason')?.textContent).toContain('dial tcp: refused');
        expect(dialog.textContent).toContain('Ligue para o suporte do ERP.');
        expect(dialog.textContent).toContain('em andamento');
        expect(dialog.textContent).toContain('durou 50 min');

        fireEvent.click(within(dialog).getByRole('button', { name: /6 com problema/ }));
        expect(dialog.querySelector('.pn-picked')?.textContent).toMatch(/6 com problema · connection refused$/);

        fireEvent.click(within(dialog).getByRole('button', { name: 'Verificar só este item' }));
        await waitFor(() => expect(dialog.querySelector('.pn-reason')?.textContent).toContain('Conectado.'));
        expect(fetch.mock.calls.some(([url, init]) => url === '/ptah/api/panels/ptah-health/cards/erp/run' && init?.method === 'POST')).toBe(true);
        expect(container.querySelector('[data-tone="danger"].pn-hero')).toBeNull();
    });

    it('says when the detail does not load, and closes with Escape', async () => {
        render(<PtahPanel screen="ptah-health" locale="pt_BR" api={new PtahApi({ fetch: detailServer({ refuse: true }) as unknown as typeof globalThis.fetch })} />);

        fireEvent.click(await screen.findByRole('button', { name: 'Banco de dados: Ver o histórico' }));
        expect((await screen.findByRole('alert')).textContent).toContain('O histórico não carregou');
        fireEvent.keyDown(document, { key: 'Escape' });
        expect(screen.queryByRole('dialog')).toBeNull();
    });

    it('does not open the cards of an older server', async () => {
        render(<PtahPanel screen="ptah-health" locale="pt_BR" api={new PtahApi({ fetch: panelServer() as unknown as typeof globalThis.fetch })} />);

        await screen.findByText('1 problema');
        expect(screen.queryByRole('button', { name: /histórico/ })).toBeNull();
    });

    it('offers another try when it does not load', async () => {
        render(<PtahPanel screen="ptah-health" locale="pt_BR" api={new PtahApi({ fetch: panelServer({ refuse: true }) as unknown as typeof globalThis.fetch })} />);

        expect((await screen.findByRole('alert')).textContent).toContain('O painel não carregou');
        expect(screen.getByRole('button', { name: 'Tentar de novo' })).toBeTruthy();
    });
});
