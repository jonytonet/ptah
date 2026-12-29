<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * A `colsTipo: repeater` column (1.73.0): a list of lines, each with the same
 * few fields, kept as JSON in one column.
 *
 * `colsRepeater` names the fields, one per line (or separated by `;`):
 *
 *   product=Product,required
 *   qty=Quantity,number
 *   unit=Unit,select(Box=box|Can=can)
 *
 * The Go and Rust ports read, check, and write the same way.
 */
final class Repeater
{
    public const TYPES = ['text', 'number', 'date', 'boolean', 'select'];

    /** With no `colsRepeaterMax`. */
    public const MAX = 100;

    /** @param  array<string, mixed>|null  $col */
    public static function is(?array $col): bool
    {
        return ($col['colsTipo'] ?? '') === 'repeater';
    }

    /**
     * The fields of a definition. A field that is wrong stays out, and
     * `problem` says what is wrong with the first one.
     *
     * @return array{fields: list<array{name: string, label: string, type: string, required: bool, options: list<array{label: string, value: string}>|null}>, problem: string|null}
     */
    public static function parse(mixed $definition): array
    {
        $fields = [];
        $problem = null;
        $names = [];

        foreach (preg_split('/[;\r\n]+/', is_string($definition) ? $definition : '') ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            // A comma inside select(...) does not start another part.
            $parts = array_map('trim', preg_split('/,(?![^()]*\))/', $line) ?: []);
            [$name, $label] = array_map('trim', explode('=', (string) array_shift($parts), 2) + [1 => '']);
            $wrong = match (true) {
                preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,62}$/', $name) !== 1 => "\"{$name}\" is not a valid name",
                in_array($name, $names, true) => "\"{$name}\" is repeated",
                default => null,
            };
            $field = ['name' => $name, 'label' => $label !== '' ? $label : ucfirst(str_replace('_', ' ', $name)), 'type' => 'text', 'required' => false, 'options' => null];

            foreach ($parts as $part) {
                if ($part === 'required') {
                    $field['required'] = true;
                } elseif (in_array($part, self::TYPES, true)) {
                    $field['type'] = $part;
                } elseif (preg_match('/^select\((.*)\)$/', $part, $found) === 1) {
                    $field['type'] = 'select';
                    $field['options'] = self::options($found[1]);
                } else {
                    $wrong ??= "\"{$part}\" of \"{$name}\" is not known";
                }
            }
            if ($field['type'] === 'select' && ($field['options'] ?? []) === []) {
                $wrong ??= "\"{$name}\" needs its options, such as select(Box=box|Can=can)";
            }
            if ($wrong !== null) {
                $problem ??= $wrong;

                continue;
            }
            $names[] = $name;
            $fields[] = $field;
        }

