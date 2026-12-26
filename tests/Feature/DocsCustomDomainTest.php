<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Settings\DocsSettings;
use Magna\Docs\Support\DocsDomain;
use Magna\Docs\Support\DocsUrls;
use Magna\Testing\PluginTestCase;

uses(PluginTestCase::class);

/** Saves the setting, then enables the plugin so its routes register against it. */
function bootDocsWithDomain(object $test, string $domain): void
{
    $settings = DocsSettings::get();
    $settings->custom_domain = $domain;
    $settings->save();

    $test->enablePlugin('magna-cms/docs');
    app('router')->getRoutes()->refreshNameLookups();

    DocPage::create(['title' => 'Install', 'slug' => 'install', 'content' => 'Run the installer.', 'status' => 'published', 'order' => 0]);
}

it('answers at the root of the custom domain and keeps /docs working', function (): void {
    bootDocsWithDomain($this, 'docs.example.test');

    $this->get('http://docs.example.test/install')->assertOk()->assertSee('Install');
    $this->get('http://docs.example.test/')->assertOk();
    $this->get('http://docs.example.test/sitemap.xml')->assertOk();
    $this->get('/docs/install')->assertOk();
});

it('points canonical links and the sitemap at the custom domain', function (): void {
    bootDocsWithDomain($this, 'docs.example.test');

    expect(DocsUrls::canonical('show', 'install'))->toBe('http://docs.example.test/install');

    $this->get('/docs/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>http://docs.example.test/install</loc>', false);

    $this->get('/docs/install')->assertSee('<link rel="canonical" href="http://docs.example.test/install">', false);
});

it('keeps navigation on the host the reader is on', function (): void {
    bootDocsWithDomain($this, 'docs.example.test');

    $this->get('/docs/install')->assertSee('/docs/search', false)->assertDontSee('docs.example.test/search', false);
    $this->get('http://docs.example.test/install')->assertSee('http://docs.example.test/search', false);
});

it('registers no domain routes when the setting is empty', function (): void {
    bootDocsWithDomain($this, '');

    $domainRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'docs.domain.'));

    expect($domainRoutes)->toHaveCount(0)
        ->and(DocsUrls::canonical('show', 'install'))->toEndWith('/docs/install');

    $this->get('/docs/sitemap.xml')->assertOk()->assertSee('/docs/install', false);
});

it('reduces what an admin typed to a bare host', function (string $typed, ?string $host): void {
    expect(DocsDomain::normalise($typed))->toBe($host);
})->with([
    ['Docs.Example.com', 'docs.example.com'],
    ['https://docs.example.com/', 'docs.example.com'],
    ['  docs.example.com/path?x=1  ', 'docs.example.com'],
    ['not a host', null],
    ['', null],
]);
