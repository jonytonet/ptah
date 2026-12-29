<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Ptah\Support\ActionVisibility;
use Ptah\Support\ExportCell;
use Ptah\Support\IconClass;
use Ptah\Support\ManyToMany;
use Ptah\Support\MenuAccess;
use Ptah\Support\PtahMask;
use Ptah\Support\Repeater;
use Ptah\Support\RichText;
use Ptah\Support\RowTemplate;
use Ptah\Support\SafeUrl;
use Ptah\Support\Scalar;
use Ptah\Support\ServerOnly;
use Ptah\Support\StyleRule;
use Ptah\Support\StyleTemplate;
use Ptah\Support\UploadDisk;

/**
 * Cell rendering, row styling, helper formatters and custom method resolution.
 * Any user-visible text produced here uses trans() so it can be localised.
 */
trait HasCrudRenderers
{
    // ── Permission identifier ──────────────────────────────────────────────────

    /**
     * Returns the default permission identifier for the screen.
     * E.g. "products.index", "purchase.orders.index"
     */
    #[ServerOnly]
    public function getDefaultPermissionIdentifier(): string
    {
        $model = str_replace(['/', '\\'], '.', strtolower($this->model));

        return $model.'.index';
    }

    // ── Cell formatting ────────────────────────────────────────────────────────

    /**
     * Formats a cell value according to the column configuration.
     * Applies colsRenderer DSL, colsRelacaoNested (dot notation),
     * colsRelacao/colsRelacaoExibe, colsHelper (legacy), colsMetodoCustom,
     * and select map in that order.
     */
    #[ServerOnly]
    public function formatCell(array $col, mixed $row): string
    {
        // Never the stored hash, whatever the column's other keys say (1.48.0).
        if (($col['colsTipo'] ?? '') === 'password') {
            return '••••••';
        }

        $value = $this->getCellValue($col, $row);

        // colsMetodoCustom has maximum priority
        if (! empty($col['colsMetodoCustom'])) {
            $result = $this->resolveCustomMethod($col['colsMetodoCustom'], $row, $value);

            // The method did not run (bad pattern, missing class/method, an
            // exception): the plain value, escaped exactly once — whatever
            // colsMetodoRaw says, since raw only trusts the method's OUTPUT
            // (1.69.1: it was escaped twice, or not at all with raw).
            if ($result === null) {
                return e((string) Scalar::of($value));
            }

            // colsMetodoRaw: true → returns raw HTML (explicit opt-in, trusts developer)
            return ($col['colsMetodoRaw'] ?? false) ? $result : e($result);
        }

        // Nested dot notation: "address.city.name" → data_get($row, 'address.city.name')
        if (! empty($col['colsRelacaoNested'])) {
            $value = $this->resolveNestedValue($row, $col['colsRelacaoNested']);
        } elseif (! empty($col['colsRelacao']) && ! empty($col['colsRelacaoExibe'])) {
            $rel = $col['colsRelacao'];
            $exibe = $col['colsRelacaoExibe'];
            // A dotted colsRelacao ("a.b") is a nested relationship — descend the
            // whole chain with data_get instead of a single magic property access
            // (which would look up a literal "a.b" attribute and miss the value).
            $value = str_contains((string) $rel, '.')
                ? ($this->resolveNestedValue($row, $rel.'.'.$exibe) ?? $value)
                : ($row->{$rel}?->{$exibe} ?? $value);
        }

        // Coluna castada para enum: o valor plano (1.46.4) — todo `(string)`
        // abaixo dava 500. (O colsMetodoCustom acima recebe o enum como e.)
        $value = Scalar::of($value);

        // Um renderer que decide o próprio rótulo tem de receber o valor CRU.
        // O caso boolean já estava resolvido aqui: aplicar o mapa colsSelect
        // antes dele entregaria "Sim"/"Não" ao teste estrito de
        // renderBoolean() → sempre "Não". O diagnóstico valia igual para badge
        // e pill, que casam por `colsRendererBadges[].value` e trazem o
        // próprio `label`, e ninguém tinha estendido: numa coluna
        // `select` + `renderer=badge` — a combinação mais comum de qualquer
        // CRUD — o flip entregava "Ativo" onde o badge procurava "active",
        // nada casava, e a célula saía num badge CINZA com o rótulo certo. Sem
        // erro e sem log, que é o pior desfecho possível: a coluna está lá.
        // Espelha o mapa legado de applyCellRenderer() (colsHelper 'yesOrNot').
        $rendererOwnsLabel = in_array($col['colsRenderer'] ?? '', ['boolean', 'badge', 'pill'], true)
            || (empty($col['colsRenderer']) && ($col['colsHelper'] ?? '') === 'yesOrNot');

        // Select: convert value to mapped label
        if (($col['colsTipo'] ?? '') === 'select' && ! empty($col['colsSelect']) && ! $rendererOwnsLabel) {
            $flip = array_flip($col['colsSelect']);
            $value = $flip[(string) $value] ?? $value;
        }

        // The list shows a formatted text in one line, with only bold, italic and
        // underline (1.74.0). A renderer gets the text without any tag.
        $inline = null;
        if (($col['colsTipo'] ?? '') === 'richtext' && is_scalar($value)) {
            if (empty($col['colsRenderer']) && empty($col['colsHelper'])) {
                $inline = RichText::inline((string) $value, empty($col['_wholeText']) ? 120 : null);
            }
            $value = RichText::text((string) $value);
        }

        if (Repeater::is($col)) {
            $value = Repeater::text($col, $value);
            $value = empty($col['_wholeText']) ? Repeater::excerpt($value) : $value;
        }

        $rendered = ManyToMany::is($col) && $row instanceof Model && empty($col['colsRenderer']) && empty($col['colsHelper'])
            ? ManyToMany::html(ManyToMany::linked($row, $col), ! empty($col['_wholeText']))
            : $inline ?? $this->applyCellRenderer($col, $value, $row);

        // Optional icon and style wrappers configurable per column
        $cellIcon = ! empty($col['colsCellIcon']) ? '<span class="'.e(IconClass::normalize((string) $col['colsCellIcon'])).' mr-1"></span>' : '';
        // The cell style takes the same `{{column}}` placeholders as a row rule —
        // and this is the one the Tags case actually wants, because the colour
        // belongs to the badge, not to the whole row. An unsafe or missing value
        // drops the style and keeps the icon and class: those carry no value
        // from the row and have nothing to be wrong about.
        $cellStyle = '';

        if (! empty($col['colsCellStyle'])) {
            $resolvedCellStyle = StyleTemplate::resolve((string) $col['colsCellStyle'], $row);

            if ($resolvedCellStyle !== null && $resolvedCellStyle !== '') {
                $cellStyle = ' style="'.e($resolvedCellStyle).'"';
            }
        }
        $cellClass = ! empty($col['colsCellClass']) ? ' '.e($col['colsCellClass']) : '';

        if ($cellIcon || $cellStyle || $cellClass) {
            // Inside a flex box each tag would be an item, without the spaces between them.
            $rendered = $inline !== null && str_contains($inline, '<') ? '<span>'.$inline.'</span>' : $rendered;

            return "<span{$cellStyle} class=\"inline-flex items-center{$cellClass}\">{$cellIcon}{$rendered}</span>";
        }

        return $rendered;
    }

