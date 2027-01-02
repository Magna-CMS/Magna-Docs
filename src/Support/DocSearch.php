<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocPageTranslation;

/**
 * The reader's live search over one set of pages. The caller decides the set
 * (public docs, or one space) by passing an already-restricted query.
 */
final class DocSearch
{
    /**
     * @param  Builder<DocPage>  $pages
     * @return list<array{title: string, slug: string, excerpt: string|null, url: string}>
     */
    public static function results(Builder $pages, Request $request): array
    {
        $q = trim((string) $request->input('q', ''));

        if (mb_strlen($q) < 2) {
            return [];
        }

        // The reader's language: the layout passes it as ?lang and the cookie
        // covers anything else. Search reads it but never sets it.
        $locale = ReaderLocale::preferred($request);
        $translated = $locale !== 'en';
        $like = "%{$q}%";

        $query = $pages->where(function (Builder $query) use ($like, $locale, $translated): void {
            $query->where('title', 'like', $like)
                ->orWhere('excerpt', 'like', $like)
                ->orWhere('content', 'like', $like);

            if ($translated) {
                $query->orWhereHas('translations', fn (Builder $translation) => $translation
                    ->where('locale', $locale)
                    ->where(fn (Builder $match) => $match
                        ->where('title', 'like', $like)
                        ->orWhere('excerpt', 'like', $like)
                        ->orWhere('content', 'like', $like)));
            }
        });

        if ($translated) {
            $query->with(['translations' => fn ($translation) => $translation
                ->where('locale', $locale)
                ->select(['id', 'doc_page_id', 'locale', 'title', 'excerpt'])])
                // A title hit in the reader's language ranks first.
                ->orderByDesc(DocPageTranslation::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('doc_page_id', 'docs_pages.id')
                    ->where('locale', $locale)
                    ->where('title', 'like', $like));
        }

        $query->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', [$like]);

        return array_values($query->limit(8)->get(['id', 'title', 'slug', 'excerpt'])
            ->map(function (DocPage $page) use ($translated): array {
                /** @var DocPageTranslation|null $translation */
                $translation = $translated ? $page->translations->first() : null;
                $title = filled($translation?->title) ? $translation->title : $page->title;
                // A translated page offers its own snippet or none, like the page itself.
                $excerpt = $translation !== null ? $translation->excerpt : $page->excerpt;

                return [
                    'title' => (string) $title,
                    'slug' => (string) $page->slug,
                    'excerpt' => filled($excerpt) ? Str::limit((string) $excerpt, 100) : null,
                    'url' => DocsUrls::here('show', (string) $page->slug),
                ];
            })
            ->all());
    }
}
