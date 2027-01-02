<?php

declare(strict_types=1);

namespace Magna\Docs\Spaces;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Magna\Docs\Models\DocCollection;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Support\DocTree;

/**
 * Writes to a space's collections and pages. Input is already validated and
 * the caller already authorised; space_id is set here and nowhere else.
 */
final class SpaceContent
{
    /** @param  array<string, mixed>  $data */
    public function createCollection(DocSpace $space, array $data): DocCollection
    {
        $collection = new DocCollection([
            ...$data,
            'slug' => $data['slug'] ?? $this->freeSlug(DocCollection::inSpace($space)->pluck('slug')->all(), (string) $data['title']),
            'order' => $data['order'] ?? DocCollection::inSpace($space)->count(),
        ]);
        $collection->forceFill(['space_id' => $space->getKey()])->save();

        return $collection;
    }

    /** @param  array<string, mixed>  $data */
    public function createPage(DocSpace $space, array $data): DocPage
    {
        $page = new DocPage([
            ...$data,
            'slug' => $data['slug'] ?? $this->freeSlug(DocPage::inSpace($space)->pluck('slug')->all(), (string) $data['title']),
            'content' => $data['content'] ?? '',
            'status' => $data['status'] ?? 'draft',
            'order' => $data['order'] ?? 0,
        ]);
        $page->forceFill(['space_id' => $space->getKey()]);
        $this->stampPublication($page)->save();

        return $page;
    }

    /** @param  array<string, mixed>  $data */
    public function updatePage(DocPage $page, array $data): DocPage
    {
        $this->stampPublication($page->fill($data))->save();

        return $page;
    }

    /** A collection goes with its pages. */
    public function deleteCollection(DocSpace $space, DocCollection $collection): void
    {
        DB::transaction(function () use ($space, $collection): void {
            DocPage::inSpace($space)->where('collection_id', $collection->getKey())->delete();
            $collection->delete();
        });

        DocTree::flush();
    }

    private function stampPublication(DocPage $page): DocPage
    {
        $published = $page->status === 'published';
        $page->is_published = $published;

        if ($published && $page->published_at === null) {
            $page->published_at = now();
        }

        return $page;
    }

    /** @param  array<array-key, mixed>  $taken */
    private function freeSlug(array $taken, string $title): string
    {
        // Titles in scripts Str::slug() cannot transliterate still get a slug.
        $base = Str::limit(Str::slug($title), 180, '') ?: Str::lower((string) Str::ulid());
        $slug = $base;

        for ($n = 2; in_array($slug, $taken, true); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
