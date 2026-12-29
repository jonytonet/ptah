/**
 * 1.68.0 (i18n audit): no text the user reads is written straight into a
 * React or Vue component — it comes from a word catalog, so it follows the
 * page language. The TSX and the Vue render functions are read with the
 * TypeScript parser (JSX text, the visible attributes, `h(tag, …, 'text')`);
 * the .vue templates with a plain scan. What is the same in every language on
 * purpose (product names, CSS/icon classes, code samples) is listed below,
 * each with its reason.
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative, resolve } from 'node:path';
import ts from 'typescript';
import { describe, expect, it } from 'vitest';

const src = resolve(__dirname, '../..');

/** Attributes the user reads (or a screen reader says). */
const VISIBLE = new Set(['aria-label', 'ariaLabel', 'title', 'placeholder', 'alt', 'label', 'aria-description', 'aria-placeholder', 'aria-valuetext']);

/** `file: text` — the same in every language on purpose. */
const ALLOWED: Record<string, string> = {
    'react/search.tsx: Ctrl K': 'a key',
    'vue/search.ts: Ctrl K': 'a key',
    // The ACL's MASTER role: a fixed technical name, the same badge on Livewire in both languages.
    'react/admin/roles.tsx: 👑 MASTER': 'role name',
    'vue/admin/roles.ts: 👑 MASTER': 'role name',
    // Page slug / object key / route name examples: identifiers the developer types, not prose.
    'react/admin/roles.tsx: admin.users': 'identifier example',
    'react/admin/roles.tsx: admin.users.index': 'identifier example',
    'react/admin/roles.tsx: bx bx-home': 'icon class example',
    'react/admin/roles.tsx: main / toolbar / form': 'section identifiers',
    'react/admin/roles.tsx: users.store': 'identifier example',
    'vue/admin/roles.ts: admin.users': 'identifier example',
    'vue/admin/roles.ts: admin.users.index': 'identifier example',
    'vue/admin/roles.ts: bx bx-home': 'icon class example',
    'vue/admin/roles.ts: main / toolbar / form': 'section identifiers',
    'vue/admin/roles.ts: users.store': 'identifier example',
    // Icon class examples of the menu editor.
    'react/admin/menu.tsx: bx bx-home': 'icon class example',
    'react/admin/menu.tsx: fas fa-cog': 'icon class example',
    'react/admin/menu.tsx: bx bxs-shopping-bag': 'icon class example',
    'vue/admin/menu.ts: bx bx-home': 'icon class example',
    'vue/admin/menu.ts: fas fa-cog': 'icon class example',
    'vue/admin/menu.ts: bx bxs-shopping-bag': 'icon class example',
    // A company abbreviation example (a brand-like token), the same on Livewire.
    'react/admin/company.tsx: ACME': 'example abbreviation',
    'vue/admin/company.ts: ACME': 'example abbreviation',
    // A URL placeholder.
    'react/admin/ai.tsx: https://...': 'URL example',
    'vue/admin/ai.ts: https://...': 'URL example',
    // SQL keywords in the JOIN guide.
    'react/admin/crud-config/tabs.tsx: JOIN': 'SQL keyword',
    'react/admin/crud-config/tabs.tsx: DISTINCT': 'SQL keyword',
    'vue/admin/crud-config/tabs.ts: DISTINCT': 'SQL keyword',
    'react/admin/crud-config/tabs.tsx: ON': 'SQL keyword',
    'react/admin/crud-config/tabs.tsx: whereHas:': 'Eloquent method name',
    // The product name before its version number, in the guide footer.
    'react/admin/roles.tsx: ptah v': 'product name',
    // File format names (Excel, PDF), the same in every language.
    'react/PtahCrud.tsx: Excel': 'format name',
    // URL placeholders of the url field.
    'react/crud/form.tsx: https://...': 'URL example',
    'vue/crud/form.ts: https://...': 'URL example',
};

/** Text with no word (symbols, numbers, `—`, `•`, `R$ 0,00`-like masks) needs no translation. */
const hasWord = (text: string) => /[A-Za-zÀ-ÿ]{2,}/.test(text.replace(/&[a-z]+;/gi, ''));

function files(dir: string, out: string[] = []): string[] {
    for (const name of readdirSync(dir)) {
        const full = join(dir, name);
        if (statSync(full).isDirectory()) files(full, out);
        else if (/\.(tsx|ts|vue)$/.test(name)) out.push(full);
    }

    return out;
}

