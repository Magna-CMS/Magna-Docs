<?php

declare(strict_types=1);

namespace Magna\Docs\Spaces;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Magna\Docs\Contracts\SpaceAccessPolicy;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Support\DocsEditors;
use Magna\Users\User;

/** Asks the registered SpaceAccessPolicy, closed by default. */
final class SpaceGate
{
    public function __construct(private readonly Container $container) {}

    public function canView(DocSpace $space, Request $request): bool
    {
        return $this->policyFor($space)?->canView($space, $request) ?? false;
    }

    /**
     * The policy decides. An admin-panel user must also hold the docs editing
     * permission, and the permission alone never opens a space: there is no
     * super-admin way into a tenant's content.
     */
    public function canEdit(DocSpace $space, Request $request): bool
    {
        if ($this->policyFor($space)?->canEdit($space, $request) !== true) {
            return false;
        }

        $user = $request->user();

        return ! ($user instanceof User && $user->can('panel.access'))
            || DocsEditors::canManage($user);
    }

    private function policyFor(DocSpace $space): ?SpaceAccessPolicy
    {
        $claiming = [];

        foreach ($this->container->tagged(SpaceAccessPolicy::TAG) as $policy) {
            if ($policy instanceof SpaceAccessPolicy && $policy->ownerType() === $space->owner_type) {
                $claiming[] = $policy;
            }
        }

        return count($claiming) === 1 ? $claiming[0] : null;
    }
}