    /** @var array<string, string|null> colsRelacaoLink => the page it opens, or null when this user may not */
    private array $relationPages = [];

    /**
     * The cell as the listing draws it: formatCell(), as a link to the related
     * record when the column names its screen (1.73.0, `colsRelacaoLink`).
     *
     *   {"colsNomeFisico": "client_id", "colsRelacao": "client",
     *    "colsRelacaoExibe": "name", "colsRelacaoLink": "clients"}
     *
     * The page opens filtered on that record (`?f[id]=`). It stays plain text
     * with no key, without permission on that screen, and when the cell already
     * has a link of its own. Exports and print call formatCell(): no link.
     */
    #[ServerOnly]
    public function listingCell(array $col, mixed $row): string
    {
        $html = $this->formatCell($col, $row);
        $target = $col['colsRelacaoLink'] ?? '';

        if (ManyToMany::is($col) || ! is_string($target) || trim($target) === '' || trim(strip_tags($html)) === '' || stripos($html, '<a ') !== false) {
            return $html;
        }

        $key = Scalar::of($this->getCellValue($col, $row));
        if ((! is_int($key) && ! is_string($key)) || ! preg_match('/^[A-Za-z0-9_-]+$/', (string) $key) || (string) $key === '0') {
            return $html;
        }

        $page = $this->relationPages[$target] ??= $this->relationPage($target) ?? '';

        return $page === '' ? $html : '<a href="'.e($page.'?f[id]='.$key).'" class="ptah-rel-link" onclick="event.stopPropagation()">'.$html.'</a>';
    }

    /** The URL of a related screen, or null when it is not a page of this application this user may open. */
    private function relationPage(string $target): ?string
    {
        $path = trim(trim($target), '/');

        // A path of this application only: a scheme or a host is not one.
        return preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$#', $path) && app(MenuAccess::class)->allowsUrl('/'.$path)
            ? url($path)
            : null;
    }

    // ── Row style ──────────────────────────────────────────────────────────────

    /**
     * Returns the inline style for a row based on contitionStyles.
     * Reads the persisted key (typo intentional — the runtime contract, see
     * StyleRule) with the correctly-spelled conditionStyles as a read alias.
     */
    #[ServerOnly]
    public function getRowStyle(mixed $row): string
    {
        $styles = $this->crudConfig['contitionStyles'] ?? $this->crudConfig['conditionStyles'] ?? [];

        foreach ($styles as $style) {
            $rule = StyleRule::normalize($style);

            if ($rule === null) {
                continue;
            }

            $field = $rule['field'];
            $condition = $rule['condition'];
            $target = $rule['value'];
            $css = $rule['style'];

            $rowValue = Scalar::of($row instanceof Model
                ? $row->getAttribute($field)
                : ($row[$field] ?? null));

            // Field does not exist on the model — silently skip
            if ($rowValue === null && $row instanceof Model && ! array_key_exists($field, $row->getAttributes())) {
                continue;
            }

            $match = match ($condition) {
                // No test: the rule paints every row. See StyleRule::CONDITION_ALWAYS.
                StyleRule::CONDITION_ALWAYS => true,
                '==' => (string) $rowValue == (string) $target,
                '!=' => (string) $rowValue != (string) $target,
                '>' => (float) $rowValue > (float) $target,
                '<' => (float) $rowValue < (float) $target,
                '>=' => (float) $rowValue >= (float) $target,
                '<=' => (float) $rowValue <= (float) $target,
                default => false,
            };

            if (! $match) {
                continue;
            }

            // `{{column}}` in the style reads from THIS row. A placeholder that
            // cannot be resolved to a safe colour drops the rule rather than the
            // placeholder: a half-substituted declaration is a rule the author
            // never wrote. Falling through to the next rule is deliberate — a
            // row whose colour column is empty should still get whatever plain
            // rule comes after.
            $resolved = StyleTemplate::resolve($css, $row);

            if ($resolved === null) {
                continue;
            }

            return $resolved;
        }

        return '';
    }