        return ['fields' => $fields, 'problem' => $problem];
    }

    /** @return list<array{label: string, value: string}> */
    private static function options(string $text): array
    {
        $options = [];
        foreach (explode('|', $text) as $option) {
            if (trim($option) !== '') {
                [$label, $value] = array_map('trim', explode('=', $option, 2) + [1 => $option]);
                $options[] = ['label' => $label, 'value' => $value];
            }
        }

        return $options;
    }

    /**
     * What a client needs to draw the field.
     *
     * @param  array<string, mixed>  $col
     * @return array{fields: list<array<string, mixed>>, min: int, max: int}
     */
    public static function describe(array $col): array
    {
        return ['fields' => self::parse($col['colsRepeater'] ?? null)['fields'], 'min' => self::limit($col, 'colsRepeaterMin', 0), 'max' => self::limit($col, 'colsRepeaterMax', self::MAX)];
    }

    /** @param  array<string, mixed>  $col */
    private static function limit(array $col, string $key, int $default): int
    {
        $value = Scalar::text(is_scalar($col[$key] ?? null) ? $col[$key] : '');

        return ctype_digit($value) && strlen($value) < 7 && (int) $value > 0 ? (int) $value : $default;
    }

    /**
     * The lines of a stored or sent value, with only the known fields, each
     * with its type. An empty line is left out. A value that does not fit its
     * type stays as it came, and problem() says so.
     *
     * @param  array<string, mixed>  $col
     * @return list<array<string, mixed>>
     */
    public static function rows(array $col, mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        if ($value instanceof \Traversable) {
            $value = iterator_to_array($value);
        }
        if (! is_array($value) || ! array_is_list($value)) {
            return [];
        }

        $fields = self::parse($col['colsRepeater'] ?? null)['fields'];
        $rows = [];
        foreach ($value as $given) {
            $row = [];
            $empty = true;
            foreach ($fields as $field) {
                $row[$field['name']] = $cell = self::cell($field['type'], is_array($given) ? ($given[$field['name']] ?? null) : null);
                $empty = $empty && ($cell === null || $cell === false);
            }
            if (! $empty) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private static function cell(string $type, mixed $value): mixed
    {
        if (is_float($value) && ! is_finite($value) || ! is_scalar($value)) {
            $value = null;
        }
        $text = trim(is_float($value) ? (string) json_encode($value) : Scalar::text($value));
        if ($type === 'boolean') {
            return $text === '1' || $text === 'true';
        }
        if ($text === '') {
            return null;
        }
        if ($type === 'number') {
            $number = str_contains($text, ',') ? str_replace(',', '.', str_replace('.', '', $text)) : $text;
            if (self::isNumber($number)) {
                $number = str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;

                return str_contains($number, '.') ? (float) $number : (int) $number;
            }
        }
        if ($type === 'date' && preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ].*)?$/s', $text, $day) === 1 && checkdate((int) $day[2], (int) $day[3], (int) $day[1])) {
            return substr($text, 0, 10);
        }

        return $text;
    }

    /** At most 15 digits: more than that does not survive a JSON number. */
    private static function isNumber(string $text): bool
    {
        return preg_match('/^-?\d+(\.\d+)?$/', $text) === 1 && strlen(str_replace(['-', '.'], '', $text)) <= 15;
    }

    /**
     * Why these lines cannot be saved, or null.
     *
     * @param  array<string, mixed>  $col
     * @param  list<array<string, mixed>>  $rows
     */
    public static function problem(array $col, array $rows, bool $required): ?string
    {
        $label = (string) ($col['colsNomeLogico'] ?? $col['colsNomeFisico'] ?? '');
        ['fields' => $fields, 'min' => $min, 'max' => $max] = self::describe($col);
        $count = count($rows);

        if ($count === 0) {
            return $required ? trans('ptah::ui.validation_required', ['label' => $label]) : null;
        }
        if ($count < $min || $count > $max) {
            return trans($count < $min ? 'ptah::ui.repeater_min' : 'ptah::ui.repeater_max', ['label' => $label, 'n' => $count < $min ? $min : $max]);
        }

        foreach ($rows as $i => $row) {
            foreach ($fields as $field) {
                $value = $row[$field['name']];
                $message = match (true) {
                    $value === null => $field['required'] ? 'validation_required' : null,
                    $field['type'] === 'number' => is_string($value) ? 'validation_numeric' : null,
                    $field['type'] === 'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value) === 1 && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)) ? null : 'validation_date_invalid',
                    $field['type'] === 'select' => in_array($value, array_column($field['options'] ?? [], 'value'), true) ? null : 'sd_value_not_allowed',
                    default => null,
                };
                if ($message !== null) {
                    return trans('ptah::ui.repeater_line', ['line' => $i + 1, 'message' => trans('ptah::ui.'.$message, ['label' => $field['label']])]);
                }
            }
        }

        return null;
    }

    /**
     * What goes to the column: an array when the model casts it, else JSON.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public static function stored(array $rows, string $field, Model $model, bool $nullable): mixed
    {
        if ($rows === [] && $nullable) {
            return null;
        }

        // A `string` cast takes text, not a list.
        return $model->hasCast($field) && ! $model->hasCast($field, ['string', 'encrypted']) ? $rows : json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * The lines as one text, for the cell, the export, and the history:
     * "Cable, 3, Box; Fuse, 2, Can". A boolean shows its label when it is on.
     *
     * @param  array<string, mixed>  $col
     */
    public static function text(array $col, mixed $value): string
    {
        $fields = self::parse($col['colsRepeater'] ?? null)['fields'];
        $lines = [];
        foreach (self::rows($col, $value) as $row) {
            $shown = [];
            foreach ($fields as $field) {
                $cell = $row[$field['name']];
                if ($cell !== null && $cell !== false) {
                    $shown[] = match (true) {
                        $cell === true => $field['label'],
                        is_float($cell) => (string) json_encode($cell),
                        $field['type'] === 'select' => array_column($field['options'] ?? [], 'label', 'value')[$cell] ?? $cell,
                        $field['type'] === 'date' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $cell, $day) === 1 => "{$day[3]}/{$day[2]}/{$day[1]}",
                        default => (string) $cell,
                    };
                }
            }
            $lines[] = implode(', ', $shown);
        }

        return implode('; ', $lines);
    }

    /** The start of the text, for a cell. */
    public static function excerpt(string $text, int $limit = 120): string
    {
        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit)).'…' : $text;
    }
}
