<?php

declare(strict_types=1);

namespace Magna\Docs\Models;

use Illuminate\Database\Eloquent\Builder;
use Magna\Docs\Models\Scopes\PublicSiteScope;
use Magna\Docs\Spaces\CrossSpaceException;

/**
 * Shared by collections and pages: hidden from ordinary queries once in a
 * space, and never moved between spaces (or between a space and the public
 * site) after creation. space_id is deliberately not fillable.
 *
 * @property int|null $space_id
 */
trait BelongsToSpace
{
    public static function bootBelongsToSpace(): void
    {
        static::addGlobalScope(new PublicSiteScope);

        static::saving(function (self $model): void {
            if ($model->exists && $model->isDirty('space_id')) {
                throw CrossSpaceException::moved();
            }

            if (! $model->exists || $model->isDirty('space_id')) {
                $model->setAttribute('space_scope', (int) ($model->space_id ?? 0));
            }
        });
    }

    /**
     * Only this space's records. The one way past the public-site scope.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeInSpace(Builder $query, DocSpace $space): Builder
    {
        return $query->withoutGlobalScope(PublicSiteScope::class)
            ->where($query->getModel()->qualifyColumn('space_id'), $space->getKey());
    }
}