    // ── Renderer DSL ───────────────────────────────────────────────────────────

    /**
     * Applies the configured renderer to a column value.
     * Routes to specific render* methods per colsRenderer.
     * Maintains backwards compatibility with the legacy colsHelper key.
     */
    protected function applyCellRenderer(array $col, mixed $value, mixed $row): string
    {
        $renderer = $col['colsRenderer'] ?? null;

        // Legacy compat: map colsHelper to renderer
        if (! $renderer && ! empty($col['colsHelper'])) {
            $renderer = match ($col['colsHelper']) {
                'dateFormat' => 'date',
                'dateTimeFormat' => 'datetime',
                'currencyFormat' => 'money',
                'yesOrNot' => 'boolean',
                'flagChannel' => 'badge',
                default => null,
            };

            // badge via compat — delegate to flagChannel helper
            if ($renderer === 'badge') {
                return $this->helperFlagChannel($value);
            }
        }

        if (! $renderer) {
            return e((string) ($value ?? ''));
        }

        return match ($renderer) {
            'badge' => $this->renderBadge($col, $value),
            'pill' => $this->renderPill($col, $value),
            'boolean' => $this->renderBoolean($col, $value),
            'money' => $this->renderMoney($col, $value),
            // colsRendererFormat: perguntado pelo wizard desde sempre, ignorado
            // ate a 1.41.4 (a listagem usava d/m/Y fixo).
            'date' => $this->helperDateFormat($value, $this->rendererDateFormat($col)),
            'datetime' => $this->helperDateTimeFormat($value, $this->rendererDateFormat($col)),
            'link' => $this->renderLink($col, $value, $row),
            'image' => $this->renderImage($col, $value),
            'truncate' => $this->renderTruncate($col, $value),
            'number' => $this->renderNumber($col, $value),
            'progress' => $this->renderProgress($col, $value),
            'rating' => $this->renderRating($col, $value),
            'color' => $this->renderColor($value),
            'code' => $this->renderCode($value),
            'filesize' => $this->renderFilesize($value),
            'duration' => $this->renderDuration($col, $value),
            'qrcode' => $this->renderQrcode($col, $value),
            default => e((string) ($value ?? '')),
        };
    }

    // ── Individual renderers ───────────────────────────────────────────────────

    /**
     * Renders a coloured badge based on a value map.
     * Config: colsRendererBadges => [{value, label, color, icon?}]
     */
    protected function renderBadge(array $col, mixed $value): string
    {
        return $this->renderBadgeShape($col, $value, 'rounded-md px-2 py-0.5 text-xs font-medium');
    }

    /**
     * The badge entry that describes a value, or null when none does.
     *
     * Matched against the RAW column value first — that is what
     * `colsRendererBadges[].value` means, and what every documented example
     * configures. Then, as a SECOND pass, against the value's `colsSelect`
     * label: while the flip above was still applied to badges, the only
     * configuration that worked on a select column was one keyed by the label,
     * and that is what hosts wrote (and what
     * `badge_on_a_select_column_still_uses_the_mapped_label()` pinned down as
     * the contract). Widening the match keeps both alive. Narrowing it to the
     * raw value alone would turn their coloured badges grey with no error —
     * the same silent failure, in the opposite direction.
     *
     * @param  array<string, mixed>  $col
     * @return array<string, mixed>|null
     */
    protected function findBadgeEntry(array $col, mixed $value): ?array
    {
        $badges = $col['colsRendererBadges'] ?? [];

        if (! is_array($badges) || $badges === []) {
            return null;
        }

        $candidates = [strtolower((string) ($value ?? ''))];
        $label = $this->selectLabelFor($col, $value);

        if ($label !== null) {
            $candidates[] = strtolower($label);
        }

        foreach ($candidates as $candidate) {
            foreach ($badges as $badge) {
                if (! is_array($badge)) {
                    continue;
                }

                if (strtolower((string) ($badge['value'] ?? '')) === $candidate) {
                    return $badge;
                }
            }
        }

        return null;
    }

    /**
     * The `colsSelect` label for a value, or null when the column has no map.
     *
     * The renderers now receive the raw value, so the label they DISPLAY has
     * to be looked up here — otherwise a select column would go from showing
     * "Ativo" to showing "active" the moment its badge stopped matching.
     *
     * @param  array<string, mixed>  $col
     */
    protected function selectLabelFor(array $col, mixed $value): ?string
    {
        $map = $col['colsSelect'] ?? [];

        if (! is_array($map) || $map === []) {
            return null;
        }

        $label = array_flip(array_map(static fn (mixed $v): string => (string) $v, $map))[(string) $value] ?? null;

        return $label === null ? null : (string) $label;
    }

