<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

/**
 * Shared featured-image handling for the create and edit page forms.
 *
 * The host page must also use IngestsMedia and declare `$libraryImagePath`.
 */
trait ResolvesFeaturedImage
{
    /**
     * @param  array<string, mixed>  $merged
     * @return array<string, mixed>
     */
    protected function resolveFeaturedImage(array $merged): array
    {
        // FileUpload returns an array; DB expects a plain string path.
        if (is_array($merged['featured_image'] ?? null)) {
            $merged['featured_image'] = (string) (array_values(array_filter($merged['featured_image']))[0] ?? '');
        }

        // A media-library selection stands in when no file was uploaded.
        if (empty($merged['featured_image']) && $this->libraryImagePath) {
            $merged['featured_image'] = $this->libraryImagePath;
        }

        // Register a freshly-uploaded featured image into the media library.
        if (! empty($merged['featured_image'])) {
            $merged['featured_image'] = $this->ingestToMedia((string) $merged['featured_image']) ?? $merged['featured_image'];
        }

        return $merged;
    }
}
