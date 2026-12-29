/** A panel for React: the cards that a plugin of the server fills, such as the health of the application. */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { PtahApi } from '../core';
import { startPolling } from '../core/admin/shell';
import { fetchPanel, historyStart, historyText, localTime, markText, panelWords, runPanel, splitCards, timeAgo } from '../core/panel';
import type { PanelCard, PanelView } from '../core/panel';
import { ForgeAlert, ForgeButton } from './forge';
import { Icon } from './icons';

const TONE_ICON: Record<string, string> = { success: 'check', danger: 'warning', warn: 'warning' };

function Card({ card, locale, large }: { card: PanelCard; locale?: string; large?: boolean }) {
    const t = panelWords(locale);
    const marks = card.history ?? [];

    return (
        <article className={large ? 'pn-card pn-card--large' : 'pn-card'} data-tone={card.tone}>
            <header className="pn-card-head">
                {card.icon && (
                    <span className="pn-icon" aria-hidden="true">
                        <i className={card.icon} />
                    </span>
                )}
                <h3 className="pn-label">{card.label}</h3>
                <span className="pn-state">
                    {TONE_ICON[card.tone] && <Icon name={TONE_ICON[card.tone]} size={16} />}
                    <span className={large ? undefined : 'pc-sr-only'}>{t.tones[card.tone]}</span>
                </span>
            </header>
            <p className="pn-value">{card.value}</p>
            {card.text && <p className="pn-text">{card.text}</p>}
            {large && card.since && (
                <p className="pn-text pn-since" title={localTime(card.since, locale)}>
                    {t.since.replace(':when', timeAgo(card.since, locale))}
                </p>
            )}
            {marks.length > 0 && (
                <div className="pn-history">
                    <div className="pn-marks" role="img" aria-label={historyText(marks, locale)}>
                        {marks.map((mark) => (
                            <span key={mark.from} className="pn-mark" data-tone={mark.tone} title={markText(mark, locale)} />
                        ))}
                    </div>
                    <div className="pn-axis" aria-hidden="true">
                        <span>{historyStart(marks, locale)}</span>
                        <span>{t.now}</span>
                    </div>
                </div>
            )}
        </article>
    );
}

export interface PtahPanelProps {
    /** The key of the screen. */
    screen: string;
    api?: PtahApi;
    locale?: string;
    /** Milliseconds between two reads; null turns it off. Defaults to what the server says. */
    pollInterval?: number | null;
}

export function PtahPanel({ screen, api, locale, pollInterval }: PtahPanelProps) {
    const client = useMemo(() => api ?? new PtahApi(), [api]);
    const t = panelWords(locale);
    const [view, setView] = useState<PanelView | null>(null);
    const [error, setError] = useState('');
    const [running, setRunning] = useState(false);

    const load = useCallback(async () => {
        try {
            setView(await fetchPanel(client, screen));
            setError('');
        } catch {
            setError(t.error);
        }
    }, [client, screen, t.error]);

    useEffect(() => {
        void load();
    }, [load]);

    const interval = pollInterval !== undefined ? pollInterval : (view?.poll_ms ?? null);
    useEffect(() => (running ? undefined : startPolling(() => void load(), interval)), [load, interval, running]);

    const run = async () => {
        setRunning(true);
        try {
            setView(await runPanel(client, screen));
            setError('');
        } catch {
            setError(t.actionFailed);
        } finally {
            setRunning(false);
        }
    };

    const alert = error && (
        <ForgeAlert color="danger">
            {error}{' '}
            <button type="button" className="pn-retry" onClick={() => void load()}>
                {t.retry}
            </button>
        </ForgeAlert>
    );

    if (!view) {
        return (
            alert || (
                <div className="pf pn-grid pc-skeleton" role="status" aria-busy="true">
                    {[0, 1, 2, 3].map((index) => (
                        <div key={index} className="pn-card pc-skeleton-card" aria-hidden="true">
                            <span className="pc-skeleton-bar" style={{ width: '40%' }} />
                            <span className="pc-skeleton-bar pc-skeleton-bar--tall" style={{ width: '65%' }} />
                        </div>
                    ))}
                </div>
            )
        );
    }

    const { urgent, others } = splitCards(view.cards);

    return (
        <div className="pf pn">
            {alert}
            <section className="pn-hero" data-tone={view.tone}>
                <span className="pn-hero-icon" aria-hidden="true">
                    <Icon name={TONE_ICON[view.tone] ?? 'check'} size={28} />
                </span>
                <div className="pn-hero-text">
                    <h2 className="pn-title" role="status">
                        {view.title}
                    </h2>
                    <p className="pn-text" title={view.checked_at ? localTime(view.checked_at, locale) : undefined}>
                        {view.checked_at ? t.checked.replace(':when', timeAgo(view.checked_at, locale)) : t.never}
                    </p>
                </div>
                {view.action && (
                    <ForgeButton loading={running} onClick={() => void run()}>
                        {view.action}
                    </ForgeButton>
                )}
            </section>
            {urgent.length > 0 && (
                <div className="pn-urgent">
                    {urgent.map((card) => (
                        <Card key={card.key} card={card} locale={locale} large />
                    ))}
                </div>
            )}
            {others.length > 0 && (
                <div className="pn-grid">
                    {others.map((card) => (
                        <Card key={card.key} card={card} locale={locale} />
                    ))}
                </div>
            )}
            {view.cards.length === 0 && <p className="pn-text">{t.empty}</p>}
        </div>
    );
}