    /**
     * Badge and pill markup, which differed only in the shape classes.
     *
     * They were two copies of the same twenty lines, and so they carried the
     * same defect twice. One body, two shapes.
     *
     * @param  array<string, mixed>  $col
     */
    protected function renderBadgeShape(array $col, mixed $value, string $shape): string
    {
        $badge = $this->findBadgeEntry($col, $value);
        $text = $this->selectLabelFor($col, $value) ?? (string) ($value ?? '');

        if ($badge === null) {
            return '<span class="inline-flex items-center '.$shape.' '.$this->badgeColorClasses('gray').'">'.e($text).'</span>';
        }

        $label = e((string) ($badge['label'] ?? $text));
        $colorVal = (string) ($badge['color'] ?? 'gray');
        $icon = ! empty($badge['icon'])
            ? '<span class="'.e((string) $badge['icon']).' mr-1 text-[10px]"></span>'
            : '';

        if (str_starts_with($colorVal, '#') && self::isCssColor($colorVal)) {
            $hex = e($colorVal);

            // The ink is the hex darkened by .pc-hexbadge (1.68.0): the raw hex as
            // the text was 1.8:1 on a light row (#f59e0b).
            return '<span class="inline-flex items-center '.$shape.' pc-hexbadge" style="--pb:'.$hex.'">'.$icon.$label.'</span>';
        }

        $color = $this->badgeColorClasses($colorVal);

        return '<span class="inline-flex items-center '.$shape.' '.$color.'">'.$icon.$label.'</span>';
    }

    /**
     * Soft background + ring badge palette (current Tailwind UI idiom).
     * Shared by badge, pill and boolean renderers.
     */
    protected function badgeColorClasses(string $color): string
    {
        return match (strtolower($color)) {
            'green', 'success' => 'bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20',
            'yellow', 'warning' => 'bg-yellow-50 text-yellow-800 ring-1 ring-inset ring-yellow-600/20',
            'red', 'danger' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/10',
            'blue', 'info' => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-700/10',
            'indigo', 'primary' => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-700/10',
            'purple' => 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-700/10',
            'pink' => 'bg-pink-50 text-pink-700 ring-1 ring-inset ring-pink-700/10',
            default => 'bg-gray-50 text-gray-600 ring-1 ring-inset ring-gray-500/10',
        };
    }

    /**
     * Renders a rounded pill badge based on a value map.
     * Config: colsRendererBadges => [{value, label, color, icon?}]
     */
    protected function renderPill(array $col, mixed $value): string
    {
        return $this->renderBadgeShape($col, $value, 'rounded-full px-2.5 py-0.5 text-xs font-semibold');
    }

    /**
     * Renders a boolean value as a Yes/No badge.
     * Config: colsRendererBoolTrue, colsRendererBoolFalse
     * Falls back to ptah::ui.bool_yes / bool_no translation keys.
     */
    protected function renderBoolean(array $col, mixed $value): string
    {
        $isTrue = in_array($value, [1, '1', 'S', 's', 'true', true, 'Y', 'y'], true);

        if ($isTrue) {
            $label = e($col['colsRendererBoolTrue'] ?? trans('ptah::ui.bool_yes'));
            $color = $this->badgeColorClasses('green');

            return "<span class=\"inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {$color}\">{$label}</span>";
        }

        $label = e($col['colsRendererBoolFalse'] ?? trans('ptah::ui.bool_no'));
        $color = $this->badgeColorClasses('gray');

        return "<span class=\"inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {$color}\">{$label}</span>";
    }

    /**
     * Renders a formatted monetary value.
     * Config: colsRendererCurrency (BRL/USD/EUR), colsRendererDecimals
     */
    protected function renderMoney(array $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $currency = $col['colsRendererCurrency'] ?? 'BRL';
        $decimals = (int) ($col['colsRendererDecimals'] ?? 2);

        // colsRendererCents (1.57.0): the column stores cents (an integer), the
        // way many systems keep money. The cell, the footer total and the group
        // subtotals all come through here.
        if ($this->ptahBool($col['colsRendererCents'] ?? false)) {
            $value = (float) $value / 100;
        }

        return match ($currency) {
            'USD' => '$ '.number_format((float) $value, $decimals, '.', ','),
            'EUR' => '€ '.number_format((float) $value, $decimals, ',', '.'),
            default => 'R$ '.number_format((float) $value, $decimals, ',', '.'),
        };
    }

