import { vi } from 'vitest';
import type { PanelView } from '../core/panel';

const ago = (minutes: number) => new Date(Date.now() - minutes * 60_000).toISOString();

export const wrong: PanelView = {
    title: '1 problema',
    tone: 'danger',
    checked_at: ago(3),
    poll_ms: 60000,
    action: 'Verificar agora',
    cards: [
        { key: 'db', label: 'Banco de dados', tone: 'success', value: '1 ms', text: 'Respondeu em 1 ms.', icon: 'bx bx-data', history: [{ from: ago(60), to: ago(30), tone: 'success' }, { from: ago(30), to: ago(0), tone: 'danger' }] },
        { key: 'erp', label: 'ERP', tone: 'danger', value: 'Problema', text: 'connection refused', since: ago(180) },
    ],
};
export const well: PanelView = { ...wrong, title: 'Tudo certo', tone: 'success', cards: wrong.cards.slice(0, 1) };

/** A server with the panel `health`: a run fixes the problem, unless it is refused. */
export function panelServer({ refuse = false } = {}) {
    return vi.fn(async (url: string, init?: RequestInit) => {
        const run = init?.method === 'POST';
        if (refuse) {
            return new Response('{}', { status: 500 });
        }

        return new Response(JSON.stringify({ data: run ? well : wrong }), { status: url.startsWith('/ptah/api/panels/ptah-health') ? 200 : 404 });
    });
}
