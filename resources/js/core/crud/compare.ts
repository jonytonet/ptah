/**
 * The selected records side by side (`_modal-compare`), over
 * `POST /crud/{screen}/compare`. The server reads the records through the
 * listing and leaves out the columns the person may not read; here only the
 * search and "Only differences" are applied.
 */
import type { Comparison, ComparisonField } from '../types';

export const COMPARE_MIN = 2;
export const COMPARE_MAX = 10;

export const canCompare = (selected: number): boolean => selected >= COMPARE_MIN && selected <= COMPARE_MAX;

const fold = (text: string) =>
    text
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

/** The lines on the screen, for the search and "Only differences". */
export function comparedFields(comparison: Comparison, query: string, different: boolean): ComparisonField[] {
    const needle = fold(query.trim());

    return comparison.fields.filter((field) => !(different && field.same) && fold(`${field.label} ${field.field}`).includes(needle));
}