    /**
     * Renders a clickable hyperlink.
     * Config: colsRendererLinkTemplate (/path/%id%), colsRendererLinkLabel, colsRendererLinkNewTab
     * Supports %fieldName% placeholders for any field in the record.
     */
    protected function renderLink(array $col, mixed $value, mixed $row): string
    {
        $template = (string) ($col['colsRendererLinkTemplate'] ?? '#');
        // The text: an explicit label (which takes %value% / %field% too), else
        // the value as the column's mask shows it — a WhatsApp link read
        // `41988887777` where the column showed `(41) 98888-7777` (1.58.6).
        // The URL keeps the raw value.
        $label = isset($col['colsRendererLinkLabel']) && $col['colsRendererLinkLabel'] !== ''
            ? $this->linkPlaceholders((string) $col['colsRendererLinkLabel'], $value, $row)
            : (! empty($col['colsMask']) ? PtahMask::format((string) $col['colsMask'], $value) : $value);
        $newTab = ($col['colsRendererLinkNewTab'] ?? false)
            ? ' target="_blank" rel="noopener noreferrer"'
            : '';

        // Substitute placeholders with the RAW values, then escape the whole URL
        // once for the attribute context (avoids double-escaping and keeps the
        // scheme check below working on the real string).
        $url = $this->linkPlaceholders($template, $value, $row);

        // Esquema perigoso — escapar HTML nao neutraliza `javascript:` num
        // href. A regex que estava aqui (`/^\s*(javascript|data|vbscript):/i`)
        // nao lia a URL como o navegador le: o parser WHATWG remove TAB e
        // quebra de linha de QUALQUER posicao, entao `java\tscript:` passava.
        $url = SafeUrl::sanitize($url);

        return '<a href="'.e($url).'"'.$newTab.' class="text-indigo-600 hover:text-indigo-800 hover:underline font-medium">'.e((string) $label).'</a>';
    }

    /**
     * %value% and %field% of the row, RAW, in a link template or label.
     *
     * A denied column (see ColumnPermissionService) is never substituted, even
     * though the row itself was fetched from the DB (the ATTRIBUTE, not the
     * column, is what is gated) — the template is config-driven, so any
     * %field% it names is trusted to be public.
     */
    protected function linkPlaceholders(string $template, mixed $value, mixed $row): string
    {
        $out = str_replace('%value%', Scalar::text($value), $template);

        if ($row instanceof Model) {
            foreach ($row->getAttributes() as $k => $v) {
                if (in_array($k, $this->deniedColumns, true)) {
                    continue;
                }
                $out = str_replace('%'.$k.'%', Scalar::text($v), $out);
            }
        }

        return $out;
    }

    /**
     * Renders a thumbnail image.
     * Config: colsRendererImageWidth, colsRendererImageHeight
     */
    protected function renderImage(array $col, mixed $value): string
    {
        if (! $value) {
            return '';
        }

        $width = (int) ($col['colsRendererImageWidth'] ?? 40);
        $height = (int) ($col['colsRendererImageHeight'] ?? $width);

        // The column's disk (colsUploadDisk, 1.55.0); an absolute value as it is.
        $v = UploadDisk::url($col, (string) $value);

        return '<img src="'.e($v)."\" width=\"{$width}\" height=\"{$height}\" class=\"rounded object-cover inline-block\" loading=\"lazy\" />";
    }

    /**
     * Renders truncated text with a hover tooltip for the full value.
     * Config: colsRendererMaxChars (default 50)
     */
    protected function renderTruncate(array $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $max = (int) ($col['colsRendererMaxChars'] ?? 50);
        $str = (string) $value;

        if (mb_strlen($str) <= $max) {
            return e($str);
        }

        $truncated = mb_substr($str, 0, $max).'…';

        return '<span title="'.e($str).'" class="cursor-help">'.e($truncated).'</span>';
    }

    /**
     * Renders a number formatted with locale-aware thousand/decimal separators.
     * Config: colsRendererDecimals (default 2), colsRendererLocale (default pt-BR)
     */
    protected function renderNumber(array $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $decimals = (int) ($col['colsRendererDecimals'] ?? 2);
        $locale = $col['colsRendererLocale'] ?? 'pt-BR';

        return $locale === 'pt-BR'
            ? number_format((float) $value, $decimals, ',', '.')
            : number_format((float) $value, $decimals, '.', ',');
    }

    /**
     * Renders a visual progress bar (0–100 by default).
     * Config: colsRendererMax (default 100), colsRendererColor (green|blue|red|yellow|purple|indigo)
     */
    protected function renderProgress(array $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $max = (float) ($col['colsRendererMax'] ?? 100);
        $pct = $max > 0 ? min(100, round((float) $value * 100 / $max)) : 0;
        $colorKey = $col['colsRendererColor'] ?? 'blue';
        $bgBar = match ($colorKey) {
            'green' => 'bg-green-500',
            'red' => 'bg-red-500',
            'yellow' => 'bg-yellow-500',
            'purple' => 'bg-purple-500',
            'indigo' => 'bg-indigo-500',
            default => 'bg-blue-600',
        };

        return '<div class="flex items-center gap-2">'
            .'<div class="flex-1 h-2 bg-gray-200 rounded-full overflow-hidden">'
            ."<div class=\"{$bgBar} h-full rounded-full\" style=\"width:{$pct}%\"></div>"
            .'</div>'
            ."<span class=\"text-xs text-gray-600 tabular-nums w-9 text-right\">{$pct}%</span>"
            .'</div>';
    }

