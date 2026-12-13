<?php

declare(strict_types=1);

/**
 * With Magna SEO installed, a docs page that has no featured image and a docs
 * site with no share image of its own still share an image: SEO's default
 * social image, the one every other page on the site already uses.
 */

use Magna\Docs\Models\DocPage;
use Magna\Docs\Settings\DocsSettings;
use Magna\Media\Media;
use Magna\Seo\Settings\SeoSettings;
use Magna\Testing\PluginTestCase;

uses(PluginTestCase::class);

beforeEach(function (): void {
    if (devPluginManifest('magna-cms/seo') === null) {
        $this->markTestSkipped('Magna SEO is not part of this checkout.');
    }

    $this->enablePlugin('magna-cms/docs');
    app('router')->getRoutes()->refreshNameLookups();

    DocPage::create(['title' => 'Plain', 'slug' => 'plain', 'content' => 'Body.', 'status' => 'published', 'order' => 0]);
});

function docsSeoDefaultImage(): void
{
    $image = Media::create([
        'disk' => 'public', 'path' => 'seo-default-og.jpg', 'filename' => 'seo-default-og.jpg', 'original_filename' => 'seo-default-og.jpg',
        'mime_type' => 'image/jpeg', 'size' => 72000, 'width' => 1200, 'height' => 630,
    ]);

    $settings = SeoSettings::get();
    $settings->default_og_image = $image->id;
    $settings->save();
}

it('falls back to the SEO default social image when docs has no image of its own', function (): void {
    $this->enablePlugin('magna-cms/seo');
    docsSeoDefaultImage();

    $html = (string) $this->get('/docs/plain')->assertOk()->getContent();

    expect($html)
        ->toMatch('#<meta property="og:image" content="https?://[^"]+seo-default-og\.jpg">#')
        ->toMatch('#<meta name="twitter:image" content="https?://[^"]+seo-default-og\.jpg">#')
        ->toContain('<meta name="twitter:card" content="summary_large_image">');
});

it('keeps the docs-wide share image ahead of the SEO default', function (): void {
    $this->enablePlugin('magna-cms/seo');
    docsSeoDefaultImage();

    $settings = DocsSettings::get();
    $settings->og_image_path = 'docs-branding/share.png';
    $settings->save();

    $this->get('/docs/plain')
        ->assertOk()
        ->assertSee('docs-branding/share.png')
        ->assertDontSee('seo-default-og.jpg');
});

it('ignores the SEO default while the SEO plugin is not enabled', function (): void {
    docsSeoDefaultImage();

    $this->get('/docs/plain')
        ->assertOk()
        ->assertSee('<meta name="twitter:card" content="summary">', false)
        ->assertDontSee('og:image', false);
});
