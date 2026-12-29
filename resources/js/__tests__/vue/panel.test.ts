import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { PtahApi, PtahPanel } from '../../vue';
import { panelServer } from '../panel.fake';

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

    it('offers another try when it does not load', async () => {
        const panel = open(panelServer({ refuse: true }));
        await flushPromises();

        expect(panel.get('[role=alert]').text()).toContain('O painel não carregou');
        panel.unmount();
    });
});
