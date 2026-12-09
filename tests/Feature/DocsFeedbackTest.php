<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Magna\Docs\Models\DocCollection;
use Magna\Docs\Models\DocPage;
use Magna\Testing\PluginTestCase;

uses(PluginTestCase::class);

beforeEach(function (): void {
    $this->enablePlugin('magna-cms/docs');
});

/*
 * Docs pages are served from shared caches (Cloudflare, the page cache), so
 * a reader can hold a page whose embedded CSRF token belongs to a session
 * they never received. The framework skips the CSRF check under tests, so
 * the exemption is asserted on the resolved middleware stack itself.
 */
it('does not run the forgery check on the anonymous feedback vote', function (): void {
    $route = Route::getRoutes()->match(Request::create('/docs/feedback', 'POST'));

    expect($route->getName())->toBe('docs.web.feedback');

    /** @var Router $router */
    $router = app(Router::class);
    $middleware = $router->gatherRouteMiddleware($route);

    expect($middleware)
        ->not->toContain(PreventRequestForgery::class)
        ->toContain('Illuminate\Routing\Middleware\ThrottleRequests:20,1');
});

it('counts a vote from a reader with no session', function (): void {
    $collection = DocCollection::create(['title' => 'Guides', 'slug' => 'guides']);
    DocPage::create([
        'collection_id' => $collection->getKey(),
        'title' => 'Getting started',
        'slug' => 'getting-started',
        'content' => 'Hello',
        'status' => 'published',
    ]);

    $this->postJson('/docs/feedback', ['slug' => 'getting-started', 'vote' => 'yes'])
        ->assertOk()
        ->assertJson(['ok' => true, 'count' => 1]);
});
