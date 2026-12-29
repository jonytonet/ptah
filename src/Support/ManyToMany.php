<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A many-to-many column (`colsTipo: manytomany`, 1.73.0): the tags of a
 * product, the teams of a user. The column is not in the table: the links are
 * rows of a pivot table.
 *
 *   {"colsNomeFisico": "tags", "colsTipo": "manytomany",
 *    "colsSDModel": "Tag", "colsSDLabel": "name",
 *    "colsPivotTable": "product_tag", "colsPivotForeign": "product_id", "colsPivotRelated": "tag_id"}
 *
 * Without the `colsPivot*` keys, `colsNomeFisico` is the name of a
 * `belongsToMany` relation of the model.
 */
final class ManyToMany
{
    public const PIVOT_KEYS = ['colsPivotTable', 'colsPivotForeign', 'colsPivotRelated'];

    /** Most links a cell draws; the others are a "+3". */
    private const SHOWN = 5;

    /** @param  array<string, mixed>|null  $col */
    public static function is(?array $col): bool
    {
        return ($col['colsTipo'] ?? '') === 'manytomany';
    }

    /**
     * The name of the relation, ready for with() and whereHas(), or null when
     * the config does not say enough.
     *
     * @param  array<string, mixed>  $col
     */
    public static function relation(Model $model, array $col): ?string
    {
        $field = (string) ($col['colsNomeFisico'] ?? '');
        $pivot = array_map(static fn (string $key): string => is_string($col[$key] ?? null) ? trim($col[$key]) : '', self::PIVOT_KEYS);

        if (implode('', $pivot) === '') {
            return self::declares($model, $field) ? $field : null;
        }

        $class = self::relatedClass($col);
        $key = self::option($col, 'colsSDValor', 'id');
        if ($class === null || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $field) !== 1
            || array_filter([...$pivot, $key], static fn (string $name): bool => ! SqlIdentifier::isSafe($name)) !== []) {
            return null;
        }

        // Written again on every use: another screen of the same model may
        // have a column with this name and another pivot table.
        $name = 'ptah_links_'.$field;
        $model::resolveRelationUsing($name, static fn (Model $m): BelongsToMany => $m->belongsToMany($class, $pivot[0], $pivot[1], $pivot[2], null, $key, $name));

        return $name;
    }

    /** Whether the model has a `belongsToMany` method with this name. */
    public static function declares(Model $model, string $field): bool
    {
        if ($field === '' || ! method_exists($model, $field)) {
            return false;
        }

        $method = new \ReflectionMethod($model, $field);
        if (! $method->isPublic() || $method->isStatic() || $method->getNumberOfRequiredParameters() > 0) {
            return false;
        }

        // The declared type says it without running the method.
        $type = $method->getReturnType();
        if ($type instanceof \ReflectionNamedType) {
            return is_a($type->getName(), BelongsToMany::class, true);
        }

        return str_starts_with($method->getDeclaringClass()->getName(), 'Illuminate\\') ? false : $model->{$field}() instanceof BelongsToMany;
    }

    /**
     * The model and the value column of the options, from the relation.
     *
     * @param  array<string, mixed>  $col
     * @return array{model: class-string<Model>, value: string}|null
     */
    public static function source(Model $model, array $col): ?array
    {
        $name = self::relation($model, $col);
        $relation = $name === null ? null : $model->{$name}();

        return $relation instanceof BelongsToMany ? ['model' => $relation->getRelated()::class, 'value' => $relation->getRelatedKeyName()] : null;
    }

    /**
     * The relations to load with the rows.
     *
     * @param  array<string, mixed>  $col
     * @return list<string>
     */
    public static function eager(Model $model, array $col): array
    {
        $name = self::relation($model, $col);
        if ($name === null) {
            return [];
        }
        $label = self::option($col, 'colsSDLabel', 'name');

        return [str_contains($label, '.') ? $name.'.'.substr($label, 0, (int) strrpos($label, '.')) : $name];
    }

    /**
     * The links of a record, by label.
     *
     * @param  array<string, mixed>  $col
     * @return list<array{value: string, label: string}>
     */
    public static function linked(Model $record, array $col): array
    {
        $eager = self::eager($record, $col);
        if ($eager === [] || ! $record->exists) {
            return [];
        }

        $record->loadMissing($eager);
        $label = self::option($col, 'colsSDLabel', 'name');
        $mask = self::option($col, 'colsSDMaskOne', 'defaultMask');
        $relation = (string) self::relation($record, $col);
        $key = $record->{$relation}()->getRelatedKeyName();

        $items = [];
        foreach ($record->getRelation($relation) as $related) {
            $value = Scalar::text(Scalar::of($related->getAttribute($key)));
            $text = data_get($related, $label);
            $text = Scalar::text(Scalar::of($mask === 'defaultMask' ? $text : SearchDropdownMask::format($text, $mask)));
            $items[$value] = ['value' => $value, 'label' => $text === '' ? $value : $text];
        }
        usort($items, static fn (array $a, array $b): int => strcmp(mb_strtolower($a['label']), mb_strtolower($b['label'])) ?: strcmp($a['value'], $b['value']));

        return $items;
    }

    /**
     * What the form sends: a list of values, or of `{value, label}`.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function items(mixed $value): array
    {
        $items = [];
        foreach (is_array($value) ? $value : [$value] as $item) {
            $id = trim(Scalar::text(is_array($item) ? ($item['value'] ?? null) : $item));
            if ($id !== '') {
                $label = is_array($item) ? Scalar::text($item['label'] ?? null) : '';
                $items[$id] ??= ['value' => $id, 'label' => $label === '' ? $id : $label];
            }
        }

        return array_values($items);
    }

    /** @return list<string> */
    public static function values(mixed $value): array
    {
        return array_column(self::items($value), 'value');
    }

    public static function text(mixed $value): string
    {
        return implode(', ', array_column(self::items($value), 'label'));
    }

    /**
     * The links as the listing draws them.
     *
     * @param  list<array{value: string, label: string}>  $items
     */
    public static function html(array $items, bool $all): string
    {
        if ($items === []) {
            return '';
        }

        $shown = $all ? $items : array_slice($items, 0, self::SHOWN);
        $rest = array_slice($items, count($shown));
        $out = implode('', array_map(static fn (array $item): string => '<span class="ptah-tag">'.e($item['label']).'</span>', $shown));
        if ($rest !== []) {
            $out .= '<span class="ptah-tag ptah-tag--more" title="'.e(self::text($rest)).'">+'.count($rest).'</span>';
        }

        return '<span class="ptah-tags">'.$out.'</span>';
    }

    /**
     * @param  array<string, mixed>  $col
     * @return class-string<Model>|null
     */
    private static function relatedClass(array $col): ?string
    {
        $name = str_replace('/', '\\', self::option($col, 'colsSDModel', ''));
        foreach ($name === '' ? [] : [$name, 'App\\Models\\'.$name] as $class) {
            if (is_a($class, Model::class, true)) {
                return $class;
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $col */
    private static function option(array $col, string $key, string $default): string
    {
        $text = is_string($col[$key] ?? null) ? trim($col[$key]) : '';

        return $text === '' ? $default : $text;
    }
}
