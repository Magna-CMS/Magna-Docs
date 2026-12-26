<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Magna\Docs\Http\Controllers\DocsPageController;
use Magna\Docs\Support\DocsDomain;

/*
 * The public docs routes are declared once and registered twice: under /docs
 * as `docs.web.*`, and — only when a custom domain is set in Docs settings —
 * at the root of that domain as `docs.domain.*`. The custom domain is
 * additive: /docs keeps working either way. A route:cache freezes the domain,
 * so saving the setting clears it (see DocsSettingsPage).
 */
$registerDocsRoutes = static function (string $prefix, string $name): void {
    Route::get($prefix.'/sitemap.xml', [DocsPageController::class, 'sitemap'])
        ->name($name.'sitemap');

    // Plugin's own pre-built CSS/JS, served statically (no host build step needed).
    Route::get($prefix.'/asset/{file}', [DocsPageController::class, 'asset'])
        ->where('file', '[A-Za-z0-9._-]+')
        ->name($name.'asset');

    Route::get($prefix.'/search', [DocsPageController::class, 'search'])
        ->name($name.'search');

    // POST (state-changing) + throttled to blunt vote-stuffing. Validates the slug
    // server-side (see controller) so arbitrary cache keys can't be created.
    // Exempt from CSRF: the vote is anonymous and touches no session state, and
    // docs pages are served from shared caches (a CDN, the page cache) whose
    // visitors never received the session the embedded token belongs to, so
    // the check would refuse every cached reader with a 419.
    Route::post($prefix.'/feedback', [DocsPageController::class, 'feedback'])
        ->withoutMiddleware([PreventRequestForgery::class])
        ->middleware('throttle:20,1')
        ->name($name.'feedback');

    Route::get($prefix === '' ? '/' : $prefix, [DocsPageController::class, 'index'])
        ->name($name.'index');

    Route::get($prefix.'/{slug}', [DocsPageController::class, 'show'])
        ->name($name.'show');
};

// The custom domain goes first: domain-bound routes must be registered before
// anything that could shadow them at the same path.
$customDomain = DocsDomain::configured();

if ($customDomain !== null) {
    Route::domain($customDomain)->group(static fn () => $registerDocsRoutes('', 'docs.domain.'));
}

$registerDocsRoutes('/docs', 'docs.web.');
