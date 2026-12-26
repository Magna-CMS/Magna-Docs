<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Magna\Docs\Settings\DocsSettings;
use Throwable;

/**
 * The optional custom domain the docs also answer on. Empty means "default
 * /docs path only". Read defensively: routes are registered at boot, which can
 * happen before the settings table exists (fresh install, route:cache build).
 */
final class DocsDomain
{
    /** The domain to register routes for, or null when none is set or it is unusable. */
    public static function configured(): ?string
    {
        try {
            $domain = self::normalise(DocsSettings::get()->custom_domain);
        } catch (Throwable $e) {
            Log::warning('Magna Docs could not read the custom domain setting; serving /docs only.', ['error' => $e->getMessage()]);

            return null;
        }

        return $domain !== null && ! self::isAppHost($domain) ? $domain : null;
    }

    /**
     * A reason the typed value cannot be used, or null when it is fine (or empty).
     * Ports are refused because Route::domain() matches the host without one.
     */
    public static function problem(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }

        $host = self::normalise($value);

        return match (true) {
            $host === null => 'Enter a bare host name such as docs.example.com (no port, no path).',
            self::isAppHost($host) => 'That is the site\'s own address; the docs would take over the whole site. Use a different host.',
            default => null,
        };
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
     * lowercase host, or null when nothing usable is left. A host with a port
     * is unusable: the router compares hosts without the port.
     */
    public static function normalise(string $value): ?string
    {
        $host = strtolower(trim($value));
        $host = (string) preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $host);
        $host = rtrim((string) strtok($host, '/?#'), '.');

        $valid = preg_match('/^(?=.{1,253}$)[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/', $host) === 1;

        return $valid ? $host : null;
    }

    private static function isAppHost(string $host): bool
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($appHost) && strtolower($appHost) === $host;
    }
}
