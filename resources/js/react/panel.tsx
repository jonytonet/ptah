/** A panel for React: the cards that a plugin of the server fills, such as the health of the application. */
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { PtahApi } from '../core';
import { startPolling } from '../core/admin/shell';
import { eventText, fetchPanel, fetchPanelCard, historyStart, historyText, localTime, markReason, markText, panelWords, runPanel, runPanelCard, splitCards, timeAgo } from '../core/panel';
import type { PanelCard, PanelDetail, PanelView } from '../core/panel';
import { ForgeAlert, ForgeButton, ForgeModal } from './forge';
import { Icon } from './icons';

const TONE_ICON: Record<string, string> = { success: 'check', danger: 'warning', warn: 'warning' };

function Card({ card, locale, large, onOpen }: { card: PanelCard; locale?: string; large?: boolean; onOpen?: () => void }) {
    const t = panelWords(locale);
    const marks = card.history ?? [];

    return (
        <article className={`pn-card${large ? ' pn-card--large' : ''}${onOpen ? ' pn-card--open' : ''}`} data-tone={card.tone}>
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
                    <div className="pn-marks" role="img" aria-label={historyText(marks, locale)} onClick={onOpen}>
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
            {onOpen && (
                <button type="button" className="pn-open" aria-label={`${card.label}: ${large ? t.openProblem : t.open}`} onClick={onOpen}>
                    {large ? t.openProblem : t.open}
                    <Icon name="chevron-right" size={14} />
                </button>
            )}
        </article>
    );
}

/** The reason of a card, what to do, and its history, on the side of the screen. */
function CardDetail({ client, screen, card, version, locale, onClose, onRun }: { client: PtahApi; screen: string; card: PanelCard; version?: string | null; locale?: string; onClose: () => void; onRun: () => void }) {
    const t = panelWords(locale);
    const [detail, setDetail] = useState<PanelDetail | null>(null);
    const [error, setError] = useState('');
    const [running, setRunning] = useState(false);
    const [picked, setPicked] = useState<string | null>(null);
    const last = useRef(0);

    // Only the last answer counts.
    const read = useCallback(async (call: () => Promise<PanelDetail>, message: string) => {
        const turn = ++last.current;
        try {
            const found = await call();
            if (turn === last.current) {
                setDetail(found);
                setError('');
            }

            return true;
        } catch {
            if (turn === last.current) {
                setError(message);
            }

            return false;
        }
    }, []);
    const load = useCallback(() => read(() => fetchPanelCard(client, screen, card.key), t.cardError), [read, client, screen, card.key, t.cardError]);

    useEffect(() => {
        void load();
    }, [load, version]);

    const run = async () => {
        setRunning(true);
        if (await read(() => runPanelCard(client, screen, card.key), t.actionFailed)) {
            onRun();
        }
        setRunning(false);
    };

    const now = detail?.card ?? card;
    const bad = now.tone === 'danger' || now.tone === 'warn';
    const events = detail?.events ?? [];
    const current = bad ? events.find((event) => !event.to) : undefined;
    const marks = now.history ?? [];
    const mark = marks.find((one) => one.from === picked);

    return (
        <ForgeModal open onClose={onClose} title={now.label} size="side">
            <div className="pn-detail">
                <div className="pn-reason" data-tone={now.tone}>
                    <p className="pn-reason-text">{now.text || now.value}</p>
                    <p className="pn-text">
                        {t.tones[now.tone]}
                        {bad && now.since && ` · ${t.since.replace(':when', timeAgo(now.since, locale))} (${localTime(now.since, locale)})`}
                    </p>
                    {current?.detail && <code className="pn-code">{current.detail}</code>}
                </div>
                {error && (
                    <ForgeAlert color="danger">
                        {error}{' '}
                        <button type="button" className="pn-retry" onClick={() => void load()}>
                            {t.retry}
                        </button>
                    </ForgeAlert>
                )}
                {!detail && !error && (
                    <p className="pn-text" role="status">
                        {t.loading}
                    </p>
                )}
                {detail?.lists.map((list) => (
                    <section key={list.title}>
                        <h3 className="pn-subtitle">{list.title}</h3>
                        <ul className="pn-list">
                            {list.items.map((item, index) => (
                                <li key={index}>
                                    <p className="pn-line">
                                        <strong>{item.title}</strong>
                                        {item.at && <span>{localTime(item.at, locale)}</span>}
                                    </p>
                                    {item.detail && <code className="pn-code">{item.detail}</code>}
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
                {detail?.help && (
                    <section>
                        <h3 className="pn-subtitle">{bad ? t.solve : t.prevent}</h3>
                        <p className="pn-help">{detail.help}</p>
                    </section>
                )}
                {marks.length > 0 && (
                    <section>
                        <h3 className="pn-subtitle">{t.day}</h3>
                        <div className="pn-marks pn-marks--pick" role="group" aria-label={historyText(marks, locale)}>
                            {marks.map((one) => (
                                <button key={one.from} type="button" className="pn-mark" data-tone={one.tone} title={markText(one, locale)} aria-label={markText(one, locale)} aria-pressed={one.from === picked} onClick={() => setPicked(one.from)} />
                            ))}
                        </div>
                        <div className="pn-axis" aria-hidden="true">
                            <span>{historyStart(marks, locale)}</span>
                            <span>{t.now}</span>
                        </div>
                        <p className="pn-picked" role="status">
                            {mark ? markReason(mark, events, locale) : t.pick}
                        </p>
                    </section>
                )}
                {detail && (
                    <section>
                        <h3 className="pn-subtitle">{t.events.replace(':days', String(detail.days))}</h3>
                        {events.length === 0 && <p className="pn-text">{t.noEvents}</p>}
                        <ul className="pn-list">
                            {events.map((event) => (
                                <li key={event.from}>
                                    <p className="pn-line">
                                        <strong>{event.text}</strong>
                                    </p>
                                    <p className="pn-text">{eventText(event, locale)}</p>
                                    {event.detail && <code className="pn-code">{event.detail}</code>}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
                {detail?.runs && (
                    <div>
                        <ForgeButton flat loading={running} onClick={() => void run()}>
                            {t.runCard}
                        </ForgeButton>
                    </div>
                )}
            </div>
        </ForgeModal>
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
    const [opened, setOpened] = useState<string | null>(null);
    const close = useCallback(() => setOpened(null), []);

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
    const card = view.cards.find((one) => one.key === opened);
    const open = (one: PanelCard) => (view.details ? () => setOpened(one.key) : undefined);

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
                    {urgent.map((one) => (
                        <Card key={one.key} card={one} locale={locale} large onOpen={open(one)} />
                    ))}
                </div>
            )}
            {others.length > 0 && (
                <div className="pn-grid">
                    {others.map((one) => (
                        <Card key={one.key} card={one} locale={locale} onOpen={open(one)} />
                    ))}
                </div>
            )}
            {view.cards.length === 0 && <p className="pn-text">{t.empty}</p>}
            {card && <CardDetail key={card.key} client={client} screen={screen} card={card} version={view.checked_at} locale={locale} onClose={close} onRun={() => void load()} />}
        </div>
    );
}