/** Literals in TSX (JSX text and visible attributes) and in Vue render functions (`h()`). */
function scanScript(code: string, file: string, vueRender: boolean): string[] {
    const found: string[] = [];
    const source = ts.createSourceFile(file, code, ts.ScriptTarget.Latest, true, file.endsWith('.tsx') ? ts.ScriptKind.TSX : ts.ScriptKind.TS);
    const literal = (node: ts.Node | undefined): string | null =>
        node && (ts.isStringLiteral(node) || ts.isNoSubstitutionTemplateLiteral(node)) ? node.text : null;
    const propName = (name: ts.PropertyName): string => (ts.isIdentifier(name) || ts.isStringLiteral(name) ? name.text : '');

    const visit = (node: ts.Node): void => {
        if (ts.isJsxText(node)) {
            const text = node.text.replace(/\s+/g, ' ').trim();
            if (text) found.push(text);
        } else if (ts.isJsxAttribute(node) && VISIBLE.has(node.name.getText(source))) {
            const init = node.initializer;
            const text = init && ts.isStringLiteral(init) ? init.text : init && ts.isJsxExpression(init) ? literal(init.expression) : null;
            if (text !== null) found.push(text);
        } else if (ts.isJsxExpression(node) && node.parent && (ts.isJsxElement(node.parent) || ts.isJsxFragment(node.parent))) {
            // {'Text'} as a child
            const text = literal(node.expression);
            if (text !== null) found.push(text);
        } else if (vueRender && ts.isCallExpression(node) && ts.isIdentifier(node.expression) && node.expression.text === 'h') {
            const [, second, third] = node.arguments;
            for (const child of [second, third]) {
                const text = literal(child);
                if (text !== null) found.push(text);
                if (child && ts.isArrayLiteralExpression(child)) {
                    for (const item of child.elements) {
                        const inner = literal(item);
                        if (inner !== null) found.push(inner);
                    }
                }
            }
        } else if (vueRender && ts.isArrowFunction(node) && node.parent && (ts.isCallExpression(node.parent) || ts.isPropertyAssignment(node.parent))) {
            // A slot of h(Component, props, () => 'text') / { default: () => 'text' }
            const text = literal(node.body);
            if (text !== null) found.push(text);
        } else if (ts.isPropertyAssignment(node) && VISIBLE.has(propName(node.name))) {
            // `{ label: 'x' }`, `{ 'aria-label': 'x' }` — props of h(), of a field helper, of a column list.
            const text = literal(node.initializer);
            if (text !== null) found.push(text);
        } else if (ts.isConditionalExpression(node) && node.parent && ts.isJsxExpression(node.parent) && node.parent.parent && (ts.isJsxElement(node.parent.parent) || ts.isJsxFragment(node.parent.parent))) {
            // {cond ? 'A' : 'B'} as a child, shown as is
            for (const branch of [node.whenTrue, node.whenFalse]) {
                const text = literal(branch);
                if (text !== null) found.push(text);
            }
        }
        ts.forEachChild(node, visit);
    };
    visit(source);

    return found.filter(hasWord);
}

/** Text nodes and static visible attributes of a .vue template. */
function scanTemplate(code: string): string[] {
    const template = (/<template>([\s\S]*)<\/template>/.exec(code)?.[1] ?? '').replace(/<!--[\s\S]*?-->/g, '');
    const found: string[] = [];
    const tags = /<[a-zA-Z/](?:[^<>"']|"[^"]*"|'[^']*')*>/g;
    for (const tag of template.match(tags) ?? []) {
        for (const match of tag.matchAll(/(?<![:@\w-])([\w-]+)="([^"]*)"/g)) {
            if (VISIBLE.has(match[1])) found.push(match[2]);
        }
    }
    for (const text of template.replace(tags, '\n').split('\n')) {
        const clean = text.replace(/\{\{[\s\S]*?\}\}/g, '').trim();
        if (clean) found.push(clean);
    }

    return found.filter(hasWord);
}

describe('no fixed visible text in the React and Vue components', () => {
    const sources = [...files(join(src, 'react')), ...files(join(src, 'vue'))];

    it('reads the components', () => {
        expect(sources.length).toBeGreaterThan(40);
    });

    it('every visible literal comes from a catalog (or is listed as the same in every language)', () => {
        const offenders: string[] = [];
        const used = new Set<string>();
        for (const file of sources) {
            const code = readFileSync(file, 'utf8');
            const rel = relative(src, file).replaceAll('\\', '/');
            const texts = file.endsWith('.vue') ? [...scanTemplate(code), ...scanScript(/<script[^>]*>([\s\S]*?)<\/script>/.exec(code)?.[1] ?? '', `${file}.ts`, true)] : scanScript(code, file, rel.startsWith('vue/'));
            for (const text of texts) {
                const key = `${rel}: ${text}`;
                if (key in ALLOWED) used.add(key);
                else offenders.push(key);
            }
        }
        expect(offenders).toEqual([]);
        // An exception nobody needs any more is removed, so the list stays honest.
        expect(Object.keys(ALLOWED).filter((key) => !used.has(key))).toEqual([]);
    });

    it('catches a literal (the scanner is not blind)', () => {
        expect(scanScript('const a = <button title="Save">Salvar</button>;', 'x.tsx', false)).toEqual(['Save', 'Salvar']);
        expect(scanScript("h('p', { 'aria-label': 'Fechar' }, 'Nenhum item')", 'x.ts', true)).toEqual(['Nenhum item', 'Fechar']);
        expect(scanTemplate('<template><p title="Close">{{ t.x }} Nada</p></template>')).toEqual(['Close', 'Nada']);
        expect(scanScript("h(ForgeButton, { color: 'light' }, () => 'Salvar')", 'x.ts', true)).toEqual(['Salvar']);
        expect(scanScript("const c = [{ key: 'a', label: 'Ações' }];", 'x.tsx', false)).toEqual(['Ações']);
    });
});