    /**
     * Renders a star rating (1–N stars).
     * Config: colsRendererMax (default 5)
     */
    protected function renderRating(array $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $max = (int) ($col['colsRendererMax'] ?? 5);
        $score = (float) $value;
        $html = '<span class="inline-flex items-center gap-0.5" aria-label="'.e($score).' of '.$max.'">';
        for ($i = 1; $i <= $max; $i++) {
            if ($score >= $i) {
                $html .= '<svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
            } elseif ($score >= $i - 0.5) {
                $html .= '<svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0L6.6 15.207c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" clip-path="inset(0 50% 0 0)"/></svg>';
            } else {
                $html .= '<svg class="w-4 h-4 text-gray-300" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
            }
        }

        return $html.'</span>';
    }

    /**
     * Renders a hex colour swatch with the colour code alongside.
     * E.g. value "#FF5733" → ■ #FF5733
     */
    protected function renderColor(mixed $value): string
    {
        if (! $value) {
            return '';
        }
        // e() impede sair do atributo, nao impede declarar CSS: um valor de
        // coluna `#000;position:fixed;inset:0;background:url(...)` cobria a
        // pagina inteira (auditoria de 28/09/2026, 1.41.9). So uma cor entra
        // no style; o resto sai so como texto.
        $hex = e((string) $value);

        if (! self::isCssColor((string) $value)) {
            return '<code class="text-xs font-mono text-gray-700">'.$hex.'</code>';
        }

        return '<span class="inline-flex items-center gap-1.5">'
            ."<span class=\"inline-block rounded border border-gray-300\" style=\"width:16px;height:16px;background:{$hex};flex-shrink:0\"></span>"
            ."<code class=\"text-xs font-mono text-gray-700\">{$hex}</code>"
            .'</span>';
    }

    /**
     * Renders text as a monospace code snippet.
     */
    protected function renderCode(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return '<code class="text-xs font-mono bg-gray-100 text-gray-800 px-1.5 py-0.5 rounded border border-gray-200">'
            .e((string) $value).'</code>';
    }

    /**
     * Renders a human-readable file size (field value in bytes).
     * E.g. 1536000 → "1.5 MB"
     */
    protected function renderFilesize(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $bytes = (float) $value;
        if ($bytes < 1_024) {
            return ExportCell::number($bytes, 0).' B';
        }
        if ($bytes < 1_048_576) {
            return ExportCell::number($bytes / 1_024, 1).' KB';
        }
        if ($bytes < 1_073_741_824) {
            return ExportCell::number($bytes / 1_048_576, 1).' MB';
        }

        return ExportCell::number($bytes / 1_073_741_824, 2).' GB';
    }

    /**
     * Renders a human-readable duration.
     * Config: colsRendererDurationUnit (minutes|seconds, default minutes)
     * E.g. 95 minutes → "1h 35min"
     */
    protected function renderDuration(array $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $unit = $col['colsRendererDurationUnit'] ?? 'minutes';
        $seconds = $unit === 'seconds' ? (int) $value : (int) $value * 60;
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        if ($h > 0 && $unit !== 'seconds') {
            return "{$h}h {$m}min";
        }
        if ($h > 0) {
            return "{$h}h {$m}min {$s}s";
        }
        if ($m > 0) {
            return "{$m}min".($s > 0 ? " {$s}s" : '');
        }

        return "{$s}s";
    }

    /**
     * Renders a QR code via qrcode.js (CDN) using Alpine.js for client-side generation.
     * Config: colsRendererQrSize (default 64, in px)
     */
    protected function renderQrcode(array $col, mixed $value): string
    {
        if (! $value) {
            return '';
        }
        $size = (int) ($col['colsRendererQrSize'] ?? 64);
        // Carry the value in a data- attribute (HTML-attribute-escaped) and read it
        // in JS via $el.dataset.qr. Interpolating e($value) INTO a JS string literal
        // is unsafe: the HTML parser decodes &#039; back to ' before Alpine runs,
        // letting the value break out of the quotes → DOM XSS.
        $escaped = e((string) $value);

        return "<span x-data x-init=\"\$nextTick(() => { if(window.QRCode) new QRCode(\$el.querySelector('div'), {text: \$el.dataset.qr, width:{$size}, height:{$size}, colorDark:'#1a1a1a', colorLight:'#fff'}); })\" data-qr=\"{$escaped}\">"
            ."<div title=\"{$escaped}\"></div>"
            .'</span>';
    }

    // ── Helpers and formatters ─────────────────────────────────────────────────

    /**
     * Resolves a nested value via dot notation using Laravel's data_get().
     * Supports: "address.city.name", "items.0.price", objects, arrays, null-safe.
     */
    protected function resolveNestedValue(mixed $row, string $path): mixed
    {
        return data_get($row, $path);
    }

    /**
     * Dispatches to the appropriate helper formatter by name.
     */
    protected function applyHelper(string $helper, mixed $value): mixed
    {
        return match ($helper) {
            'dateFormat' => $this->helperDateFormat($value),
            'dateTimeFormat' => $this->helperDateTimeFormat($value),
            'currencyFormat' => $this->helperCurrencyFormat($value),
            'yesOrNot' => $this->helperYesOrNot($value),
            'flagChannel' => $this->helperFlagChannel($value),
            default => $value,
        };
    }

