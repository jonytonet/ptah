<?php

declare(strict_types=1);

namespace Ptah\Tests\Browser;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Test;

/**
 * 1.64.3: in the BaseCrud form, the form's own fields (the inline input, the
 * searchdropdown and the select trigger) follow the density the way
 * forge-input does. Before this fix they stayed 42px in compacta and
 * espacosa while forge-input moved, so fields side by side had different
 * heights.
 */
class FormFieldDensityBrowserTest extends DuskTestCase
{
    private const NEW_BUTTON = '[\@click*="prepareCreate"]';

    /** @return array<string, list<float>> heights by kind of field */
    private static function heights(Browser $b): array
    {
        $raw = $b->script(<<<'JS'
            const dlg = [...document.querySelectorAll('[role=dialog]')].find(d => d.offsetParent !== null && d.querySelector('#ptah-field-kind'));
            const h = sel => [...dlg.querySelectorAll(sel)].filter(e => e.offsetParent !== null).map(e => e.getBoundingClientRect().height);
            return JSON.stringify({in: h('input.ptah-c-form_in'), sel: h('.ptah-c-form_sel'), forge: h('.ptah-input-wrapper input')});
        JS)[0];

        return json_decode((string) $raw, true);
    }

    #[Test]
    public function the_forms_own_fields_follow_the_density_and_keep_one_height_side_by_side(): void
    {
        $this->browse(function (Browser $b) {
            $b->visit('/dusk-test/selects')
                ->waitFor(self::NEW_BUTTON)
                ->click(self::NEW_BUTTON)
                ->waitFor('#ptah-field-kind', 30)
                ->pause(400);

            $byDensity = [];
            foreach (['compacta', 'confortavel', 'espacosa'] as $density) {
                $b->script("document.documentElement.setAttribute('data-ptah-density', '{$density}');");
                $b->pause(100);
                $h = self::heights($b);

                $this->assertNotEmpty($h['in'], 'No inline input (.ptah-c-form_in) in the form.');
                $this->assertNotEmpty($h['sel'], 'No select trigger (.ptah-c-form_sel) in the form.');

                $all = array_merge($h['in'], $h['sel'], $h['forge']);
                $this->assertLessThanOrEqual(
                    1.0,
                    max($all) - min($all),
                    "In {$density} the form's fields have different heights: ".json_encode($h)
                );
                $byDensity[$density] = $h['sel'][0];
            }

            $this->assertLessThan($byDensity['confortavel'], $byDensity['compacta'], 'compacta should be shorter.');
            $this->assertGreaterThan($byDensity['confortavel'], $byDensity['espacosa'], 'espacosa should be taller.');
        });
    }
}
