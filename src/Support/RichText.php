<?php

declare(strict_types=1);

namespace Ptah\Support;

/**
 * The formatted text of a `colsTipo: richtext` column (1.73.0).
 *
 * clean() does not filter the HTML it receives: it writes a new one. The text
 * goes out escaped, and only the tags below go out, without the attributes
 * they came with. So nothing that is not on the list gets through, whatever
 * trick the source has. The Go and Rust ports follow the same steps.
 */
final class RichText
{
    /** What comes in => what goes out. */
    private const TAGS = [
        'p' => 'p', 'div' => 'p', 'br' => 'br',
        'strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'u' => 'u', 's' => 's', 'strike' => 's', 'del' => 's',
        'h1' => 'h2', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3',
        'ul' => 'ul', 'ol' => 'ol', 'li' => 'li', 'blockquote' => 'blockquote', 'a' => 'a',
    ];

    /** These leave with what is inside them. */
    private const DROPPED = ['script', 'style', 'template', 'iframe', 'noscript', 'object', 'svg', 'math', 'title', 'textarea', 'select', 'xmp', 'noembed', 'noframes'];

    private const MAX_DEPTH = 100;

    /** The same text with only the allowed tags; '' when there is no text in it. */
    public static function clean(string $html): string
    {
        $out = '';
        $stack = [];
        $length = strlen($html);
        $closes = true;

        for ($i = 0; $i < $length;) {
            if ($html[$i] !== '<') {
                $next = strpos($html, '<', $i);
                $next = $next === false ? $length : $next;
                $out .= self::escape(substr($html, $i, $next - $i));
                $i = $next;

                continue;
            }
            if (substr($html, $i, 4) === '<!--') {
                $end = strpos($html, '-->', $i + 4);
                $i = $end === false ? $length : $end + 3;

                continue;
            }
            $start = $i + 1;
            $closing = ($html[$start] ?? '') === '/';
            $start += $closing ? 1 : 0;
            $first = $html[$start] ?? '';
            $isTag = ctype_alpha($first);
            $end = $closes && ($isTag || $first === '!' || $first === '?') ? self::tagEnd($html, $start) : null;
            if ($end === null) {
                $closes = $closes && ! ($isTag || $first === '!' || $first === '?');
                $out .= '&lt;';
                $i++;

                continue;
            }
            $i = $end + 1;
            if (! $isTag) {
                continue;
            }

            $size = strspn($html, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', $start);
            $name = strtolower(substr($html, $start, $size));
            if (in_array($name, self::DROPPED, true)) {
                if (! $closing) {
                    $end = stripos($html, '</'.$name, $i);
                    $i = $end === false ? $length : $end;
                }

                continue;
            }
            $tag = self::TAGS[$name] ?? null;
            if ($tag === null) {
                continue;
            }
            if ($closing) {
                if (in_array($tag, $stack, true)) {
                    $out .= self::closeTo($stack, $tag);
                }

                continue;
            }
            if ($tag === 'br') {
                $out .= '<br>';

                continue;
            }
            if (count($stack) >= self::MAX_DEPTH) {
                continue;
            }

            $attributes = '';
            if ($tag === 'a') {
                $href = self::href(substr($html, $start + $size, $end - $start - $size));
                if ($href === null) {
                    continue;
                }
                $attributes = ' href="'.$href.'" target="_blank" rel="noopener noreferrer"';
                if (in_array('a', $stack, true)) {
                    $out .= self::closeTo($stack, 'a');
                }
            } elseif ($tag === 'li' && ! in_array('ul', $stack, true) && ! in_array('ol', $stack, true)) {
                $tag = 'p';
            }
            if (in_array($tag, ['p', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote'], true)) {
                // A block ends the paragraph before it, and an item the one before it.
                foreach (array_reverse($stack) as $open) {
                    if (in_array($open, ['p', 'h2', 'h3'], true) || ($tag === 'li' && $open === 'li')) {
                        $out .= self::closeTo($stack, $open);
                        if ($tag !== 'li' || $open === 'li') {
                            break;
                        }
                    } elseif (in_array($open, ['ul', 'ol', 'li', 'blockquote'], true)) {
                        break;
                    }
                }
            }
            $stack[] = $tag;
            $out .= '<'.$tag.$attributes.'>';
        }

        while ($stack !== []) {
            $out .= '</'.array_pop($stack).'>';
        }

        return self::plain($out) === '' ? '' : $out;
    }

    /** The text in one line, without any tag: what the export and the history show. */
    public static function text(string $html): string
    {
        return self::plain(self::clean($html));
    }

    /** The start of the text, for a cell. */
    public static function excerpt(string $html, int $limit = 120): string
    {
        $text = self::text($html);

        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit)).'…' : $text;
    }

    /**
     * The text in one line with only bold, italic and underline: what the cell
     * of the listing shows. The limit counts the letters, not the tags.
     */
    public static function inline(string $html, ?int $limit = 120): string
    {
        $clean = self::clean($html);
        $cut = $limit !== null && mb_strlen(self::plain($clean)) > $limit;
        $out = '';
        $marks = $open = [];
        $size = 0;
        $space = false;

        preg_match_all('~<(/?)([a-z0-9]+)[^>]*>|[^<]+~', $clean, $parts, PREG_SET_ORDER);
        foreach ($parts as $part) {
            $tag = $part[2] ?? '';
            if ($tag !== '') {
                if (! in_array($tag, ['strong', 'em', 'u'], true)) {
                    $space = $space || ! in_array($tag, ['s', 'a'], true);
                } elseif ($part[1] === '/') {
                    array_pop($marks);
                } else {
                    $marks[] = $tag;
                }

                continue;
            }
            preg_match_all('/[\s\x{00A0}]+|[^\s\x{00A0}]+/u', html_entity_decode($part[0], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $words);
            foreach ($words[0] as $word) {
                if (preg_match('/^[\s\x{00A0}]/u', $word) === 1) {
                    $space = true;

                    continue;
                }
                $gap = $space && $size > 0 ? ' ' : '';
                if ($cut && $size + strlen($gap) >= $limit) {
                    break 2;
                }
                // The marks close and open around the words, never around a space alone.
                for ($same = 0; isset($open[$same], $marks[$same]) && $open[$same] === $marks[$same];) {
                    $same++;
                }
                foreach (array_reverse(array_slice($open, $same)) as $mark) {
                    $out .= '</'.$mark.'>';
                }
                $out .= $gap;
                foreach (array_slice($marks, $same) as $mark) {
                    $out .= '<'.$mark.'>';
                }
                $open = $marks;
                $word = $cut ? mb_substr($word, 0, $limit - $size - strlen($gap)) : $word;
                $out .= e($word);
                $size += strlen($gap) + mb_strlen($word);
                $space = false;
            }
        }
        foreach (array_reverse($open) as $mark) {
            $out .= '</'.$mark.'>';
        }

        return $out.($cut ? '…' : '');
    }

    private static function plain(string $clean): string
    {
        $text = (string) preg_replace('~<(?:br|/?(?:p|h2|h3|ul|ol|li|blockquote))>~', ' ', $clean);
        $text = html_entity_decode((string) preg_replace('/<[^>]*>/', '', $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    /** Where the tag ends: a `>` inside quotes does not end it, unless the quote never closes. */
    private static function tagEnd(string $html, int $from): ?int
    {
        $length = strlen($html);
        for ($i = $from; $i < $length; $i++) {
            $char = $html[$i];
            if ($char === '>') {
                return $i;
            }
            if ($char === '"' || $char === "'") {
                $quote = strpos($html, $char, $i + 1);
                if ($quote === false) {
                    break;
                }
                $i = $quote;
            }
        }
        $end = strpos($html, '>', $from);

        return $end === false ? null : $end;
    }

    /** @param  list<string>  $stack */
    private static function closeTo(array &$stack, string $tag): string
    {
        $out = '';
        do {
            $open = (string) array_pop($stack);
            $out .= '</'.$open.'>';
        } while ($open !== $tag && $stack !== []);

        return $out;
    }

    /** The escaped address of a link, or null when it is not one this text may have. */
    private static function href(string $attributes): ?string
    {
        $space = " \t\n\r\f/";
        for ($i = strspn($attributes, $space); $i < strlen($attributes); $i += strspn($attributes, $space, $i)) {
            $size = max(1, strcspn($attributes, $space.'=', $i));
            $name = strtolower(substr($attributes, $i, $size));
            $i += $size;
            $equals = $i + strspn($attributes, " \t\n\r\f", $i);
            if (($attributes[$equals] ?? '') !== '=') {
                continue;
            }
            $i = $equals + 1;
            $i += strspn($attributes, " \t\n\r\f", $i);
            $quote = $attributes[$i] ?? '';
            if ($quote === '"' || $quote === "'") {
                $end = strpos($attributes, $quote, $i + 1);
                $end = $end === false ? strlen($attributes) : $end;
                $value = substr($attributes, $i + 1, $end - $i - 1);
                $i = min(strlen($attributes), $end + 1);
            } else {
                $size = strcspn($attributes, " \t\n\r\f", $i);
                $value = substr($attributes, $i, $size);
                $i += $size;
            }
            if ($name !== 'href') {
                continue;
            }
            $value = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', $value), ' ');

            return preg_match('~^(?:https?://|mailto:|tel:|/|#)~i', $value) === 1 ? str_replace('"', '&quot;', self::escape($value)) : null;
        }

        return null;
    }

    /** Escapes a text and keeps the entities it already has. */
    private static function escape(string $text): string
    {
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        $text = (string) preg_replace('/&(?!(?:#[0-9]{1,7}|#[xX][0-9a-fA-F]{1,6}|[A-Za-z][A-Za-z0-9]{1,31});)/', '&amp;', $text);

        return str_replace(['<', '>'], ['&lt;', '&gt;'], $text);
    }
}
