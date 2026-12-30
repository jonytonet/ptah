import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { PtahApi, PtahPanel } from '../../vue';
import { detailServer, panelServer } from '../panel.fake';

const open = (fetch: ReturnType<typeof panelServer>) => mount(PtahPanel, { props: { screen: 'ptah-health', locale: 'pt_BR', api: new PtahApi({ fetch: fetch as unknown as typeof globalThis.fetch }) } });

describe('PtahPanel (Vue)', () => {
    it('puts the problem first, shows the history, and runs it now', async () => {
        const fetch = panelServer();
        const panel = open(fetch);
        await flushPromises();

        expect(panel.get('h2').text()).toBe('1 problema');
        expect(panel.text()).toContain('Verificado há 3 minutos');
        expect(panel.findAll('.pn-label').map((label) => label.text())).toEqual(['ERP', 'Banco de dados']);
        expect(panel.text()).toContain('Começou há 3 horas');
        expect(panel.get('[role=img]').attributes('aria-label')).toBe('Histórico: 2 períodos, 1 com problema');

        await panel.get('.pn-hero button').trigger('click');
        await flushPromises();
        expect(panel.get('h2').text()).toBe('Tudo certo');
        expect(fetch.mock.calls.at(-1)?.[0]).toBe('/ptah/api/panels/ptah-health/run');
        expect(panel.find('.pn-urgent').exists()).toBe(false);
        panel.unmount();
    });

    it('opens a card: the reason, the failures, the bars, and the problems', async () => {
        const fetch = detailServer();
        const panel = open(fetch);
        await flushPromises();

        await panel.get('[aria-label="ERP: Ver o motivo e o histórico"]').trigger('click');
        await flushPromises();
        const dialog = panel.get('[role=dialog]');
        expect(dialog.attributes('data-size')).toBe('side');
        expect(dialog.get('.pn-reason').text()).toContain('dial tcp: refused');
        for (const text of ['Tarefas que falharam', 'Ligue para o suporte do ERP.', 'em andamento', 'durou 50 min']) {
            expect(dialog.text()).toContain(text);
        }

        await dialog.get('.pn-mark[data-tone=danger]').trigger('click');
        expect(dialog.get('.pn-picked').text()).toMatch(/6 com problema · connection refused$/);

        await dialog.findAll('button').find((button) => button.text() === 'Verificar só este item')!.trigger('click');
        await flushPromises();
        expect(dialog.get('.pn-reason').text()).toContain('Conectado.');
        expect(fetch.mock.calls.some(([url, init]) => url === '/ptah/api/panels/ptah-health/cards/erp/run' && init?.method === 'POST')).toBe(true);
        panel.unmount();
    });

    it('says when the detail does not load, and closes with Escape', async () => {
        const panel = open(detailServer({ refuse: true }));
        await flushPromises();

        await panel.get('[aria-label="Banco de dados: Ver o histórico"]').trigger('click');
        await flushPromises();
        expect(panel.get('[role=alert]').text()).toContain('O histórico não carregou');
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
        await flushPromises();
        expect(panel.find('[role=dialog]').exists()).toBe(false);
        panel.unmount();
    });

    it('offers another try when it does not load', async () => {
        const panel = open(panelServer({ refuse: true }));
        await flushPromises();

        expect(panel.get('[role=alert]').text()).toContain('O painel não carregou');
        panel.unmount();
    });
});
