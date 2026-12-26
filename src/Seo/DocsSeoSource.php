<?php

declare(strict_types=1);

namespace Magna\Docs\Seo;

use DateTimeImmutable;
use Illuminate\Database\Eloquent\Collection;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocPageTranslation;
use Magna\Docs\Support\DocsUrls;
use Magna\Seo\Contracts\SeoSubjectSource;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Subjects\SeoSubject;

/**
 * Published docs pages as Magna SEO subjects, so the site's sitemap index,
 * llms.txt and site scan cover the docs the way they cover pages and posts.
 *
 * Each subject is a page at its own address (/docs/{slug}), the same set the
 * docs plugin's /docs/sitemap.xml lists. Translations are not separate
 * subjects: a page read in another language lives at the same address with
 * `?lang=xx`, so they are hreflang alternates of the English page — the very
 * links the page's own head prints.
 *
 * Docs keeps its own titles and descriptions on its pages, so there is no
 * SEO meta model: modelClass() is null.
 */
final class DocsSeoSource implements SeoSubjectSource
{
    public function handle(): string
    {
        return 'docs';
    }

    public function label(): string
    {
        return 'Docs';
    }

    public function resolve(string $id): ?SeoSubject
    {
        $page = DocPage::query()
            ->whereKey($id)
            ->where('status', 'published')
            ->with('translations')
            ->first();

        return $page instanceof DocPage ? $this->subjectFor($page) : null;
    }

    public function chunk(callable $callback, int $size = 500): void
    {
        DocPage::query()
            ->where('status', 'published')
            ->with('translations')
            ->orderBy('id')
            ->chunk($size, function (Collection $pages) use ($callback): void {
                $subjects = [];
                foreach ($pages as $page) {
                    if ($page instanceof DocPage) {
                        $subjects[] = $this->subjectFor($page);
                    }
                }

                if ($subjects !== []) {
                    $callback($subjects);
                }
            });
    }

    public function modelClass(): ?string
    {
        return null;
    }

    public function subjectFor(DocPage $page): SeoSubject
    {
        $url = DocsUrls::canonical('show', $page->slug);

        /** @var list<string> $locales */
        $locales = $page->translations
            ->map(fn (DocPageTranslation $translation): string => (string) $translation->locale)
            ->filter(fn (string $locale): bool => $locale !== '' && $locale !== 'en')
            ->unique()
            ->sort()
            ->values()
            ->all();

        // English first: SEO takes the first alternate as x-default, and the
        // page's own head points x-default at the plain English address.
        $alternates = ['en' => $url];
        foreach ($locales as $locale) {
            $alternates[$locale] = $url.'?lang='.rawurlencode($locale);
        }

        $raw = [];
        if (filled($page->meta_title)) {
            $raw['meta_title'] = trim((string) $page->meta_title);
        }

        $excerpt = filled($page->meta_description) ? (string) $page->meta_description : $page->excerpt;

        return new SeoSubject(
            key: 'docs:'.$page->getKey(),
            type: SubjectType::Doc,
            url: $url,
            title: (string) $page->title,
            locale: 'en',
            indexable: true,
            updatedAt: DateTimeImmutable::createFromInterface($page->updated_at ?? now()),
            plainText: str((string) $page->content)->stripTags()->squish()->toString(),
            excerpt: filled($excerpt) ? trim((string) $excerpt) : null,
            publishedAt: $page->published_at !== null ? DateTimeImmutable::createFromInterface($page->published_at) : null,
            alternates: count($alternates) > 1 ? $alternates : [],
            raw: $raw,
            modelId: (string) $page->getKey(),
        );
    }
}
