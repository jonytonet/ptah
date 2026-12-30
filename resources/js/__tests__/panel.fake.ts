import { vi } from 'vitest';
import type { PanelDetail, PanelView } from '../core/panel';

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

/** The same panel, of a server whose cards open. */
export const openable: PanelView = { ...wrong, details: true };
const mark = { from: ago(30), to: ago(0) };
export const detail: PanelDetail = {
    card: { ...wrong.cards[1], history: [{ from: ago(60), to: ago(30), tone: 'success', text: '6 verificações' }, { ...mark, tone: 'danger', text: '6 verificações, 6 com problema' }] },
    help: 'Ligue para o suporte do ERP.',
    lists: [{ title: 'Tarefas que falharam', items: [{ title: 'EnviarNota', detail: 'smtp refused', at: ago(20) }] }],
    events: [
        { from: ago(25), to: null, text: 'connection refused', detail: 'dial tcp: refused' },
        { from: ago(3000), to: ago(2950), text: 'timeout' },
    ],
    days: 30,
    runs: true,
};

/** A server with cards that open: a run of the card fixes it. */
export function detailServer({ refuse = false } = {}) {
    let fixed = false;

    return vi.fn(async (url: string, init?: RequestInit) => {
        const card = url.includes('/cards/');
        if (card && refuse) {
            return new Response('{}', { status: 500 });
        }
        fixed ||= card && init?.method === 'POST';
        const found = { ...detail, card: { ...detail.card, tone: 'success' as const, text: 'Conectado.' }, events: [{ ...detail.events[0], to: ago(0) }, detail.events[1]] };

        return new Response(JSON.stringify({ data: card ? (fixed ? found : detail) : fixed ? { ...well, details: true, cards: [found.card, ...well.cards] } : openable }), { status: 200 });
    });
}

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
