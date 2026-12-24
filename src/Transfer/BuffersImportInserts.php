<?php

declare(strict_types=1);

namespace Magna\Docs\Transfer;

/**
 * The slug-conflict dispatch and the insert buffer the collection and page
 * importers share: a record either does not exist yet (queue an insert) or
 * collides with one that does (skip, update or duplicate it).
 */
trait BuffersImportInserts
{
    /** @var array<string, int> local slug => id */
    private array $existing = [];

    /** @var list<array<string, mixed>> */
    private array $buffer = [];

    /** @var array<string, string> slug queued for insert => the archive slug it came from */
    private array $pending = [];

    /** @var array<string, list<array<string, mixed>>> archive slug => its translation records, until it has an id */
    private array $pendingTranslations = [];

    /** Report counter bumped for every queued insert. */
    abstract private function createdCounter(): string;

    abstract private function skip(string $slug): void;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $translations
     */
    abstract private function update(string $slug, array $attributes, array $translations): void;

    abstract private function uniqueSlug(string $slug): string;

    abstract private function flush(): void;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $line
     */
    private function resolveConflict(string $slug, array $attributes, array $line): void
    {
        /** @var list<array<string, mixed>> $translations */
        $translations = array_values(array_filter(
            is_array($line['translations'] ?? null) ? $line['translations'] : [],
            static fn (mixed $row): bool => is_array($row),
        ));

        if (! isset($this->existing[$slug])) {
            $this->queueInsert($slug, $slug, $attributes, $translations);

            return;
        }

        match ($this->options->conflict) {
            ConflictStrategy::Skip => $this->skip($slug),
            ConflictStrategy::Update => $this->update($slug, $attributes, $translations),
            ConflictStrategy::Duplicate => $this->queueInsert($slug, $this->uniqueSlug($slug), $attributes, $translations),
        };
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $translations
     */
    private function queueInsert(string $archiveSlug, string $slug, array $attributes, array $translations): void
    {
        $attributes['slug'] = $slug;
        $this->buffer[] = $attributes;
        $this->pending[$slug] = $archiveSlug;
        $this->pendingTranslations[$archiveSlug] = $translations;
        $this->report->add($this->createdCounter());

        if (count($this->buffer) >= DocsArchive::BATCH) {
            $this->flush();
        }
    }
}
