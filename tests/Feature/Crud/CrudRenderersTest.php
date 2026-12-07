<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudForm;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudRenderers;
use Ptah\Tests\TestCase;

// ── Harness exposing the public renderer API ──────────────────────────────────

class RendererHarness
{
    use HasCrudForm, HasCrudRenderers;

    public array $crudConfig = [];

    public string $model = 'Test';
}

// ── Tests ─────────────────────────────────────────────────────────────────────

/**
 * Covers HasCrudRenderers — the cell formatting DSL. The crucial property is
 * XSS safety: every user-controlled value must be escaped unless the column
 * explicitly opts into raw HTML.
 */
class CrudRenderersTest extends TestCase
{
    private RendererHarness $harness;

    protected function setUp(): void
    {
        parent::setUp();
        $this->harness = new RendererHarness;
    }

    private function format(array $col, array $row): string
    {
        return $this->harness->formatCell($col + ['colsNomeFisico' => 'field'], $row);
    }

    // ── Relationship columns ────────────────────────────────────────────────

    #[Test]
    public function nested_relation_column_descends_the_dotted_path(): void
    {
        // colsRelacao = "a.b" must be resolved with data_get, not a literal
        // magic-property lookup of "a.b" (which would render empty).
        $row = ['invoice' => ['receivingStatus' => ['name' => 'Received']]];

        $html = $this->format(
            ['colsNomeFisico' => 'invoice_id', 'colsRelacao' => 'invoice.receivingStatus', 'colsRelacaoExibe' => 'name'],
            $row,
        );

        $this->assertStringContainsString('Received', $html);
    }

    // ── XSS / escaping ────────────────────────────────────────────────────────

