import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { PtahApi, PtahPanel } from '../../react';
import { panelServer } from '../panel.fake';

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

    it('offers another try when it does not load', async () => {
        render(<PtahPanel screen="ptah-health" locale="pt_BR" api={new PtahApi({ fetch: panelServer({ refuse: true }) as unknown as typeof globalThis.fetch })} />);

        expect((await screen.findByRole('alert')).textContent).toContain('O painel não carregou');
        expect(screen.getByRole('button', { name: 'Tentar de novo' })).toBeTruthy();
    });
});
