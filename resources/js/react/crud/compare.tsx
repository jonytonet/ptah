/**
 * The selected records side by side (_modal-compare.blade.php), opened by
 * "Compare" in the bulk bar. Mirrors vue/crud/compare.ts.
 */
import { useEffect, useState } from 'react';
import type { Comparison, CrudController } from '../../core';
import { COMPARE_MAX, COMPARE_MIN, comparedFields } from '../../core/crud/compare';
import { modalButton } from '../../core/crud/form';
import { failureText, recordsWords } from '../../core/crud/records';
import { fillWords } from '../../core/crud/screen';
import type { ScreenWords } from '../../core/crud/screen';
import { ApiError } from '../../core/api';
import { PtahCrudModal, PtahModalAlert } from './modal';

export interface PtahCrudCompareProps {
    crud: CrudController;
    w: ScreenWords;
    locale?: string;
    onClose: () => void;
}

export function PtahCrudCompare({ crud, w, locale, onClose }: PtahCrudCompareProps) {
    const [comparison, setComparison] = useState<Comparison | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [query, setQuery] = useState('');
    const [different, setDifferent] = useState(false);

    // What is selected when it opens.
    useEffect(() => {
        let alive = true;
        const { selection, list } = crud.getState();
        crud.api
            .compare(crud.screen, selection, list)
            .then((answer) => alive && setComparison(answer))
            .catch((reason) => {
                if (alive) {
                    const refused = reason instanceof ApiError && reason.status === 422;
                    setError(refused ? fillWords(w.compareChoose, { min: COMPARE_MIN, max: COMPARE_MAX }) : failureText(reason, recordsWords(locale)));
                }
            });

        return () => {
            alive = false;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [crud]);

    const fields = comparison ? comparedFields(comparison, query, different) : [];

    return (
        <PtahCrudModal
            title={w.compareTitle}
            size={(comparison?.records.length ?? 0) > 3 ? 'full' : '2xl'}
            closeLabel={w.close}
            onClose={onClose}
            footer={
                <button type="button" className={modalButton('flat')} onClick={onClose}>
                    {w.close}
                </button>
            }
        >
            {error ? (
                <PtahModalAlert>{error}</PtahModalAlert>
            ) : comparison === null ? (
                <div className="pc-fm-loading" role="status" aria-live="polite">
                    <span className="pc-fm-spin" aria-hidden="true" /> {recordsWords(locale).loading}
                </div>
            ) : (
                <>
                    <div className="pc-cmp-bar">
                        <input type="search" className="pc-cmp-search" placeholder={w.compareSearch} aria-label={w.compareSearch} value={query} onChange={(event) => setQuery(event.target.value)} />
                        <label className="pc-cmp-only">
                            <input type="checkbox" checked={different} onChange={(event) => setDifferent(event.target.checked)} />
                            {w.compareOnlyDiff}
                        </label>
                    </div>
                    <div className="pc-cmp-wrap" tabIndex={0} role="region" aria-label={w.compareTitle}>
                        <table className="pc-cmp">
                            <thead>
                                <tr>
                                    <th scope="col">{w.compareField}</th>
                                    {comparison.records.map((record) => (
                                        <th key={record.id} scope="col">
                                            #{record.id}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {fields.map((field) => (
                                    <tr key={field.field} className={field.same ? undefined : 'pc-cmp-diff'}>
                                        <th scope="row">
                                            {field.label}
                                            {!field.same && (
                                                <>
                                                    <span className="pc-cmp-dot" aria-hidden="true" />
                                                    <span className="pc-sr-only">{w.compareDiffers}</span>
                                                </>
                                            )}
                                        </th>
                                        {field.cells.map((html, index) => (
                                            <td key={index} dangerouslySetInnerHTML={{ __html: html }} />
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {fields.length === 0 && <p className="pc-cmp-none">{w.compareNone}</p>}
                    </div>
                </>
            )}
        </PtahCrudModal>
    );
}
