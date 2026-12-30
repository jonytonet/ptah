<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Tests\TestCase;

/**
 * `php artisan route:cache` stores a closure by the line it is in. Two of them
 * in one line came back as the first: from 1.59.0 to 1.74.2 the sign-in, the
 * passwords, the dashboard, and the profile of the React/Vue stack answered
 * 500 with cached routes, which is how production runs.
 */
class CachedRoutesTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.modules.auth', true);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.stack', 'react');
    }

    #[Test]
    public function the_pages_of_the_stack_answer_with_cached_routes(): void
    {
        $this->withoutVite();
        foreach (Route::getRoutes() as $route) {
            $route->prepareForSerialization();
        }
        $this->app['router']->setCompiledRoutes(Route::getRoutes()->compile());

        foreach (['/login', '/forgot-password', '/reset-password/token'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-', false);
        }
    }
}
