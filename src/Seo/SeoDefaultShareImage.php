<?php

declare(strict_types=1);

namespace Magna\Docs\Seo;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Magna\Media\Media;
use Magna\Media\MediaUrlResolver;
use Magna\Seo\Media\SocialImageResolver;
use Magna\Seo\Settings\SeoSettings;
use Throwable;

/**
 * The share image of last resort, borrowed from the optional Magna SEO plugin.
 *
 * A docs page shares its featured image, else the docs-wide share image from
 * Docs settings. A site that has set neither still has one image it wants on
 * every link preview: SEO's "Default social image". This hands that image to
 * the docs layout, so a shared docs link previews like the rest of the site.
 *
 * Neither plugin depends on the other. The Magna\Seo names are compile-time
 * aliases that only autoload behind the class_exists guard, and the composer
 * asks the container whether SEO actually registered before reading its
 * settings, so an installed-but-disabled SEO contributes nothing. The layout
 * receives a closure, not a URL: the media lookup runs only for a page that
 * has no image of its own and no docs-wide one.
 */
final class SeoDefaultShareImage
{
    public function __construct(
        private readonly Container $container,
        private readonly MediaUrlResolver $urls,
    ) {}

    public static function register(ViewFactory $views): void
    {
        if (class_exists(SeoSettings::class)) {
            $views->composer('docs::layout', self::class);
        }
    }

    public function compose(View $view): void
    {
        $view->with('siteShareImage', fn (): ?string => $this->url());
    }

    /** Absolute URL of SEO's default social image; null without SEO, without a default, or on any failure. */
    public function url(): ?string
    {
        if (! $this->container->bound(SocialImageResolver::class)) {
            return null;
        }

        try {
            $id = trim(SeoSettings::get()->default_og_image);
            $media = $id === '' ? null : Media::query()->whereKey($id)->first();

            if (! $media instanceof Media) {
                return null;
            }

            $url = $this->urls->publicUrl($media);
        } catch (Throwable $e) {
            // A broken integration costs the share image, never the docs page.
            report($e);

            return null;
        }

        return preg_match('#^https?://#i', $url) === 1 ? $url : url($url);
    }
}
