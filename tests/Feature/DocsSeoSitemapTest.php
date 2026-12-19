<?php

declare(strict_types=1);

/**
 * With Magna SEO installed, published docs pages are an SEO subject source:
 * the site's sitemap index lists a docs child sitemap, so search engines that
 * read /sitemap.xml (the one robots.txt names) find every docs page.
 */

use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocPageTranslation;
use Magna\Docs\Seo\DocsSeoSource;
use Magna\Seo\Registry\SeoSourceRegistry;
use Magna\Testing\PluginTestCase;

uses(PluginTestCase::class);

beforeEach(function (): void {
    if (devPluginManifest('magna-cms/seo') === null) {
        $this->markTestSkipped('Magna SEO is not part of this checkout.');
    }

    $this->enablePlugin('magna-cms/docs');
    $this->enablePlugin('magna-cms/seo');
    app('router')->getRoutes()->refreshNameLookups();

    $published = DocPage::create(['title' => 'Install on Windows', 'slug' => 'install-windows', 'content' => 'Run the installer.', 'status' => 'published', 'order' => 0]);
    DocPage::create(['title' => 'Unfinished', 'slug' => 'unfinished', 'content' => 'Not yet.', 'status' => 'draft', 'order' => 1]);
    DocPageTranslation::create(['doc_page_id' => $published->id, 'locale' => 'ml', 'title' => 'Windows-ൽ ഇൻസ്റ്റാൾ ചെയ്യാം', 'content' => 'ഇൻസ്റ്റാളർ റൺ ചെയ്യുക.']);
});

it('registers docs as an SEO subject source', function (): void {
    expect(app(SeoSourceRegistry::class)->get('docs'))->toBeInstanceOf(DocsSeoSource::class);
});

it('lists the docs child sitemap in the sitemap index', function (): void {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('sitemap-docs.xml', false);
});

it('puts published docs pages, not drafts, in the docs sitemap with their languages', function (): void {
    $xml = (string) $this->get('/sitemap-docs.xml')->assertOk()->getContent();

    expect($xml)
        ->toMatch('#<loc>https?://[^<]+/docs/install-windows</loc>#')
        ->not->toContain('/docs/unfinished')
        ->toMatch('#hreflang="ml" href="https?://[^"]+/docs/install-windows\?lang=ml"#')
        ->toMatch('#hreflang="x-default" href="https?://[^"]+/docs/install-windows"#');
});

it('describes a docs page as a doc at its own address', function (): void {
    $page = DocPage::query()->where('slug', 'install-windows')->firstOrFail();
    $subject = app(DocsSeoSource::class)->resolve((string) $page->id);

    expect($subject)->not->toBeNull()
        ->and($subject->type->value)->toBe('doc')
        ->and($subject->url)->toEndWith('/docs/install-windows')
        ->and($subject->title)->toBe('Install on Windows')
        ->and($subject->plainText)->toBe('Run the installer.')
        ->and(app(DocsSeoSource::class)->resolve((string) DocPage::query()->where('slug', 'unfinished')->value('id')))->toBeNull();
});
