<?php

declare(strict_types=1);

namespace Magna\Docs\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Collections and pages that belong to a space are private to a tenant. This
 * global scope keeps them out of every ordinary query — public routes, search,
 * sitemaps, the delivery API, the admin panel, export, and any third-party
 * code — so reaching them takes an explicit inSpace($space).
 */
final class PublicSiteScope implements Scope
{
    /** @param  Builder<Model>  $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereNull($model->qualifyColumn('space_id'));
    }
}
