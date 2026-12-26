<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

use Illuminate\Support\Facades\Artisan;
use Magna\Docs\Settings\DocsSettings;
use Throwable;

/**
 * The optional custom domain the docs also answer on. Empty means "default
 * /docs path only". Read defensively: routes are registered at boot, which can
 * happen before the settings table exists (fresh install, route:cache build).
 */
final class DocsDomain
{
    public static function configured(): ?string
    {
        try {
            return self::normalise(DocsSettings::get()->custom_domain);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * A route:cache build freezes the domain the routes were registered with,
     * so a changed setting drops it; the next boot registers the new routes.
     */
    public static function refreshRoutes(): void
    {
        Artisan::call('route:clear');
    }

    /**
     * Reduces whatever an admin typed ("https://Docs.Example.com/") to a bare
     * lowercase host, or null when nothing usable is left.
     */
    public static function normalise(string $value): ?string
    {
        $host = strtolower(trim($value));
        $host = (string) preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $host);
        $host = rtrim((string) strtok($host, '/?#'), '.');

        $valid = preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*(:\d{1,5})?$/', $host) === 1;

        return $valid ? $host : null;
    }
}