    /**
     * Formats a value as a locale date (d/m/Y).
     */
    protected function helperDateFormat(mixed $value, ?string $format = null): string
    {
        if (! $value) {
            return '';
        }
        try {
            // Escapado: o formato vem da config e a saida vai para `{!! !!}`.
            return e(Carbon::parse($value)->format($format ?? 'd/m/Y'));
        } catch (\Throwable) {
            // Escapado: a saida do formatCell vai para `{!! !!}`, e numa coluna
            // de texto renderizada como data o parse falha com o valor cru —
            // `<img src=x onerror=...>` saia como HTML.
            return e((string) $value);
        }
    }

    /**
     * Formats a value as a locale date-time (d/m/Y H:i).
     */
    protected function helperDateTimeFormat(mixed $value, ?string $format = null): string
    {
        if (! $value) {
            return '';
        }
        try {
            return e(Carbon::parse($value)->format($format ?? 'd/m/Y H:i'));
        } catch (\Throwable) {
            // Escapado: a saida do formatCell vai para `{!! !!}`, e numa coluna
            // de texto renderizada como data o parse falha com o valor cru —
            // `<img src=x onerror=...>` saia como HTML.
            return e((string) $value);
        }
    }

    /**
     * Formats a value as BRL currency (R$ 1.234,56).
     */
    protected function helperCurrencyFormat(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return 'R$ '.number_format((float) $value, 2, ',', '.');
    }

    /**
     * Returns the translated "Yes" or "No" label for a truthy/falsy value.
     * Truthy set: 1, '1', 'S', 'true', true.
     */
    protected function helperYesOrNot(mixed $value): string
    {
        return in_array($value, [1, '1', 'S', 'true', true], true)
            ? trans('ptah::ui.bool_yes')
            : trans('ptah::ui.bool_no');
    }

    /**
     * Renders a traffic-light channel badge (G/Y/R → Green/Yellow/Red).
     * Colours are localised via trans() keys.
     */
    protected function helperFlagChannel(mixed $value): string
    {
        return match (strtoupper((string) $value)) {
            'G' => '<span class="badge" style="background:#28a745">'.trans('ptah::ui.flag_green').'</span>',
            'Y' => '<span class="badge" style="background:#ffc107;color:#000">'.trans('ptah::ui.flag_yellow').'</span>',
            'R' => '<span class="badge" style="background:#dc3545">'.trans('ptah::ui.flag_red').'</span>',
            // Escape the fallback — this value is row data echoed via {!! !!} in the
            // table/cards/print views, so an unescaped return would be stored XSS.
            default => e((string) $value),
        };
    }

    // ── Custom method resolver ─────────────────────────────────────────────────

    /**
     * Resolves and calls the pattern "Namespace\Class\Method(%field1%, %field2%, 'literal')"
     * defined in colsMetodoCustom.
     *
     * Syntax:
     *   "Path\Service\method(%field%)"                          → 1 argument
     *   "Path\Service\method(%field1%, %field2%, 'literal')"    → N arguments
     *
     * The prefix "App\Services\" is added automatically.
     * Returns the method's result as a string, or null when it did not run
     * (bad pattern, missing class or method, an exception) — formatCell()
     * then shows the escaped value. Use colsMetodoRaw: true for raw HTML output.
     */
    protected function resolveCustomMethod(string $pattern, mixed $row, mixed $value): ?string
    {
        if (! preg_match('/^(.+)\\\\(\w+)\((.*)\)$/', $pattern, $m)) {
            return null;
        }

        $classPath = $m[1];
        $method = $m[2];
        $paramStr = trim($m[3]);

        $args = $paramStr !== ''
            ? array_map(function (string $token) use ($row): mixed {
                $token = trim($token);

                // %fieldName% → field value from the record. A denied column
                // (see ColumnPermissionService) resolves to '' rather than
                // the real attribute — colsMetodoCustom is config-driven, so
                // any %field% it names is trusted to be public.
                if (preg_match('/^%([\w\.]+)%$/', $token, $pm)) {
                    $f = $pm[1];

                    if (in_array($f, $this->deniedColumns, true)) {
                        return '';
                    }

                    return $row instanceof Model
                        ? ($row->getAttribute($f) ?? data_get($row, $f) ?? '')
                        : ($row[$f] ?? '');
                }

                // Single-quoted string literal: 'value' → value
                if (preg_match("/^'(.*)'$/s", $token, $pm)) {
                    return $pm[1];
                }

                // Double-quoted string literal: "value" → value
                if (preg_match('/^"(.*)"$/s', $token, $pm)) {
                    return $pm[1];
                }

                // Numeric
                if (is_numeric($token)) {
                    return $token + 0;
                }

                return $token;
            }, str_getcsv($paramStr))
            : [];

        $class = 'App\\Services\\'.str_replace('/', '\\', $classPath);

        try {
            if (class_exists($class) && method_exists($class, $method)) {
                $result = app($class)->{$method}(...$args);

                return (string) $result;
            }
        } catch (\Throwable) {
            // Fail silently: formatCell() shows the escaped value
        }

        return null;
    }

    // ── Row actions (colsTipo = action) ─────────────────────────────────────────

    /**
     * PTAH_CRUD_ROW_ACTIONS (1.64.0): 'merged' (default) — the custom actions
     * go in the fixed actions column; 'columns' — one column each, as before.
     */
    #[ServerOnly]
    public function rowActionsMerged(): bool
    {
        return config('ptah.crud.row_actions', 'merged') !== 'columns';
    }

