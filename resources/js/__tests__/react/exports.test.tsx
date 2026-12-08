import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { PtahConfirmDialog, PtahCrudModal } from '../../react';
import type { PtahConfirmDialogProps, PtahCrudModalProps } from '../../react';

afterEach(cleanup);

// 0.1.1: the dialogs of the CRUD are public, for apps that open them from their own screens.
describe('public dialogs (React)', () => {
    it('exports PtahCrudModal with its slots and close', () => {
        const props: PtahCrudModalProps = { title: 'Assistente', closeLabel: 'Fechar', onClose: vi.fn(), footer: <button type="button">Ok</button> };
        render(<PtahCrudModal {...props}>corpo</PtahCrudModal>);

        expect(screen.getByRole('dialog', { name: 'Assistente' })).toBeTruthy();
        expect(screen.getByText('corpo')).toBeTruthy();
        fireEvent.click(screen.getByRole('button', { name: 'Fechar' }));
        expect(props.onClose).toHaveBeenCalled();
    });

    it('exports PtahConfirmDialog', () => {
        const props: PtahConfirmDialogProps = { text: 'Excluir?', confirm: 'Sim', cancel: 'Não', onConfirm: vi.fn(), onCancel: vi.fn() };
        render(<PtahConfirmDialog {...props} />);

        fireEvent.click(screen.getByRole('button', { name: 'Sim' }));
        expect(props.onConfirm).toHaveBeenCalled();
        fireEvent.click(screen.getAllByRole('button', { name: 'Não' }).at(-1)!);
        expect(props.onCancel).toHaveBeenCalled();
    });
});
