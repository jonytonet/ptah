<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Whether a row action shows for one row (1.70.0) — `actionVisibleWhen` on a
 * `colsTipo: action` column:
 *
 *   - a list of rules `{field, condition, value}`, ANDed. The conditions are
 *     the `contitionStyles` ones (StyleRule) plus `in` and `not in`, whose
 *     value is a list (or "a,b");
 *   - or `"@App\CrudActions\CanSettle"`: a class with `__invoke(Model $row): bool`.
 *
 * Fails closed: a field the row does not have, a column denied to the user or
 * hidden by the model, an unknown condition, a missing class or one that
 * throws — the action does not show. Hiding is a screen matter only: the
 * application still validates the action on the server.
 *
 * `actionWhenHidden: "disable"` draws it disabled instead, with
 * `actionDisabledReason` (or a default text) as the reason.
 */
final class ActionVisibility
{
    public const SHOW = 'show';

    public const HIDE = 'hide';

    public const DISABLE = 'disable';

    /** The conditions a rule accepts: StyleRule's plus the list ones. */
    public const CONDITIONS = [...StyleRule::CONDITIONS, 'in', 'not in'];

    private const ALIASES = [
        'eq' => '==', 'ne' => '!=', 'lt' => '<', 'gt' => '>', 'lte' => '<=', 'gte' => '>=',
        '=' => '==', 'always' => '*', 'any' => '*', 'true' => '*',
        'not_in' => 'not in', 'nin' => 'not in', 'notin' => 'not in',
    ];

    /** @var array<string, true> classes already reported missing (one log line each) */
    private static array $reported = [];

    /**
     * SHOW, HIDE or DISABLE for this action on this row.
     *
     * @param  array<string, mixed>  $col
     * @param  list<string>  $never  denied and hidden columns
     */
    public static function state(array $col, mixed $row, array $never = []): string
    {
        $when = $col['actionVisibleWhen'] ?? null;
        if ($when === null || $when === [] || (is_string($when) && trim($when) === '')) {
            return self::SHOW;
        }

        $visible = match (true) {
            is_string($when) => self::byClass($when, $row),
            is_array($when) => self::rules($when, $row, $never),
            default => false,
        };

        if ($visible) {
            return self::SHOW;
        }

        return ($col['actionWhenHidden'] ?? self::HIDE) === self::DISABLE ? self::DISABLE : self::HIDE;
    }

    /**
     * The reason a disabled action shows in its title.
     *
     * @param  array<string, mixed>  $col
     */
    public static function reason(array $col): string
    {
        $reason = trim((string) ($col['actionDisabledReason'] ?? ''));

        return $reason !== '' ? $reason : (string) __('ptah::ui.row_action_unavailable');
    }

    /**
     * All rules hold (AND). A single rule object counts as a list of one.
     *
     * @param  array<mixed>  $rules
     * @param  list<string>  $never
     */
    public static function rules(array $rules, mixed $row, array $never = []): bool
    {
        if (! array_is_list($rules)) {
            $rules = [$rules];
        }

        foreach ($rules as $rule) {
            if (! is_array($rule) || ! self::matches($rule, $row, $never)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  list<string>  $never
     */
    public static function matches(array $rule, mixed $row, array $never = []): bool
    {
        $field = null;
        foreach (['field', 'colsNomeFisico', 'styleField'] as $key) {
            if (is_string($rule[$key] ?? null) && trim($rule[$key]) !== '') {
                $field = trim($rule[$key]);
                break;
            }
        }

        $condition = $rule['condition'] ?? ($rule['colsOperator'] ?? '==');
        $condition = is_string($condition) ? strtolower(trim($condition)) : '';
        $condition = self::ALIASES[$condition] ?? $condition;

        if ($field === null || ! in_array($condition, self::CONDITIONS, true)) {
            return false;
        }
        if (in_array($field, $never, true)) {
            return false;
        }

        if ($row instanceof Model) {
            if (! array_key_exists($field, $row->getAttributes())) {
                return false;
            }
            $value = $row->getAttribute($field);
        } elseif (is_array($row) && array_key_exists($field, $row)) {
            $value = $row[$field];
        } elseif (is_object($row) && property_exists($row, $field)) {
            $value = $row->{$field};
        } else {
            return false;
        }

        if ($condition === StyleRule::CONDITION_ALWAYS) {
            return true; // the field is there and readable
        }

        $text = self::text($value);
        $target = array_key_exists('value', $rule) ? $rule['value'] : ($rule['colsValue'] ?? null);

        return match ($condition) {
            '==' => $text == self::text($target),
            '!=' => $text != self::text($target),
            '>' => (float) $text > (float) self::text($target),
            '<' => (float) $text < (float) self::text($target),
            '>=' => (float) $text >= (float) self::text($target),
            '<=' => (float) $text <= (float) self::text($target),
            'in' => in_array($text, self::list($target), true),
            default => ! in_array($text, self::list($target), true), // 'not in'
        };
    }

    private static function byClass(string $when, mixed $row): bool
    {
        if (! str_starts_with(trim($when), '@')) {
            return false; // only "@Class" names a class
        }
        $class = ltrim(ltrim(trim($when), '@'), '\\');

        if ($class === '' || ! class_exists($class)) {
            if (! isset(self::$reported[$class])) {
                self::$reported[$class] = true;
                Log::warning('Ptah actionVisibleWhen: class not found — the action stays hidden', ['class' => $class]);
            }

            return false;
        }

        try {
            $decider = app($class);

            return is_callable($decider) && (bool) $decider($row);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** As `contitionStyles` compares: the value as text (true → "1", false/null → ""). */
    private static function text(mixed $value): string
    {
        $value = Scalar::of($value);

        return match (true) {
            is_bool($value) => $value ? '1' : '',
            is_scalar($value) => (string) $value,
            $value instanceof \Stringable => (string) $value,
            default => '',
        };
    }

    /** @return list<string> */
    private static function list(mixed $target): array
    {
        if ($target === null) {
            return [];
        }
        if (is_string($target)) {
            $target = explode(',', $target);
        }
        if (! is_array($target)) {
            $target = [$target];
        }

        return array_values(array_map(fn ($v) => trim(self::text($v)), $target));
    }
}
