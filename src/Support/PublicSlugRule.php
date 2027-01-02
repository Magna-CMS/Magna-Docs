<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

use Closure;
use Illuminate\Validation\Rules\Unique;

/** Slugs are unique per space, so the admin panel's checks look at public docs only. */
final class PublicSlugRule
{
    public static function scope(): Closure
    {
        return fn (Unique $rule): Unique => $rule->whereNull('space_id');
    }
}
