<?php

declare(strict_types=1);

namespace Magna\Docs\Spaces;

use Illuminate\Validation\Rule;
use Magna\Docs\Models\DocSpace;

/**
 * Validation for the space endpoints. Every existence and uniqueness check is
 * limited to the one space, so an answer never reveals anything about another.
 */
final class SpaceRules
{
    private const SLUG = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** @return array<string, list<mixed>> */
    public static function collection(DocSpace $space, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:190', self::SLUG, Rule::unique('doc_collections', 'slug')->where('space_id', $space->getKey())->ignore($ignoreId)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            // Both are written into the page's markup, hence the strict shapes.
            'icon' => ['sometimes', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'color' => ['sometimes', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function page(DocSpace $space, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';
        $inSpace = fn (string $table) => Rule::exists($table, 'id')->where('space_id', $space->getKey());

        return [
            'collection_id' => [$required, 'integer', $inSpace('doc_collections')],
            'parent_id' => ['sometimes', 'nullable', 'integer', $inSpace('docs_pages'), Rule::notIn($ignoreId === null ? [] : [$ignoreId])],
            'title' => [$required, 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:190', self::SLUG, Rule::unique('docs_pages', 'slug')->where('space_id', $space->getKey())->ignore($ignoreId)],
            'content' => ['sometimes', 'nullable', 'string', 'max:500000'],
            'excerpt' => ['sometimes', 'nullable', 'string', 'max:500'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
