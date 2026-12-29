/**
 * A panel: a screen that a plugin of the server draws with cards, such as the
 * health of the application. The server sends what it says, and the kit how it
 * looks. Types, the API client, and the words, without a framework.
 */
import type { PtahApi } from './api';

/** `none` is a mark of the history without an answer. */
export type PanelTone = 'success' | 'warn' | 'danger' | 'primary' | 'none';

export interface PanelMark {
    /** When the period starts and ends, in ISO 8601. */
    from: string;
    to: string;
    tone: PanelTone;
    text?: string;
}

export interface PanelCard {
    key: string;
    label: string;
    tone: PanelTone;
    /** What matters, large: "12 GB". */
    value: string;
    text?: string;
    /** A class of Boxicons: `bx bx-hdd`. */
    icon?: string;
    /** Since when it has this tone, in ISO 8601. */
    since?: string | null;
    history?: PanelMark[];
}

export interface PanelView {
    title: string;
    tone: PanelTone;
    /** When the server looked, in ISO 8601. */
    checked_at?: string | null;
    /** Milliseconds between two reads of the panel. */
    poll_ms?: number | null;
    /** The text of the button that runs it now. */
    action?: string | null;
    cards: PanelCard[];
}

const path = (screen: string) => `/panels/${encodeURIComponent(screen)}`;

export const fetchPanel = async (api: PtahApi, screen: string): Promise<PanelView> => (await api.call<{ data: PanelView }>('GET', path(screen))).data;

export const runPanel = async (api: PtahApi, screen: string): Promise<PanelView> => (await api.call<{ data: PanelView }>('POST', `${path(screen)}/run`, {})).data;

/** The cards that need somebody, which come first and larger, and the others. */
export function splitCards(cards: PanelCard[]): { urgent: PanelCard[]; others: PanelCard[] } {
    const isUrgent = (card: PanelCard) => card.tone === 'danger' || card.tone === 'warn';

    return { urgent: cards.filter(isUrgent), others: cards.filter((card) => !isUrgent(card)) };
}

const en = {
    checked: 'Checked :when',
    since: 'Started :when',
    now: 'now',
    justNow: 'just now',
    never: 'Not checked yet',
    empty: 'Nothing to show.',
    error: 'The panel did not load. Try again.',
    actionFailed: 'It did not run. Try again.',
    retry: 'Try again',
    noAnswer: 'Not checked',
    history: 'History: :total periods, :bad with a problem',
    tones: { success: 'Well', warn: 'Attention', danger: 'Problem', primary: 'Information', none: 'Not checked' } as Record<PanelTone, string>,
};

export type PanelWords = typeof en;

const ptBR: PanelWords = {
    checked: 'Verificado :when',
    since: 'Começou :when',
    now: 'agora',
    justNow: 'agora mesmo',
    never: 'Ainda não verificado',
    empty: 'Nada para mostrar.',
    error: 'O painel não carregou. Tente de novo.',
    actionFailed: 'Não foi possível executar. Tente de novo.',
    retry: 'Tentar de novo',
    noAnswer: 'Sem verificação',
    history: 'Histórico: :total períodos, :bad com problema',
    tones: { success: 'Tudo certo', warn: 'Atenção', danger: 'Problema', primary: 'Informação', none: 'Sem verificação' },
};

const language = (locale?: string | null) => (locale ?? (typeof document !== 'undefined' ? document.documentElement.lang : '') ?? '').replace('_', '-');

/** The words for a locale (`pt_BR`, `pt-BR`, `en`…); English when unknown. */
export const panelWords = (locale?: string | null): PanelWords => (language(locale).toLowerCase().startsWith('pt') ? ptBR : en);

const formatLocale = (locale?: string | null) => (language(locale).toLowerCase().startsWith('pt') ? 'pt-BR' : 'en');

const STEPS: [Intl.RelativeTimeFormatUnit, number][] = [
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
];

/** "5 minutes ago", in the locale. */
export function timeAgo(iso: string, locale?: string | null, now = Date.now()): string {
    const seconds = Math.round((now - Date.parse(iso)) / 1000);
    for (const [unit, size] of STEPS) {
        // "24 hours ago", and days from two on.
        if (seconds >= (unit === 'day' ? 2 * size : size)) {
            return new Intl.RelativeTimeFormat(formatLocale(locale), { numeric: 'always' }).format(-Math.floor(seconds / size), unit);
        }
    }

    return panelWords(locale).justNow;
}

/** The instant in the clock of who reads. */
export const localTime = (iso: string, locale?: string | null): string => new Date(iso).toLocaleString(formatLocale(locale), { dateStyle: 'short', timeStyle: 'short' });

const clock = (iso: string, locale?: string | null) => new Date(iso).toLocaleTimeString(formatLocale(locale), { hour: '2-digit', minute: '2-digit' });

/** What a mark of the history says: "14:30 – 15:00: 6 checks". */
export const markText = (mark: PanelMark, locale?: string | null): string => `${clock(mark.from, locale)} – ${clock(mark.to, locale)}: ${mark.text || panelWords(locale).tones[mark.tone]}`;

/** The history in one sentence, for a screen reader. */
export function historyText(marks: PanelMark[], locale?: string | null): string {
    const bad = marks.filter((mark) => mark.tone === 'danger' || mark.tone === 'warn').length;

    return panelWords(locale).history.replace(':total', String(marks.length)).replace(':bad', String(bad));
}

/** The left end of the history: "24 hours ago". */
export const historyStart = (marks: PanelMark[], locale?: string | null, now = Date.now()): string => (marks.length > 0 ? timeAgo(marks[0].from, locale, now) : '');
