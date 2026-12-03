<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Components;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Tests\TestCase;

/**
 * 1.68.0: ptah never forces a font on a host. `ptah.theme.font_url`
 * (PTAH_FONT_URL, default null) is the opt-in: when set, the layouts link it.
 */
class ThemeFontUrlTest extends TestCase
{
    private const URL = 'https://fonts.example.test/css2?family=Inter&display=swap';

    protected function setUp(): void
    {
        parent::setUp();

        config(['ptah.modules.auth' => true]);
        if (! Route::has('ptah.auth.logout')) {
            Route::post('/admin/logout', fn () => '')->name('ptah.auth.logout');
        }
        if (! Route::has('ptah.profile')) {
            Route::get('/admin/profile', fn () => '')->name('ptah.profile');
        }
        Route::getRoutes()->refreshNameLookups();

        $this->actingAs(new GenericUser(['id' => 1, 'name' => 'Ana']));
    }

    #[Test]
    public function no_font_is_loaded_by_default(): void
    {
        $this->assertNull(config('ptah.theme.font_url'));
        $this->assertStringNotContainsString('fonts.example.test', Blade::render('<x-forge-dashboard-layout>x</x-forge-dashboard-layout>'));
    }

    #[Test]
    public function a_configured_font_is_linked_by_both_layouts(): void
    {
        config(['ptah.theme.font_url' => self::URL]);

        $link = '<link href="'.e(self::URL).'" rel="stylesheet">';
        $this->assertStringContainsString($link, Blade::render('<x-forge-dashboard-layout>x</x-forge-dashboard-layout>'));
        $this->assertStringContainsString($link, view('ptah::layouts.forge-auth', ['slot' => 'x'])->render());
    }
}