    /**
     * The custom row actions (colsTipo 'action') this user may run, in the
     * config's order. Read from the config, not from the visible columns:
     * every action column is keyed 'id', so "hide all columns" hid them all.
     *
     * @return list<array<string, mixed>>
     */
    #[ServerOnly]
    public function customRowActions(): array
    {
        return array_values(array_filter(
            $this->crudConfig['cols'] ?? [],
            fn ($col) => is_array($col) && ($col['colsTipo'] ?? '') === 'action' && $this->rowActionAllowed($col)
        ));
    }

    /**
     * Where a click on this row goes (`configLinkLinha`) — the table, the
     * cards and the React/Vue API. `%field%` is filled like a link row action
     * (RowTemplate: URL-encoded, never a denied or $hidden column); a field
     * that comes out empty, or a row with no id, gives no link (1.70.1 —
     * `/pets/%pet_id%` was followed literally). A URL whose scheme could run
     * something is dropped (SafeUrl).
     */
    #[ServerOnly]
    public function rowLinkFor(mixed $row): ?string
    {
        $template = $this->crudConfig['configLinkLinha'] ?? null;
        $id = $row instanceof Model ? $row->getKey() : data_get($row, 'id');

        if (! is_string($template) || trim($template) === '' || ! is_scalar($id) || (string) $id === '' || (string) $id === '0') {
            return null;
        }

        $link = RowTemplate::fill($template, $row, array_merge($this->deniedColumns, $this->hiddenModelAttributes()), nullOnEmpty: true);
        $link = $link === null ? '' : SafeUrl::sanitize($link, '');

        return $link !== '' ? $link : null;
    }

    /**
     * Whether this row action shows on THIS row (1.70.0, `actionVisibleWhen`):
     * ActionVisibility::SHOW, HIDE or DISABLE. `rowActionAllowed()` decides
     * for the user; this decides for the row — a denied column or a $hidden
     * attribute never satisfies a rule.
     */
    #[ServerOnly]
    public function rowActionState(array $col, mixed $row): string
    {
        return ActionVisibility::state($col, $row, array_merge($this->deniedColumns, $this->hiddenModelAttributes()));
    }

    /**
     * Whether the signed-in user may SEE this configured row action.
     *
     * `actionPermission` was written by the CLI, the wizard and the editor —
     * whose tooltip promised "Gate name required to see this action" — and read
     * by nothing: every action showed to everyone. A `livewire` action still
     * reaches the host's method, which must check on its own; hiding the button
     * is what the setting ever promised.
     */
    #[ServerOnly]
    public function rowActionAllowed(array $col): bool
    {
        $gate = trim((string) ($col['actionPermission'] ?? ''));

        if ($gate === '') {
            return true;
        }

        // "objeto:acao" (agenda:update) e a chave do ACL do proprio ptah, com
        // o modulo de permissoes ligado — o mesmo ptah_can do `permission`
        // dos widgets. Qualquer outro valor (ou modulo desligado) e um Gate.
        if (config('ptah.modules.permissions') && function_exists('ptah_can')
            && preg_match('/^([A-Za-z0-9_.\-]+):(create|read|update|delete)$/', $gate, $m)) {
            return auth()->check() && ptah_can($m[1], $m[2]);
        }

        // Gate::forUser e nao ->can(): um Authenticatable sem o trait
        // Authorizable (GenericUser, guards customizados) nao tem can().
        return auth()->check() && Gate::forUser(auth()->user())->allows($gate);
    }

    /**
     * The confirmation text for a row action, or null when it runs directly.
     * `actionConfirm` was stored and never read, like `actionPermission`.
     */
    #[ServerOnly]
    public function rowActionConfirm(array $col): ?string
    {
        $confirm = $col['actionConfirm'] ?? false;

        if (! ($this->ptahBool($confirm) || in_array(strtolower((string) (is_bool($confirm) ? '' : $confirm)), ['true', 'yes', 'sim'], true))) {
            return null;
        }

        $message = trim((string) ($col['actionConfirmMessage'] ?? ''));

        return $message !== '' ? $message : trans('ptah::ui.row_action_confirm');
    }

    /**
     * A single CSS colour value and nothing else: `#rgb[a]`/`#rrggbb[aa]`,
     * `rgb()`/`rgba()`/`hsl()`/`hsla()` with numbers, or a named colour.
     */
    private static function isCssColor(string $value): bool
    {
        $value = trim($value);

        return preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value) === 1
            || preg_match('/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.%]+(?:\s*[,\/ ]\s*[0-9.%]+){2,3}\s*\)$/i', $value) === 1
            || preg_match('/^[a-z]{3,20}$/i', $value) === 1;
    }

    /**
     * The column's date format (`colsRendererFormat`), or null for the default.
     */
    private function rendererDateFormat(array $col): ?string
    {
        $format = trim((string) ($col['colsRendererFormat'] ?? ''));

        return $format !== '' ? $format : null;
    }

    // ── Utility ────────────────────────────────────────────────────────────────

    /**
     * Accepts both boolean (true/false) and legacy string ('S'/'N').
     * Returns true for: true, 'S', 1, '1'.
     */
    protected function ptahBool(mixed $value): bool
    {
        return $value === true || $value === 'S' || $value === 1 || $value === '1';
    }
}
