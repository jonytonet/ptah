/**
 * The charts over the listing (_charts.blade.php): a click on a bar filters
 * the records and the other charts, a second click takes the filter off.
 */
import { useId, useState } from 'react';
import type { CrudController, CrudState, ListingChart } from '../../core';
import { areaPoints, barAt, barSize, chartBars, chartChips, chartColor, chartFilter, chartSlices, linePoints } from '../../core/crud/charts';
import type { ChartBar } from '../../core/crud/charts';
import { fillWords } from '../../core/crud/screen';
import type { ScreenWords } from '../../core/crud/screen';
import { tone } from '../dashboard';
import { Icon } from '../icons';

interface Props {
    crud: CrudController;
    state: CrudState;
    w: ScreenWords;
}

/** The button of the toolbar that shows or hides them. */
export function PtahCrudChartsButton({ crud, state, w }: Props) {
    if ((state.schema?.charts?.length ?? 0) === 0) {
        return null;
    }
    const shown = crud.chartsShown;

    return (
        <button type="button" className={`pc-tbtn pc-tb-secondary${shown ? ' pc-tbtn--on' : ''}`} title={w.charts} aria-label={w.charts} aria-pressed={shown} onClick={() => void crud.setChartsHidden(shown)}>
            <Icon name="charts" />
            <span className="pc-tbtn-label">{w.charts}</span>
        </button>
    );
}

export function PtahCrudCharts({ crud, state, w }: Props) {
    const [numbers, setNumbers] = useState(false);
    if (!crud.chartsShown) {
        return null;
    }
    // Their shape at once, so that the records do not move when the numbers arrive.
    const charts: ListingChart[] = state.charts ?? (state.schema?.charts ?? []);
    const chips = chartChips(charts, state.list);

    return (
        <section className="pc-charts" aria-label={w.charts} aria-busy={state.charts === null}>
            <div className="pc-charts-head">
                {chips.map((chip) => (
                    <button key={chip.key} type="button" className="pc-charts-chip" aria-label={fillWords(w.chartsClear, { label: chip.text })} onClick={() => void crud.selectChart(chip.key, chartFilter(state.list, chip.key) ?? '')}>
                        <span>{chip.text}</span>
                        <Icon name="x" size={12} strokeWidth={2.5} />
                    </button>
                ))}
                <button type="button" className="pc-charts-numbers" aria-pressed={numbers} onClick={() => setNumbers(!numbers)}>
                    {numbers ? w.chartsBars : w.chartsNumbers}
                </button>
            </div>
            <div className="pc-charts-grid">
                {charts.map((chart) => (
                    <Chart key={chart.key} crud={crud} chart={chart} loading={state.charts === null} numbers={numbers} selected={chartFilter(state.list, chart.key)} w={w} />
                ))}
            </div>
        </section>
    );
}

