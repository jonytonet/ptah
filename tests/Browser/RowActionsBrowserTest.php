<?php

declare(strict_types=1);

namespace Ptah\Tests\Browser;

use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Models\CrudConfig;
use Ptah\Tests\Browser\Fixtures\DuskCrudStub;

/**
 * The fixed actions column of the Livewire listing (1.64.0): the custom
 * actions sit beside edit / duplicate / delete, past 4 icons in a "⋯" menu
 * drawn over the table; the column folds to a strip (button or `a`) and the
 * choice stays.
 */
class RowActionsBrowserTest extends DuskTestCase
{
    private const CELL = "document.querySelector('.ptah-actions-td')";

    /**
     * The screen's custom actions, on every request the Dusk server handles (each
     * one rebuilds the app on a fresh in-memory database — see DuskTestCase).
     *
     * @param  list<array{0: string, 1: string}>  $actions  label, icon
     */
    private static function withActions(Application $app, array $actions): void
    {
        $app->booted(function () use ($actions) {
            $config = CrudConfig::where('model', DuskCrudStub::class)->first();
            if (! $config) {
                return;
            }
            $data = $config->config;
            $data['cols'] = array_values(array_filter($data['cols'], fn ($c) => ($c['colsTipo'] ?? '') !== 'action'));
            foreach ($actions as [$label, $icon]) {
                $data['cols'][] = ['colsTipo' => 'action', 'colsNomeFisico' => 'id', 'colsNomeLogico' => $label, 'colsGravar' => false,
                    'actionType' => 'link', 'actionValue' => '/dusk-test/crud?row=%id%', 'actionIcon' => $icon, 'actionColor' => 'primary'];
            }
            $config->update(['config' => $data]);
        });
    }

    public function oneAction(Application $app, Repository $config): void
    {
        self::withActions($app, [['Imprimir', 'bx bx-printer']]);
    }

    public function threeActions(Application $app, Repository $config): void
    {
        self::withActions($app, [['Imprimir', 'bx bx-printer'], ['Enviar', 'bx bx-envelope'], ['Ver itens', '']]);
    }

    private function open(Browser $b): void
    {
        $b->resize(1400, 900)->visit('/dusk-test/crud')->waitFor('.ptah-actions-td', 30)->pause(500);
    }

    #[Test]
    public function a_custom_action_sits_in_the_fixed_column_before_the_default_buttons(): void
    {
        $this->beforeServingApplication('oneAction');

        $this->browse(function (Browser $b) {
            $this->open($b);
            [$state] = $b->script('const c = '.self::CELL.'; const btns = [...c.querySelectorAll(".ptah-row-btns > a, .ptah-row-btns > button")];
                return { first: btns[0] && btns[0].getAttribute("aria-label"), custom: c.querySelectorAll(".ptah-c-act_custom").length,
                         divider: c.querySelectorAll(".ptah-c-act_divider").length,
                         middleColumn: [...document.querySelectorAll("thead th")].some(th => th.textContent.trim() === "Imprimir") };');
            $this->assertSame('Imprimir', $state['first'], 'The custom action comes first, before edit.');
            $this->assertSame(1, $state['custom']);
            $this->assertSame(1, $state['divider']);
            $this->assertFalse($state['middleColumn'], 'No action column in the middle of the table any more.');
        });
    }

    #[Test]
    public function past_four_icons_the_custom_actions_go_into_a_menu_over_the_table(): void
    {
        $this->beforeServingApplication('threeActions');

        $this->browse(function (Browser $b) {
            $this->open($b);
            // A Livewire response that lands right after the click morphs the
            // table and drops the focus (seen about 1 run in 3). Retry the
            // opening while the page settles: a real bug fails all three tries.
            $focused = false;
            for ($try = 0; $try < 3 && ! $focused; $try++) {
                $b->script("document.querySelector('.ptah-c-act_more').click();");
                // A fixed element has no offsetParent even when shown: its boxes tell.
                $b->waitUntil("(document.querySelector('.ptah-c-act_menu')?.getClientRects().length ?? 0) > 0", 10);
                try {
                    $b->waitUsing(3, 100, fn () => (bool) $b->script("const i = document.querySelector('.ptah-c-act_menu [role=menuitem]'); return !!i && document.activeElement === i;")[0]);
                    $focused = true;
                } catch (TimeoutException) {
                    $b->script('document.body.click();');
                    $b->pause(800);
                }
            }
            $this->assertTrue($focused, 'Opening the menu focuses its first item.');

            [$menu] = $b->script(<<<'JS'
                const m = document.querySelector('.ptah-c-act_menu');
                const items = [...m.querySelectorAll('[role=menuitem]')];
                const last = items[items.length - 1].getBoundingClientRect();
                const hit = document.elementFromPoint(last.left + last.width / 2, last.top + last.height / 2);
                return { items: items.map(i => i.textContent.trim()), onTop: items[items.length - 1].contains(hit) };
            JS);
            $this->assertSame(['Imprimir', 'Enviar', 'Ver itens'], $menu['items']);
            $this->assertTrue($menu['onTop'], 'The menu is drawn over the table, not cut by it.');

            $b->driver->getKeyboard()->sendKeys(WebDriverKeys::ARROW_DOWN);
            $b->waitUsing(10, 100, fn () => $b->script('return document.activeElement.textContent.trim();')[0] === 'Enviar', 'The down arrow moves the focus to the next item.');

            $b->driver->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
            $b->waitUntil("(document.querySelector('.ptah-c-act_menu')?.getClientRects().length ?? 0) === 0", 10);
            $b->waitUsing(10, 100, fn () => (bool) $b->script("return document.activeElement.classList.contains('ptah-c-act_more');")[0], 'Escape gives the focus back to "⋯".');
        });
    }

    #[Test]
    public function the_column_folds_by_its_button_and_by_the_a_key_and_the_choice_stays(): void
    {
        $this->beforeServingApplication('oneAction');

        $this->browse(function (Browser $b) {
            $this->open($b);
            $b->click('[data-ptah-actions-toggle]')->pause(400);

            [$folded] = $b->script('const c = '.self::CELL.'; return { expanded: document.querySelector("[data-ptah-actions-toggle]").getAttribute("aria-expanded"),
                width: Math.round(c.getBoundingClientRect().width), visibleButtons: [...c.querySelectorAll("a, button")].filter(e => e.offsetParent !== null).length };');
            $this->assertSame('false', $folded['expanded']);
            $this->assertLessThanOrEqual(30, $folded['width'], 'Folded, the column is a strip.');
            $this->assertSame(0, $folded['visibleButtons'], 'Folded, no row button is reachable.');

            // The choice stays (saved by setActionsCollapsed, no render).
            $b->pause(800)->refresh()->waitFor('.ptah-actions-td', 30)->pause(500);
            $this->assertSame('false', $b->script("return document.querySelector('[data-ptah-actions-toggle]').getAttribute('aria-expanded');")[0]);

            // The `a` key unfolds it (Caps Lock too).
            $b->script('document.activeElement && document.activeElement.blur();');
            $b->driver->getKeyboard()->sendKeys('A');
            $b->pause(400);
            $this->assertSame('true', $b->script("return document.querySelector('[data-ptah-actions-toggle]').getAttribute('aria-expanded');")[0]);
        });
    }
}
