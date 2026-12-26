<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Magna\Auth\Role;
use Magna\Docs\Filament\Pages\DocsSettingsPage;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Seo\DocsSeoSource;
use Magna\Docs\Settings\DocsSettings;
use Magna\Docs\Support\DocsDomain;
use Magna\Docs\Support\DocsUrls;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

uses(PluginTestCase::class);

/** Saves the setting, then enables the plugin so its routes register against it. */
function bootDocsWithDomain(object $test, string $domain): void
{
    $settings = DocsSettings::get();
    $settings->custom_domain = $domain;
    $settings->save();

    $test->enablePlugin('magna-cms/docs');
    app('router')->getRoutes()->refreshNameLookups();

    // Assert the registration happened before any behaviour is asserted on it.
    expect(Route::has('docs.domain.index'))->toBe($domain !== '');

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
    ['docs.example.com:8080', null],
    ['https://docs.example.com:8443/x', null],
    ['not a host', null],
    ['', null],
]);

it('uses the custom domain for SEO subjects and the editor preview', function (): void {
    bootDocsWithDomain($this, 'docs.example.test');

    $page = DocPage::query()->where('slug', 'install')->firstOrFail();

    expect(app(DocsSeoSource::class)->subjectFor($page)->url)->toBe('http://docs.example.test/install')
        ->and(DocsUrls::canonical('show', $page->slug))->toBe('http://docs.example.test/install');
});

it('registers no domain routes when the domain is the site address', function (): void {
    config(['app.url' => 'http://docs.example.test']);

    $settings = DocsSettings::get();
    $settings->custom_domain = 'docs.example.test';
    $settings->save();

    $this->enablePlugin('magna-cms/docs');
    app('router')->getRoutes()->refreshNameLookups();

    expect(Route::has('docs.domain.index'))->toBeFalse()
        ->and(DocsDomain::problem('docs.example.test'))->not->toBeNull();
});

it('rejects an invalid domain with a form error instead of saving it', function (string $typed): void {
    $this->enablePlugin('magna-cms/docs');
    $user = User::factory()->create();
    $role = Role::factory()->create();
    $role->grant('panel.access', 'settings.manage');
    $user->assignRole($role);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(DocsSettingsPage::class)
        ->set('data.custom_domain', $typed)
        ->call('save')
        ->assertHasErrors(['data.custom_domain']);

    expect(DocsSettings::get()->custom_domain)->toBe('');
})->with(['with port' => 'docs.example.com:8080', 'garbage' => 'not a host']);
