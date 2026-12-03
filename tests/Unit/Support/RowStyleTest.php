<?php

declare(strict_types=1);

namespace Ptah\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\Test;
use Ptah\Support\RowStyle;
use Ptah\Tests\TestCase;

/**
 * Same cases as resources/js/__tests__/core/row-style.test.ts (1.67.7, 1.68.0): a
 * row painted by a conditional style gets a text colour that reads on it, and
 * hands its background to the fixed actions cell.
 */
class RowStyleTest extends TestCase
{
    private const LIGHT = 'background-color:#fef3c7;color:#1e293b;color-scheme:light;--pc-sticky-bg:#fef3c7;--pc-sticky-hover:#fef3c7;--pc-hexbadge-ink:#000;--pc-row-ink:#1e293b';

    #[Test]
    public function a_painted_row_gets_a_text_colour_that_reads_on_it(): void
    {
        $this->assertSame(self::LIGHT, RowStyle::readable('background-color:#fef3c7'));
        $this->assertSame(
            'background: rgb(127, 29, 29);color:#f8fafc;color-scheme:dark;--pc-sticky-bg:rgb(127, 29, 29);--pc-sticky-hover:rgb(127, 29, 29);--pc-hexbadge-ink:#fff;--pc-row-ink:#f8fafc',
            RowStyle::readable('background: rgb(127, 29, 29)'),
        );
        $this->assertSame('background:#000;color:#f8fafc;color-scheme:dark;--pc-sticky-bg:#000;--pc-sticky-hover:#000;--pc-hexbadge-ink:#fff;--pc-row-ink:#f8fafc', RowStyle::readable('background:#000;'));
    }

    /**
     * 1.68.0: the fixed actions cell kept the theme's surface on a painted row
     * and the checkboxes were black boxes on a light row in dark mode.
     */
    #[Test]
    public function it_carries_the_background_to_the_fixed_actions_cell_and_the_scheme_to_the_checkboxes(): void
    {
        $this->assertSame(
            'background-color:#fef3c7; color: #92400e;color-scheme:light;--pc-sticky-bg:#fef3c7;--pc-sticky-hover:#fef3c7;--pc-hexbadge-ink:#000;--pc-row-ink:#92400e',
            RowStyle::readable('background-color:#fef3c7; color: #92400e'),
        );
    }

    /**
     * 1.68.0: the action icons of a painted row kept the theme's colours
     * (1.1-1.6:1 on a light row in dark mode); they take the row's ink, the
     * rule's own text colour when it chose one.
     */
    #[Test]
    public function it_hands_the_row_ink_to_the_action_icons(): void
    {
        $this->assertStringEndsWith(';--pc-row-ink:#1e293b', RowStyle::readable('background-color:#fef3c7'));
        $this->assertStringEndsWith(';--pc-row-ink:#f8fafc', RowStyle::readable('background-color:#7f1d1d'));
        $this->assertStringEndsWith(';--pc-row-ink:#14532d', RowStyle::readable('background-color:#dcfce7; color:#14532d'));
        $this->assertStringNotContainsString('--pc-row-ink', RowStyle::readable('background-color: var(--x)'));
        $this->assertStringNotContainsString('--pc-row-ink', RowStyle::readable('font-weight:600'));
    }

    #[Test]
    public function it_leaves_what_it_cannot_read_alone(): void
    {
        foreach ([
            'background-color: var(--x)',
            'font-weight:600',
            'border-left:4px solid #f00',
            '',
        ] as $style) {
            $this->assertSame($style, RowStyle::readable($style));
        }
    }

    #[Test]
    public function it_measures_the_luminance_of_hex_and_rgb_colours(): void
    {
        $this->assertEqualsWithDelta(1.0, RowStyle::luminance('#fff'), 0.001);
        $this->assertSame(0.0, RowStyle::luminance('#000000'));
        $this->assertEqualsWithDelta(1.0, RowStyle::luminance('rgba(255, 255, 255, .5)'), 0.001);
        $this->assertNull(RowStyle::luminance('teal'));
    }
}
