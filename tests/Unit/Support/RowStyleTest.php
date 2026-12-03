<?php

declare(strict_types=1);

namespace Ptah\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\Test;
use Ptah\Support\RowStyle;
use Ptah\Tests\TestCase;

/**
 * Same cases as resources/js/__tests__/core/row-style.test.ts (1.67.7): a row
 * painted by a conditional style gets a text colour that reads on it.
 */
class RowStyleTest extends TestCase
{
    #[Test]
    public function a_painted_row_gets_a_text_colour_that_reads_on_it(): void
    {
        $this->assertSame('background-color:#fef3c7;color:#1e293b', RowStyle::readable('background-color:#fef3c7'));
        $this->assertSame('background: rgb(127, 29, 29);color:#f8fafc', RowStyle::readable('background: rgb(127, 29, 29)'));
        $this->assertSame('background:#000;color:#f8fafc', RowStyle::readable('background:#000;'));
    }

    #[Test]
    public function it_keeps_a_colour_the_style_chose_and_leaves_what_it_cannot_read_alone(): void
    {
        foreach ([
            'background-color:#fef3c7; color: #92400e',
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
