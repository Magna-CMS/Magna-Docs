<?php

declare(strict_types=1);

namespace Magna\Docs\Contracts;

use Illuminate\Http\Request;
use Magna\Docs\Models\DocSpace;

/**
 * Decides who may read and write a docs space. Docs has no opinion of its own
 * and issues no tokens: the host application that owns a space knows its
 * tenants, so it implements this and tags it in its plugin's register():
 *
 *     $this->app->tag([PracticeSpaceAccess::class], SpaceAccessPolicy::TAG);
 *
 * A policy answers only for spaces whose owner_type equals its ownerType().
 * A space is closed when no policy claims its owner type, and also when more
 * than one does.
 *
 * Both methods get the current request, so a policy can read the session, the
 * authenticated user, headers or a signature. Answer false when unsure.
 */
interface SpaceAccessPolicy
{
    /** Container tag implementations are registered under. */
    public const TAG = 'magna.docs.space_access';

    /** The DocSpace::$owner_type this policy answers for, e.g. "acme.team". */
    public function ownerType(): string;

    /** May this request read the space's published pages? */
    public function canView(DocSpace $space, Request $request): bool;

    /** May this request create, change and delete the space's content, drafts included? */
    public function canEdit(DocSpace $space, Request $request): bool;
}
