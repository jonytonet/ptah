import { cleanup, fireEvent, render, screen } from '@testing-library/vue';
import { afterEach, describe, expect, it } from 'vitest';
import { PtahConfirmDialog, PtahCrudModal } from '../../vue';

afterEach(cleanup);

// 0.1.1: the dialogs of the CRUD are public, for apps that open them from their own screens.
describe('public dialogs (Vue)', () => {
    it('exports PtahCrudModal with its slots and close', async () => {
        const { emitted } = render(PtahCrudModal, {
            props: { title: 'Assistente', closeLabel: 'Fechar' },
            slots: { default: 'corpo', footer: '<button type="button">Ok</button>' },
        });

        expect(screen.getByRole('dialog', { name: 'Assistente' })).toBeTruthy();
        expect(screen.getByText('corpo')).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Fechar' }));
        expect(emitted().close).toBeTruthy();
    });

    it('exports PtahConfirmDialog', async () => {
        const { emitted } = render(PtahConfirmDialog, { props: { text: 'Excluir?', confirm: 'Sim', cancel: 'Não' } });

        await fireEvent.click(screen.getByRole('button', { name: 'Sim' }));
        expect(emitted().confirm).toBeTruthy();
        await fireEvent.click(screen.getAllByRole('button', { name: 'Não' }).at(-1)!);
        expect(emitted().cancel).toBeTruthy();
    });
});
