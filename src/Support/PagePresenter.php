<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Magna\Docs\Models\DocPage;

/** Renders one docs page, for the public site and for spaces alike. */
final class PagePresenter
{
    /**
     * @param  Closure(string): list<array<string, mixed>>  $tree  sidebar tree for a locale
     * @param  string  $baseUrl  the page's own address, without ?lang
     * @param  array<string, mixed>  $extra  further view data
     */
    public static function render(Request $request, DocPage $page, Closure $tree, string $baseUrl, bool $isHome, array $extra = []): Response
    {
        /** @var list<string> $translated */
        $translated = $page->translations()->orderBy('locale')->pluck('locale')->all();
        $pageLocales = array_values(array_unique(['en', ...$translated]));

        // ?lang=xx (remembered in the docs_lang cookie), else the cookie, else
        // English — and only ever a language this page actually has.
        $locale = ReaderLocale::resolve($request, $pageLocales);
        ReaderLocale::remember($request);

        $translation = $locale !== 'en'
            ? $page->translations()->where('locale', $locale)->first()
            : null;

        $displayTitle = filled($translation?->title) ? (string) $translation->title : (string) $page->title;
        $displayContent = $translation !== null ? (string) $translation->content : (string) $page->content;
        // A translated page shows its own summary or none — never the English one.
        $displayExcerpt = $translation !== null ? $translation->excerpt : $page->excerpt;
        $displayExcerpt = filled($displayExcerpt) ? (string) $displayExcerpt : null;

        $updatedAt = $translation->updated_at ?? $page->updated_at ?? now();
        $stamp = $updatedAt->timestamp;
        $cacheKey = "docs:html:{$page->id}:{$locale}:{$stamp}";

        $html = Cache::remember(
            $cacheKey,
            now()->addDays(30),
            fn () => MarkdownRenderer::toHtml($displayContent),
        );

        $toc = TocGenerator::generate($html);
        $breadcrumb = $page->breadcrumb($locale);

        // Prev/next follow the sidebar tree order, so the sequence matches what
        // the reader sees in the navigation panel — titles in their language.
        $nodes = $tree($locale);
        $orderedPages = DocTree::flatPages($nodes);
        $idx = array_search($page->slug, array_column($orderedPages, 'slug'), true);
        $prev = ($idx !== false && $idx > 0) ? $orderedPages[$idx - 1] : null;
        $next = ($idx !== false && $idx < count($orderedPages) - 1) ? $orderedPages[$idx + 1] : null;

        $meta = $translation ?? $page;
        $metaTitle = filled($meta->meta_title)
            ? (string) $meta->meta_title
            : __('docs::docs.page_title', ['title' => $displayTitle], $locale);
        $metaDescription = filled($meta->meta_description)
            ? (string) $meta->meta_description
            : ($displayExcerpt ?? str($displayContent)->stripTags()->limit(160)->toString());

        $canonical = self::localeUrl($baseUrl, $locale);

        // The featured image is the share image — unless the editor hid it from
        // the page, in which case it is not published anywhere and the
        // docs-wide share image (settings) stands in.
        $ogImage = ($page->show_featured_image ?? true) ? PublicMedia::url($page->featured_image) : null;

        return self::respond(view('docs::pages.show', [
            'page' => $page,
            'displayTitle' => $displayTitle,
            'displayExcerpt' => $displayExcerpt,
            'pageLocales' => $pageLocales,
            'currentLocale' => $locale,
            'preferredLocale' => ReaderLocale::preferred($request),
            'alternates' => self::alternates($baseUrl, $pageLocales),
            'html' => $html,
            'toc' => $toc,
            'tree' => $nodes,
            'currentSlug' => $page->slug,
            'breadcrumb' => $breadcrumb,
            'prev' => $prev,
            'next' => $next,
            'isHome' => $isHome,
            'readingMinutes' => $page->readingTimeMinutes($displayContent),
            'updatedAt' => $updatedAt,
            'title' => $metaTitle,
            'description' => $metaDescription,
            'canonical' => $canonical,
            'ogImage' => $ogImage,
            'ogImageAlt' => $displayTitle,
            'jsonLd' => [
                json_encode(array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'TechArticle',
                    'headline' => $displayTitle,
                    'description' => $metaDescription,
                    'inLanguage' => $locale,
                    'image' => $ogImage,
                    'dateModified' => $updatedAt->toAtomString(),
                    'mainEntityOfPage' => $canonical,
                ], fn (mixed $value): bool => $value !== null && $value !== ''), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG),
            ],
            ...$extra,
        ]));
    }

    /** The address of a page in one language: plain for English, `?lang=xx` otherwise. */
    private static function localeUrl(string $baseUrl, string $locale): string
    {
        return $locale === 'en' ? $baseUrl : $baseUrl.'?lang='.rawurlencode($locale);
    }

    /**
     * `<link rel="alternate" hreflang>` targets: one per language the page has,
     * plus x-default (English, the page itself). None for an English-only page.
     *
     * @param  list<string>  $pageLocales
     * @return list<array{hreflang: string, href: string}>
     */
    private static function alternates(string $baseUrl, array $pageLocales): array
    {
        if (count($pageLocales) <= 1) {
            return [];
        }

        $links = array_map(
            fn (string $locale): array => ['hreflang' => $locale, 'href' => self::localeUrl($baseUrl, $locale)],
            $pageLocales,
        );
        $links[] = ['hreflang' => 'x-default', 'href' => $baseUrl];

        return $links;
    }

    /**
     * Wrap a docs HTML view. Which language a page renders in depends on the
     * docs_lang cookie, so the response says so. Nothing in Magna caches these
     * pages (they leave Laravel as `private, no-cache`), but a CDN or proxy put
     * in front of a docs site must not hand one reader's language to another.
     */
    public static function respond(View $view): Response
    {
        return response($view)->header('Vary', 'Cookie');
    }
}
