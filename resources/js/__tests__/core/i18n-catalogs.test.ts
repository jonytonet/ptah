/**
 * 1.68.0 (i18n audit): every word catalog of the React and Vue screens has the
 * same keys in en and pt_BR, no empty text, the same `:name` / `{name}`
 * placeholders on both sides — and no obvious Portuguese left in English (or
 * English left in Portuguese), the "two languages, one screen" defect.
 */
import { describe, expect, it } from 'vitest';
import { accessWords } from '../../core/admin/access';
import { aiWords } from '../../core/admin/ai';
import { companyWords } from '../../core/admin/company';
import { langEn, langPtBR } from '../../core/admin/crud-config/lang';
import { crudConfigWords } from '../../core/admin/crud-config/words';
import { menuWords } from '../../core/admin/menu';
import { rolesWords } from '../../core/admin/roles';
import { shellWords } from '../../core/admin/shell';
import { boardsWords } from '../../core/crud/boards';
import { cellActionWords } from '../../core/crud/cell-actions';
import { extrasWords } from '../../core/crud/extras';
import { filtersWords } from '../../core/crud/filters';
import { importWords } from '../../core/crud/import';
import { recordsWords } from '../../core/crud/records';
import { screenWords } from '../../core/crud/screen';
import { forgeWords } from '../../core/forge-words';
import { words } from '../../core/i18n';
import { profileWords } from '../../core/profile-words';

type Catalog = (locale?: string | null) => unknown;

const catalogs: Record<string, Catalog> = {
    words,
    profileWords,
    forgeWords,
    accessWords,
    aiWords,
    companyWords,
    crudConfigWords,
    menuWords,
    rolesWords,
    shellWords,
    boardsWords,
    cellActionWords,
    extrasWords,
    filtersWords,
    importWords,
    recordsWords,
    screenWords,
};

/** Every leaf of a catalog, by its path (`guide.arch.0.title`). */
function leaves(value: unknown, path = '', out: Map<string, string> = new Map()): Map<string, string> {
    if (typeof value === 'string') {
        out.set(path, value);
    } else if (Array.isArray(value)) {
        value.forEach((item, index) => leaves(item, `${path}.${index}`, out));
    } else if (value && typeof value === 'object') {
        for (const [key, item] of Object.entries(value)) leaves(item, path ? `${path}.${key}` : key, out);
    } else if (typeof value !== 'boolean' && typeof value !== 'number' && typeof value !== 'function') {
        out.set(path, String(value));
    }

    return out;
}

/**
 * The names `fill()` / `fillWords()` replace: a `:name` that starts a word (not
 * the `after:date` of a validation rule, not a URL) and a `{name}` on its own.
 * Code in backticks is left out — its tokens may be translated.
 */
const placeholders = (text: string): string[] =>
    [...text.replace(/`[^`]*`/g, ' ').matchAll(/(?<![\w/:]):([a-z_]+)\b|(?<!\w)\{([a-z_]+)\}/gi)].map((m) => m[1] ?? m[2]).sort();

/**
 * Words that only show up in one language. A catalog value of the other
 * language that has one of them is the defect this test is for. Code samples
 * (inside backticks, `code`, slugs) are skipped.
 */
const PT_ONLY = /\b(não|você|são|está|então|também|já|até|após|página|usuário|configuração|registro|registros|pesquisar|buscar|salvar|cancelar|excluir|editar|fechar|carregando|nenhum|nenhuma|para|com|sem|ou|dos|das|ao|uma|selecione|exemplo|campo|valor|tabela)\b/i;
const EN_ONLY = /\b(the|and|with|without|you|your|this|that|is|are|was|be|not|of|to|from|loading|search|save|cancel|delete|edit|close|select|please|could|should|record|records|field|value|table)\b/i;

/** Texts that are the same, or mix both, on purpose: technical tokens, product names, code. */
const SAME_ON_PURPOSE = /^[\s\W\d]*$|`|\bptah\b|ptah_can|PTAH_|php artisan|colsMetodoRaw|colsRenderer|whereHas|SELECT|WHERE|JOIN|HAVING|\bbx\b|https?:|e\.g\.|ex:|%[a-z]+%/i;

const prose = (text: string): string =>
    text
        .replace(/`[^`]*`/g, ' ')
        // e-mails and domains (`console.groq.com` is not the Portuguese "com")
        .replace(/[\w.-]+@[\w.-]+|[\w-]+(\.[\w-]+)+/g, ' ')
        .replace(/\*\*/g, '')
        .replace(/"[^"]*"/g, ' ')
        .replace(/'[^']*'/g, ' ');

describe('word catalogs: en and pt_BR', () => {
    for (const [name, catalog] of Object.entries(catalogs)) {
        describe(name, () => {
            const en = leaves(catalog('en'));
            const pt = leaves(catalog('pt_BR'));

            it('has the same keys in both languages', () => {
                expect([...pt.keys()].sort()).toEqual([...en.keys()].sort());
                expect(en.size).toBeGreaterThan(0);
            });

            it('has no empty text', () => {
                const empty = [...en, ...pt].filter(([, text]) => text.trim() === '').map(([key]) => key);
                // An empty value is a deliberate "nothing to add" in a few places (a note with no warning).
                expect(empty.filter((key) => !/(^|\.)(warn|outcome)$|Suffix$|^formOf/.test(key))).toEqual([]);
            });

            it('fills the same :placeholders in both languages', () => {
                const differ = [...en].filter(([key, text]) => pt.has(key) && JSON.stringify(placeholders(text)) !== JSON.stringify(placeholders(pt.get(key) ?? ''))).map(([key]) => key);
                expect(differ).toEqual([]);
            });

            it('says English in English and Portuguese in Portuguese', () => {
                // guide.s2Objects.*.1: the object types (button, field, action) are the stored obj_type values.
                const ptInEn = [...en].filter(([, text]) => !SAME_ON_PURPOSE.test(text) && PT_ONLY.test(prose(text))).map(([key, text]) => `${key}: ${text}`);
                const enInPt = [...pt].filter(([key, text]) => !SAME_ON_PURPOSE.test(text) && !/^guide\.s2Objects\./.test(key) && text === en.get(key) && EN_ONLY.test(prose(text))).map(([key, text]) => `${key}: ${text}`);
                expect(ptInEn).toEqual([]);
                expect(enInPt).toEqual([]);
            });
        });
    }

    it('the config editor copy of ptah::ui has every key in pt_BR (no silent English fallback)', () => {
        const missing = Object.keys(langEn).filter((key) => !(key in langPtBR));
        expect(missing).toEqual([]);
    });

    it('an unknown locale falls back to English and pt-BR / pt_BR / pt pick Portuguese', () => {
        expect(words('fr').save).toBe(words('en').save);
        for (const locale of ['pt_BR', 'pt-BR', 'pt']) expect(words(locale).save).toBe(words('pt_BR').save);
        expect(words('pt_BR').save).not.toBe(words('en').save);
    });
});
