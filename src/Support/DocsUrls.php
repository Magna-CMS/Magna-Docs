<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

use Illuminate\Support\Facades\Route;

/**
 * Builds public docs URLs. Every docs route exists twice: `docs.web.*` under
 * /docs, and `docs.domain.*` at the root of the custom domain (only when one
 * is set). `canonical()` is for URLs that leave the page (canonical links,
 * sitemaps, SEO); `here()` keeps navigation and fetch calls on the host the
 * reader is already on, so a domain whose DNS is not ready never breaks /docs.
 */
final class DocsUrls
{
    private const SPACE_ROUTES = ['index', 'show', 'search'];

    /** @param  array<string, mixed>|string  $parameters */
    public static function canonical(string $name, array|string $parameters = []): string
    {
        $variant = Route::has('docs.domain.index') ? 'docs.domain.' : 'docs.web.';

        return self::build($variant, $name, $parameters);
    }

    /** @param  array<string, mixed>|string  $parameters */
    public static function here(string $name, array|string $parameters = []): string
    {
        // Inside a space, reading and searching stay inside it. Assets are shared.
        $space = in_array($name, self::SPACE_ROUTES, true) && Route::is('docs.space.*')
            ? request()->route('space')
            : null;

        if (is_string($space)) {
            $extra = is_array($parameters) ? $parameters : ($name === 'show' ? ['slug' => $parameters] : []);

            return self::build('docs.space.', $name, ['space' => $space, ...$extra]);
        }

        $onDomain = Route::currentRouteName() !== null && str_starts_with((string) Route::currentRouteName(), 'docs.domain.');

        return self::build($onDomain ? 'docs.domain.' : 'docs.web.', $name, $parameters);
    }

    /** @param  array<string, mixed>|string  $parameters */
    private static function build(string $prefix, string $name, array|string $parameters): string
    {
        return route($prefix.$name, $parameters);
    }
}
