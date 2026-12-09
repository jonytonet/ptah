import type { RowAction } from '../../core/types';
import { schema } from '../fake-api';

export const action = (label: string, icon: string | null = 'bx bx-star'): RowAction => ({ label, type: 'action', value: label.toLowerCase(), icon, color: 'primary', confirm: null });

/** What the server sends for an action it disables (actionWhenHidden: disable): no value, the reason. */
export const disabled = (label: string, type = 'action'): RowAction => ({ ...action(label), type, value: '', disabled: true, reason: 'Sem saldo' });

export const one = [action('Imprimir')];
export const three = [action('Imprimir'), action('Enviar'), action('Arquivar')];

/** Runs `body` with a patch on the shared schema, putting it back afterwards (the schema is a module singleton). */
export async function withSchema(patch: Partial<typeof schema>, body: () => Promise<void>): Promise<void> {
    const before = { ...schema };
    Object.assign(schema, patch);
    try {
        await body();
    } finally {
        Object.assign(schema, before);
    }
}

export const readOnly = { canRead: true, canCreate: false, canUpdate: false, canDelete: false, canRestore: false, canExport: false };
