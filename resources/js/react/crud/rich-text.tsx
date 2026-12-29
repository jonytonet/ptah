import { useEffect, useRef, useState } from 'react';
import { fillWord } from '../../core/crud/form';
import type { Words } from '../../core/i18n';
import { RICH_TOOLS, pasteRich, readyRich, richState, richValue, runRich, showRich, type RichState, type RichTool } from '../../core/rich-text';

interface RichTextProps {
    id: string;
    /** The visible name of the field. */
    label: string;
    value: unknown;
    placeholder?: string;
    required?: boolean;
    invalid?: boolean;
    describedBy?: string;
    t: Words;
    onValue: (html: string) => void;
}

/** The editor of a formatted text (`richtext`): bold, headings, lists, links. */
export function PtahRichText({ id, label, value, placeholder, required, invalid, describedBy, t, onValue }: RichTextProps) {
    const area = useRef<HTMLDivElement>(null);
    const [on, setOn] = useState<RichState>({});

    useEffect(() => {
        if (area.current) {
            showRich(area.current, value);
        }
    }, [value]);

    useEffect(() => {
        const follow = () => {
            const now = area.current && richState(area.current);
            if (now) {
                setOn(now);
            }
        };
        document.addEventListener('selectionchange', follow);

        return () => document.removeEventListener('selectionchange', follow);
    }, []);

    const typed = () => {
        if (area.current) {
            onValue(richValue(area.current));
            setOn((before) => (area.current && richState(area.current)) || before);
        }
    };
    const run = (tool: RichTool) => {
        if (area.current) {
            runRich(area.current, tool, on, t);
            typed();
        }
    };

    return (
        <div className={`pc-rich${invalid ? ' pc-rich--error' : ''}`}>
            <div className="pc-rich-bar" role="group" aria-label={fillWord(t.richToolbar, { field: label })}>
                {RICH_TOOLS.map((tool) => (
                    <button
                        key={tool.name}
                        type="button"
                        className="pc-rich-btn"
                        title={t[tool.word] as string}
                        aria-label={t[tool.word] as string}
                        aria-pressed={tool.name === 'clear' ? undefined : Boolean(on[tool.name])}
                        data-ptah-rich={tool.name}
                        onMouseDown={(event) => event.preventDefault()}
                        onClick={() => run(tool.name)}
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                            <path d={tool.path} />
                        </svg>
                    </button>
                ))}
            </div>
            <div
                ref={area}
                id={id}
                className="pc-rich-area pc-rich-text"
                contentEditable
                suppressContentEditableWarning
                role="textbox"
                tabIndex={0}
                aria-multiline="true"
                aria-label={label}
                aria-required={required || undefined}
                aria-invalid={invalid || undefined}
                aria-describedby={describedBy}
                data-placeholder={placeholder}
                onFocus={readyRich}
                onInput={typed}
                onPaste={(event) => pasteRich(event.nativeEvent)}
            />
        </div>
    );
}