    #[Test]
    public function plain_values_are_html_escaped(): void
    {
        $html = $this->format([], ['field' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function badge_fallback_escapes_unmatched_values(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'badge', 'colsRendererBadges' => [['value' => 'known', 'label' => 'Known', 'color' => 'green']]],
            ['field' => '<img src=x onerror=alert(1)>'],
        );

        $this->assertStringNotContainsString('<img', $html);
    }

    #[Test]
    public function badge_label_from_config_is_escaped(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'badge', 'colsRendererBadges' => [['value' => 'x', 'label' => '<b>bold</b>', 'color' => 'green']]],
            ['field' => 'x'],
        );

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
    }

    // ── Badge / pill / boolean ────────────────────────────────────────────────

    #[Test]
    public function badge_matches_value_case_insensitively_and_applies_the_color(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'badge', 'colsRendererBadges' => [['value' => 'Active', 'label' => 'Ativo', 'color' => 'green']]],
            ['field' => 'ACTIVE'],
        );

        $this->assertStringContainsString('Ativo', $html);
        $this->assertStringContainsString('bg-green-50', $html);
        $this->assertStringContainsString('ring-green-600/20', $html);
    }

    #[Test]
    public function badge_supports_hex_colors(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'badge', 'colsRendererBadges' => [['value' => 'x', 'label' => 'X', 'color' => '#ff0000']]],
            ['field' => 'x'],
        );

        $this->assertStringContainsString('#ff0000', $html);
        $this->assertStringContainsString('style=', $html);
    }

    #[Test]
    public function boolean_renderer_recognises_truthy_variants(): void
    {
        foreach ([1, '1', 'S', 'true', true, 'Y'] as $truthy) {
            $html = $this->format(['colsRenderer' => 'boolean'], ['field' => $truthy]);
            $this->assertStringContainsString('bg-green-50', $html, var_export($truthy, true).' must render as YES');
        }

        $html = $this->format(['colsRenderer' => 'boolean'], ['field' => 0]);
        $this->assertStringContainsString('bg-gray-50', $html);
    }

    #[Test]
    public function boolean_renderer_accepts_custom_labels(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'boolean', 'colsRendererBoolTrue' => 'Enabled'],
            ['field' => 1],
        );

        $this->assertStringContainsString('Enabled', $html);
    }

    #[Test]
    public function boolean_renderer_ignores_the_select_map_via_cols_renderer(): void
    {
        // Same shape ptah:forge generates for a boolean column: colsTipo select
        // + colsSelect map. If the map were applied first, renderBoolean()'s
        // strict in_array() would never match "Sim"/"Não" → always "Não".
        $col = ['colsTipo' => 'select', 'colsSelect' => ['Sim' => '1', 'Não' => '0'], 'colsRenderer' => 'boolean'];

        foreach ([1, '1', true] as $truthy) {
            $html = $this->format($col, ['field' => $truthy]);
            $this->assertStringContainsString('bg-green-50', $html, var_export($truthy, true).' must render as YES');
        }

        foreach ([0, '0', false, null] as $falsy) {
            $html = $this->format($col, ['field' => $falsy]);
            $this->assertStringContainsString('bg-gray-50', $html, var_export($falsy, true).' must render as NO');
        }
    }

    #[Test]
    public function boolean_renderer_ignores_the_select_map_via_yes_or_not_helper(): void
    {
        // Legacy compat path: colsHelper 'yesOrNot' maps to the boolean renderer
        // inside applyCellRenderer() — the select map must still be skipped.
        $col = ['colsTipo' => 'select', 'colsSelect' => ['Sim' => '1', 'Não' => '0'], 'colsHelper' => 'yesOrNot'];

        foreach ([1, '1', true] as $truthy) {
            $html = $this->format($col, ['field' => $truthy]);
            $this->assertStringContainsString('bg-green-50', $html, var_export($truthy, true).' must render as YES');
        }

        foreach ([0, '0', false, null] as $falsy) {
            $html = $this->format($col, ['field' => $falsy]);
            $this->assertStringContainsString('bg-gray-50', $html, var_export($falsy, true).' must render as NO');
        }
    }

    #[Test]
    public function badge_on_a_select_column_still_uses_the_mapped_label(): void
    {
        // Non-regression guard: badge/pill/money on a select column must keep
        // receiving the label mapped by colsSelect (only boolean is excluded).
        $html = $this->format(
            [
                'colsTipo' => 'select',
                'colsSelect' => ['Yes' => '1', 'No' => '0'],
                'colsRenderer' => 'badge',
                'colsRendererBadges' => [['value' => 'Yes', 'label' => 'Confirmed', 'color' => 'green']],
            ],
            ['field' => '1'],
        );

        $this->assertStringContainsString('Confirmed', $html);
    }

    // ── Money / date ──────────────────────────────────────────────────────────

    #[Test]
    public function money_renderer_formats_per_currency(): void
    {
        $brl = $this->format(['colsRenderer' => 'money'], ['field' => 1234.5]);
        $this->assertStringContainsString('R$ 1.234,50', $brl);

        $usd = $this->format(['colsRenderer' => 'money', 'colsRendererCurrency' => 'USD'], ['field' => 1234.5]);
        $this->assertStringContainsString('$ 1,234.50', $usd);

        $empty = $this->format(['colsRenderer' => 'money'], ['field' => null]);
        $this->assertSame('', $empty);
    }

    #[Test]
    public function date_renderer_formats_to_brazilian_format(): void
    {
        $html = $this->format(['colsRenderer' => 'date'], ['field' => '2026-06-11']);

        $this->assertSame('11/06/2026', $html);
    }

    #[Test]
    public function date_renderer_keeps_unparseable_values(): void
    {
        $html = $this->format(['colsRenderer' => 'date'], ['field' => 'not-a-date']);

        $this->assertSame('not-a-date', $html);
    }

    #[Test]
    public function the_date_renderer_uses_the_configured_format(): void
    {
        // colsRendererFormat: perguntado pelo wizard, ignorado ate a 1.41.4.
        $this->assertSame('2026-06-11', $this->format(['colsRenderer' => 'date', 'colsRendererFormat' => 'Y-m-d'], ['field' => '2026-06-11']));
        $this->assertSame('11/06/2026 14:30', $this->format(['colsRenderer' => 'datetime'], ['field' => '2026-06-11 14:30:00']));
        $this->assertSame('14h30', $this->format(['colsRenderer' => 'datetime', 'colsRendererFormat' => 'H\hi'], ['field' => '2026-06-11 14:30:00']));
    }

    #[Test]
    public function a_configured_date_format_cannot_inject_html(): void
    {
        // O formato vem da config e a saida vai para {!! !!}.
        $html = $this->format(['colsRenderer' => 'date', 'colsRendererFormat' => '\<\b\>Y'], ['field' => '2026-06-11']);

        $this->assertSame('&lt;b&gt;2026', $html);
    }

    // ── Select map / wrappers ─────────────────────────────────────────────────

    #[Test]
    public function select_columns_map_stored_values_back_to_labels(): void
    {
        $html = $this->format(
            ['colsTipo' => 'select', 'colsSelect' => ['Yes' => '1', 'No' => '0']],
            ['field' => '1'],
        );

        $this->assertStringContainsString('Yes', $html);
    }

    #[Test]
    public function cell_class_and_icon_wrappers_are_applied(): void
    {
        $html = $this->format(
            ['colsCellClass' => 'font-bold', 'colsCellIcon' => 'bx bx-star'],
            ['field' => 'value'],
        );

        $this->assertStringContainsString('font-bold', $html);
        $this->assertStringContainsString('bx bx-star', $html);
        $this->assertStringContainsString('value', $html);
    }

    // ── Row styles ────────────────────────────────────────────────────────────

    #[Test]
    public function row_style_applies_when_the_condition_matches(): void
    {
        $this->harness->crudConfig = [
            'contitionStyles' => [
                ['field' => 'status', 'condition' => '==', 'value' => 'urgent', 'style' => 'background: red'],
                ['field' => 'amount', 'condition' => '>', 'value' => 100, 'style' => 'background: gold'],
            ],
        ];

        $this->assertSame('background: red', $this->harness->getRowStyle(['status' => 'urgent', 'amount' => 1]));
        $this->assertSame('background: gold', $this->harness->getRowStyle(['status' => 'ok', 'amount' => 500]));
        $this->assertSame('', $this->harness->getRowStyle(['status' => 'ok', 'amount' => 1]));
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: int}>
     */
    public static function rowStyleOperatorCases(): array
    {
        return [
            '==' => ['==', 10, 10],
            '!=' => ['!=', 10, 20],
            '>' => ['>', 10, 20],
            '<' => ['<', 20, 10],
            '>=' => ['>=', 10, 10],
            '<=' => ['<=', 10, 10],
        ];
    }

    #[Test]
    #[DataProvider('rowStyleOperatorCases')]
    public function row_style_matches_for_each_of_the_six_operators(string $condition, int $target, int $rowAmount): void
    {
        $this->harness->crudConfig = [
            'contitionStyles' => [
                ['field' => 'amount', 'condition' => $condition, 'value' => $target, 'style' => 'color:red;'],
            ],
        ];

        $this->assertSame('color:red;', $this->harness->getRowStyle(['amount' => $rowAmount]));
    }

    #[Test]
    public function legacy_cols_nome_fisico_and_eq_operator_applies_on_read(): void
    {
        // A config saved before this fix (or by a still-unfixed caller) using
        // the schema-legacy keys must still apply — normalised on read, no
        // migration required to keep the row styled.
        $this->harness->crudConfig = [
            'contitionStyles' => [
                ['colsNomeFisico' => 'status', 'colsOperator' => 'eq', 'colsValue' => 'cancelled', 'colsCss' => 'background:#FEE2E2;'],
            ],
        ];

        $this->assertSame('background:#FEE2E2;', $this->harness->getRowStyle(['status' => 'cancelled']));
        $this->assertSame('', $this->harness->getRowStyle(['status' => 'ok']));
    }

    #[Test]
    public function first_matching_rule_wins(): void
    {
        $this->harness->crudConfig = [
            'contitionStyles' => [
                ['field' => 'amount', 'condition' => '>', 'value' => 0, 'style' => 'color:first;'],
                ['field' => 'amount', 'condition' => '>', 'value' => 0, 'style' => 'color:second;'],
            ],
        ];

        $this->assertSame('color:first;', $this->harness->getRowStyle(['amount' => 5]));
    }

    #[Test]
    public function a_rule_with_an_empty_style_no_longer_shadows_the_rules_after_it(): void
    {
        // Before the fix, a matching rule with an empty 'style' returned '' and
        // stopped the loop — blocking every subsequent rule from ever applying.
        // StyleRule::normalize() now rejects it (null) so the loop continues.
        $this->harness->crudConfig = [
            'contitionStyles' => [
                ['field' => 'amount', 'condition' => '>', 'value' => 0, 'style' => ''],
                ['field' => 'amount', 'condition' => '>', 'value' => 0, 'style' => 'color:second;'],
            ],
        ];

        $this->assertSame('color:second;', $this->harness->getRowStyle(['amount' => 5]));
    }

    #[Test]
    public function condition_styles_correctly_spelled_key_is_read(): void
    {
        $this->harness->crudConfig = [
            'conditionStyles' => [
                ['field' => 'status', 'condition' => '==', 'value' => 'urgent', 'style' => 'background: red'],
            ],
        ];

        $this->assertSame('background: red', $this->harness->getRowStyle(['status' => 'urgent']));
    }

    #[Test]
    public function unknown_renderer_falls_back_to_escaped_text(): void
    {
        $html = $this->format(['colsRenderer' => 'nope'], ['field' => '<x>']);

        $this->assertSame('&lt;x&gt;', $html);
    }

    // ── Hardening: escaping / URL-scheme guards ─────────────────────────────────

    #[Test]
    public function flag_channel_fallback_escapes_unknown_values(): void
    {
        // A non-G/Y/R value falls to the default arm; it is row data echoed via
        // {!! !!}, so it must be escaped (was a stored-XSS hole).
        $html = $this->format(
            ['colsHelper' => 'flagChannel'],
            ['field' => '<script>alert(1)</script>'],
        );

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function link_renderer_blocks_javascript_scheme(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'link', 'colsRendererLinkTemplate' => 'javascript:alert(1)', 'colsRendererLinkLabel' => 'Go'],
            ['field' => 'x'],
        );

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('href="#"', $html);
    }

    #[Test]
    public function link_renderer_escapes_the_href_and_keeps_safe_urls(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'link', 'colsRendererLinkTemplate' => '/orders/%value%', 'colsRendererLinkLabel' => 'Open'],
            ['field' => '42"><img src=x onerror=alert(1)>'],
        );

        // Safe path survives; the injected attribute-breakout is neutralised.
        $this->assertStringContainsString('/orders/42', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    #[Test]
    public function qrcode_carries_the_value_in_a_data_attribute_not_a_js_string(): void
    {
        $html = $this->format(
            ['colsRenderer' => 'qrcode'],
            ['field' => "'); alert(1); ('"],
        );

        // Value lives in data-qr (attribute-escaped); JS reads $el.dataset.qr,
        // so it is never interpolated into a JS string literal.
        $this->assertStringContainsString('data-qr=', $html);
        $this->assertStringContainsString('dataset.qr', $html);
        $this->assertStringNotContainsString("text:'", $html);
    }

    // ── colsMetodoCustom that did not run (1.69.1) ───────────────────────────

    #[Test]
    public function a_custom_method_that_does_not_exist_shows_the_value_escaped_once(): void
    {
        // Before 1.69.1 resolveCustomMethod() escaped and formatCell() escaped
        // again: "Tom & Jerry" came out as "Tom &amp;amp; Jerry".
        $html = $this->format(
            ['colsMetodoCustom' => 'NoSuchService\\format()'],
            ['field' => 'Tom & Jerry <b>'],
        );

        $this->assertSame('Tom &amp; Jerry &lt;b&gt;', $html);
    }

    #[Test]
    public function raw_does_not_unescape_the_value_when_the_method_did_not_run(): void
    {
        // colsMetodoRaw trusts the METHOD's output, never the record's value:
        // a bad pattern used to hand the raw value straight to {!! !!}.
        foreach (['not a method pattern', 'NoSuchService\\format()'] as $pattern) {
            $html = $this->format(
                ['colsMetodoCustom' => $pattern, 'colsMetodoRaw' => true],
                ['field' => '<script>alert(1)</script>'],
            );

            $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $html, $pattern);
        }
    }
}