function Chart({ crud, chart, loading, numbers, selected, w }: { crud: CrudController; chart: ListingChart; loading: boolean; numbers: boolean; selected: string | null; w: ScreenWords }) {
    const title = useId();
    const bars = chartBars(chart);
    const empty = bars.every((bar) => bar.value === 0);
    const pick = (bar: ChartBar) => bar.filter !== null && void crud.selectChart(chart.key, bar.filter);
    const trend = chart.type === 'trend';

    return (
        <div className={`pc-chart${trend ? ' pc-chart--wide' : ''}`} role="group" aria-labelledby={title} style={{ '--pc-chart': chartColor(chart.color) ?? tone(chart.color ?? '') } as React.CSSProperties}>
            <div className="pc-chart-head">
                <h3 id={title}>{chart.label}</h3>
                {!loading && !chart.error && <strong>{chart.display_total}</strong>}
            </div>
            {chart.error ? (
                <p className="pc-chart-error" role="alert">
                    {chart.error}
                </p>
            ) : loading ? (
                <div className="pc-chart-wait pc-skeleton" aria-hidden="true">
                    <span className="pc-skeleton-bar" />
                </div>
            ) : empty && selected === null ? (
                <p className="pc-chart-empty">{w.chartsEmpty}</p>
            ) : numbers ? (
                <div className="pc-chart-table">
                    <table aria-labelledby={title}>
                        <tbody>
                            {bars.map((bar, index) => (
                                <tr key={index} aria-selected={selected !== null && bar.filter === selected}>
                                    <th scope="row">{bar.label}</th>
                                    <td>{bar.display}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : trend ? (
                <Trend chart={chart} bars={bars} selected={selected} pick={pick} />
            ) : chart.style === 'donut' ? (
                <Donut bars={bars} selected={selected} pick={pick} />
            ) : (
                <ul className="pc-chart-rows">
                    {bars.map((bar, index) => {
                        const body = (
                            <>
                                <span className="pc-chart-row-head">
                                    <span>{bar.label}</span>
                                    <span>{bar.display}</span>
                                </span>
                                <span className="pc-chart-track" aria-hidden="true">
                                    <span style={{ width: `${barSize(bar.value, chart.max)}%` }} />
                                </span>
                            </>
                        );

                        return (
                            <li key={index}>
                                {bar.filter === null ? (
                                    <div className="pc-chart-row pc-chart-row--others" data-faded={selected !== null}>
                                        {body}
                                    </div>
                                ) : (
                                    <button type="button" className="pc-chart-row" aria-pressed={bar.filter === selected} data-faded={selected !== null && bar.filter !== selected} onClick={() => pick(bar)}>
                                        {body}
                                    </button>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}

/** The parts of the whole. The mouse may use the slices; the keyboard and a screen reader use the list. */
function Donut({ bars, selected, pick }: { bars: ChartBar[]; selected: string | null; pick: (bar: ChartBar) => void }) {
    const slices = chartSlices(bars);

    return (
        <div className="pc-chart-donut">
            <svg viewBox="0 0 40 40" aria-hidden="true">
                <circle className="pc-chart-ring" cx="20" cy="20" r="15.9155" />
                {slices.map(({ bar, share, dash, offset, color }, index) =>
                    bar.value > 0 ? (
                        <circle key={index} cx="20" cy="20" r="15.9155" pathLength={100} strokeDasharray={dash} strokeDashoffset={offset} style={{ stroke: color }} data-pick={bar.filter !== null} data-faded={selected !== null && bar.filter !== selected} onClick={() => pick(bar)}>
                            <title>{`${bar.label}: ${bar.display} (${share})`}</title>
                        </circle>
                    ) : null,
                )}
            </svg>
            <ul className="pc-chart-rows">
                {slices.map(({ bar, share, color }, index) => {
                    const body = (
                        <span className="pc-chart-row-head">
                            <i style={{ background: color }} />
                            <span>{bar.label}</span>
                            <span>{bar.display}</span>
                            <small>{share}</small>
                        </span>
                    );

                    return (
                        <li key={index}>
                            {bar.filter === null ? (
                                <div className="pc-chart-row pc-chart-row--others" data-faded={selected !== null}>
                                    {body}
                                </div>
                            ) : (
                                <button type="button" className="pc-chart-row" aria-pressed={bar.filter === selected} data-faded={selected !== null && bar.filter !== selected} onClick={() => pick(bar)}>
                                    {body}
                                </button>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

/** The bars over the time. One stop of Tab, and the arrows move between them. */
function Trend({ chart, bars, selected, pick }: { chart: ListingChart; bars: ChartBar[]; selected: string | null; pick: (bar: ChartBar) => void }) {
    const on = bars.findIndex((bar) => bar.filter === selected);
    const [at, setAt] = useState<number | null>(null);
    const stop = Math.min(at ?? (on >= 0 ? on : bars.length - 1), bars.length - 1);
    const read = at ?? (on >= 0 ? on : null);

    const line = chart.style === 'line' || chart.style === 'area';
    const columns = (
        <div className="pc-chart-bars" onMouseLeave={() => setAt(null)}>
            {bars.map((bar, index) => (
                <button
                    key={index}
                    type="button"
                    tabIndex={index === stop ? 0 : -1}
                    aria-label={`${bar.label}: ${bar.display}`}
                    aria-pressed={bar.filter !== null && bar.filter === selected}
                    data-faded={selected !== null && bar.filter !== selected}
                    onMouseEnter={() => setAt(index)}
                    onFocus={() => setAt(index)}
                    onBlur={() => setAt(null)}
                    onClick={() => pick(bar)}
                    onKeyDown={(event) => {
                        const next = barAt(event.key, index, bars.length);
                        if (next !== null) {
                            event.preventDefault();
                            (event.currentTarget.parentElement?.children[next] as HTMLElement | undefined)?.focus();
                        }
                    }}
                >
                    <span style={{ height: `${barSize(bar.value, chart.max)}%` }} />
                </button>
            ))}
        </div>
    );

    return (
        <>
            {line ? (
                <div className="pc-chart-plot" data-dots={bars.length <= 14}>
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" data-faded={selected !== null}>
                        {chart.style === 'area' && <polygon points={areaPoints(bars, chart.max)} />}
                        <polyline points={linePoints(bars, chart.max)} />
                    </svg>
                    {columns}
                </div>
            ) : (
                columns
            )}
            <div className="pc-chart-axis">
                <span>{bars[0]?.label}</span>
                {read !== null && bars[read] && (
                    <span className="pc-chart-read">
                        {bars[read].label}: <b>{bars[read].display}</b>
                    </span>
                )}
                <span>{bars[bars.length - 1]?.label}</span>
            </div>
        </>
    );
}
