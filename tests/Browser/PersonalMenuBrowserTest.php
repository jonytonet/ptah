<?php

declare(strict_types=1);

namespace Ptah\Tests\Browser;

use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Auth\User as AuthUser;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Test;

/**
 * 1.65.0, the personal menu in the Livewire sidebar: holding a row enters the
 * organize mode without navigating, Alt + arrows and the grip reorder among
 * siblings, the star pins to Favorites, and each change is PUT to
 * ptah/menu/personal. The server answer is checked here; that it sticks
 * across requests is PersonalMenuTest's job (every Dusk request has its own
 * in-memory database).
 */
class PersonalMenuBrowserTest extends DuskTestCase
{
    private const EMAIL = 'dusk-menu@example.test';

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.menu.personal', true);

        $app->booted(function (Application $app) {
            if (! AuthUser::query()->where('email', self::EMAIL)->exists()) {
                $u = new AuthUser;
                $u->name = 'Menu';
                $u->email = self::EMAIL;
                $u->password = bcrypt('secret');
                $u->save();
            }
        });
    }

    /** Records every PUT to the personal menu route: body and status. */
    private const SPY = <<<'JS'
        window.__mp = [];
        const f = window.fetch;
        window.fetch = (u, o) => f(u, o).then(r => { if (String(u).includes('menu/personal')) { r.clone().text().then(t => { let j = {}; try { j = JSON.parse(t); } catch (e) { j = { raw: t.slice(0, 200) }; } window.__mp.push({ body: JSON.parse(o.body), status: r.status, data: j.data, raw: j.raw }); }); } return r; });
    JS;

    private function open(Browser $b): void
    {
        $b->resize(1280, 900)->loginAs(self::EMAIL)->visit('/dusk-test/crud')->waitFor('[data-mp-key]');
        $b->script("localStorage.removeItem('ptah_sidebar_collapsed');");
        $b->refresh()->waitFor('[data-mp-key]')->pause(300);
        $b->script(self::SPY);
    }

    private function rootOrder(Browser $b): array
    {
        return $b->script("return [...document.querySelector('[data-mp-list=\"_root\"]').children].map(li => li.dataset.mpKey).filter(Boolean);")[0];
    }

    private function lastPut(Browser $b): array
    {
        $b->waitUsing(30, 100, fn () => (int) $b->script('return (window.__mp || []).length;')[0] > 0, 'No PUT to ptah/menu/personal.');

        return $b->script('return window.__mp[window.__mp.length - 1];')[0];
    }

    #[Test]
    public function holding_a_row_organizes_without_navigating_and_changes_are_saved(): void
    {
        $this->browse(function (Browser $b) {
            $this->open($b);
            $this->assertSame(['u:/dusk-test/other', 'g:Catalogo'], $this->rootOrder($b));
            $this->assertFalse((bool) $b->script("return document.querySelector('.ptah-mp-grip').getClientRects().length > 0;")[0], 'At rest the grips are hidden.');

            // Hold "Inicio" for 700ms: the bar shows, the page stays.
            $link = $b->driver->findElement(WebDriverBy::cssSelector('[data-mp-key="u:/dusk-test/other"] > a'));
            (new WebDriverActions($b->driver))->clickAndHold($link)->perform();
            $b->pause(700);
            (new WebDriverActions($b->driver))->release($link)->perform();
            $b->waitUntil("getComputedStyle(document.querySelector('.ptah-mp-bar')).display !== 'none'", 5);
            $this->assertStringEndsWith('/dusk-test/crud', $b->driver->getCurrentURL());
            $this->assertTrue((bool) $b->script("return document.querySelector('.ptah-mp-grip').getClientRects().length > 0;")[0], 'The grips show.');

            // Alt + down moves Inicio after Catalogo, and the order is PUT.
            $link->sendKeys([WebDriverKeys::ALT, WebDriverKeys::ARROW_DOWN]);
            $this->assertSame(['g:Catalogo', 'u:/dusk-test/other'], $this->rootOrder($b));
            $put = $this->lastPut($b);
            $this->assertSame(200, $put['status']);
            $this->assertSame(['g:Catalogo', 'u:/dusk-test/other'], $put['data']['order']['_root']);

            // The star pins Produtos: Favoritos shows it.
            $b->script('window.__mp = [];');
            $b->click('[data-mp-key="u:/dusk-test/crud"] .ptah-mp-star');
            $b->waitUsing(5, 100, fn () => (bool) $b->script("return !!document.querySelector('[data-mp-entry=\"l:u:/dusk-test/crud\"] a');")[0], 'Produtos did not show in Favoritos.');
            $this->assertSame(['l:u:/dusk-test/crud'], $this->lastPut($b)['data']['favorites']);

            // The grip drags Inicio back above Catalogo.
            $b->script('window.__mp = [];');
            $grip = $b->driver->findElement(WebDriverBy::cssSelector('[data-mp-key="u:/dusk-test/other"] .ptah-mp-grip'));
            $target = $b->driver->findElement(WebDriverBy::cssSelector('[data-mp-key="g:Catalogo"] > button'));
            (new WebDriverActions($b->driver))->clickAndHold($grip)->moveToElement($target, 0, -12)->moveToElement($target, 0, -14)->release()->perform();
            $this->assertSame(['u:/dusk-test/other', 'g:Catalogo'], $this->rootOrder($b));
            $this->assertSame(['u:/dusk-test/other', 'g:Catalogo'], $this->lastPut($b)['body']['order']['_root']);

            // Esc ends the mode; a click navigates again.
            $b->driver->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
            $b->waitUntil("getComputedStyle(document.querySelector('.ptah-mp-bar')).display === 'none'", 5);
            $this->assertFalse((bool) $b->script("return document.querySelector('.ptah-mp-grip').getClientRects().length > 0;")[0], 'Out of the mode the grips hide.');
            $b->click('[data-mp-key="u:/dusk-test/other"] > a');
            $b->waitUsing(10, 100, fn () => str_ends_with($b->driver->getCurrentURL(), '/dusk-test/other'), 'After Esc a click navigates again.');
        });
    }

    /** A deeper menu with long labels, like a real ERP's. */
    public function longLabels(\Illuminate\Foundation\Application $app, Repository $config): void
    {
        $config->set('ptah.forge.sidebar_items', [
            ['label' => 'Inicio', 'url' => '/dusk-test/other', 'icon' => 'bx bx-home-alt', 'type' => 'menuLink'],
            ['label' => 'Agenda e Pacotes', 'icon' => 'bx bx-calendar', 'type' => 'menuGroup', 'children' => [
                ['label' => 'Calendário de Disponibilidade dos Profissionais', 'url' => '/dusk-test/crud', 'icon' => 'bx bx-calendar'],
                ['label' => 'Painel de Agendamentos', 'url' => '/dusk-test/crud?a=1', 'icon' => 'bx bx-calendar'],
            ]],
        ]);
    }

    #[Test]
    public function with_long_labels_the_mode_fits_the_sidebar(): void
    {
        $this->beforeServingApplication('longLabels');

        $this->browse(function (Browser $b) {
            $this->open($b);
            // The arrow, then Organizar menu.
            $b->click('.ptah-mp-more-btn')->waitFor('#ptah-mp-organize')->click('#ptah-mp-organize');
            $b->waitUntil("getComputedStyle(document.querySelector('.ptah-mp-bar')).display !== 'none'", 5)->pause(300);

            [$m] = $b->script(<<<'JS'
                const side = document.querySelector('.ptah-mp').getBoundingClientRect();
                const row = document.querySelector('[data-mp-key="u:/dusk-test/crud"]');
                const label = row.querySelector('.ptah-nav-item > span:last-child').getBoundingClientRect();
                const star = row.querySelector('.ptah-mp-star').getBoundingClientRect();
                const done = document.querySelector('.ptah-mp-done').getBoundingClientRect();
                const more = document.querySelector('.ptah-mp-more');
                return { labelEnd: label.right, starStart: star.left, doneEnd: done.right, sideEnd: side.right,
                         arrow: more.getClientRects().length > 0 };
            JS);
            $this->assertLessThanOrEqual($m['starStart'], $m['labelEnd'], 'A long label ends before the star.');
            $this->assertLessThanOrEqual($m['sideEnd'], $m['doneEnd'], '"Concluir" fits the sidebar.');
            $this->assertFalse($m['arrow'], 'Organizing, the arrow is out of the way.');
        });
    }

    #[Test]
    public function a_short_click_still_navigates(): void
    {
        $this->browse(function (Browser $b) {
            $this->open($b);
            $b->click('[data-mp-key="u:/dusk-test/other"] > a');
            $b->waitUsing(10, 100, fn () => str_ends_with($b->driver->getCurrentURL(), '/dusk-test/other'), 'The click did not navigate.');
            $this->assertStringEndsWith('/dusk-test/other', $b->driver->getCurrentURL());
        });
    }
}
