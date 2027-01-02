<?php

declare(strict_types=1);

namespace Magna\Docs\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Support\DocSearch;
use Magna\Docs\Support\DocsUrls;
use Magna\Docs\Support\DocTree;
use Magna\Docs\Support\PagePresenter;
use Magna\Docs\Support\ReaderLocale;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocsPageController
{
    public function index(Request $request): Response
    {
        // VitePress-style: the docs home IS the first article, rendered at /docs.
        $firstSlug = DocTree::firstSlug();

        if ($firstSlug !== null) {
            $page = DocPage::query()
                ->where('slug', $firstSlug)
                ->visible()
                ->first();

            if ($page !== null) {
                return $this->renderPage($request, $page, isHome: true);
            }
        }

        // Nothing published yet — minimal empty state. There is no content to
        // match, so the chrome simply follows the reader's chosen language.
        ReaderLocale::remember($request);
        $locale = ReaderLocale::preferred($request);

        return PagePresenter::respond(view('docs::pages.index', [
            'tree' => [],
            'currentSlug' => null,
            'currentLocale' => $locale,
            'preferredLocale' => $locale,
            'title' => __('docs::docs.documentation', [], $locale),
            'description' => __('docs::docs.browse_documentation', [], $locale),
            'canonical' => DocsUrls::canonical('index'),
        ]));
    }

    public function show(Request $request, string $slug): Response
    {
        $page = DocPage::query()
            ->where('slug', $slug)
            ->visible()
            ->firstOrFail();

        return $this->renderPage($request, $page, isHome: false);
    }

    private function renderPage(Request $request, DocPage $page, bool $isHome): Response
    {
        $baseUrl = $isHome ? DocsUrls::canonical('index') : DocsUrls::canonical('show', $page->slug);

        return PagePresenter::render($request, $page, fn (string $locale): array => DocTree::build($locale), $baseUrl, $isHome, [
            'helpfulCount' => (int) Cache::get("docs:feedback:{$page->slug}:yes", 0),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        return response()->json(DocSearch::results(DocPage::query()->visible(), $request));
    }

    public function feedback(Request $request): JsonResponse
    {
        // Feedback is stored in cache keyed by page slug + vote.
        // Lightweight: no DB table needed for simple thumbs up/down counts.
        $slug = (string) $request->input('slug', '');
        $vote = $request->input('vote'); // 'yes' | 'no'

        if (! in_array($vote, ['yes', 'no'], true)) {
            return response()->json(['ok' => false], 422);
        }

        // Only accept feedback for a real published page — prevents unbounded,
        // attacker-controlled cache keys from being created via the slug.
        $isPublishedPage = DocPage::query()
            ->where('slug', $slug)
            ->visible()
            ->exists();

        if (! $isPublishedPage) {
            return response()->json(['ok' => false], 422);
        }

        $key = "docs:feedback:{$slug}:{$vote}";
        $count = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $count, now()->addYear());

        return response()->json(['ok' => true, 'count' => $count]);
    }

    /**
     * Serve the plugin's own pre-compiled front-end assets (Tailwind CSS + Prism).
     *
     * These ship inside the plugin already built, so installing the plugin needs
     * no `npm`/build step on the host — matching the "install and go" model. A
     * strict filename whitelist means no user input ever reaches the filesystem.
     */
    /** Filenames this endpoint is allowed to serve. */
    private const ASSET_TYPES = [
        'docs.css' => 'text/css',
        'prism.js' => 'text/javascript',
        'prism-tomorrow.css' => 'text/css',
    ];

    /**
     * Cache-busting URL for a plugin asset — appends the file's mtime so a
     * rebuilt asset is fetched fresh instead of a stale cached copy.
     */
    public static function assetUrl(string $file): string
    {
        $path = dirname(__DIR__, 3).'/public/'.$file;
        $version = is_file($path) ? (string) filemtime($path) : null;

        return DocsUrls::here('asset', $file).($version !== null ? '?v='.$version : '');
    }

    public function asset(string $file): BinaryFileResponse
    {
        $types = self::ASSET_TYPES;

        $path = dirname(__DIR__, 3).'/public/'.$file;

        abort_unless(isset($types[$file]) && is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $types[$file],
            // Long-lived but revalidated (response()->file sets Last-Modified),
            // so a plugin update re-serves fresh content.
            'Cache-Control' => 'public, max-age=86400, must-revalidate',
        ]);
    }

    public function sitemap(): Response
    {
        $pages = DocPage::query()
            ->visible()
            ->get(['slug', 'updated_at']);

        $urls = $pages->map(fn (DocPage $page) => sprintf(
            '<url><loc>%s</loc><lastmod>%s</lastmod></url>',
            e(DocsUrls::canonical('show', $page->slug)),
            $page->updated_at->toAtomString(),
        ))->implode('');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$urls
            .'</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
