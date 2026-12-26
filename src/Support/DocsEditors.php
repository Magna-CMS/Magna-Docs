<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

use Magna\Docs\Settings\DocsSettings;
use Magna\Users\User;

/**
 * Who may create, edit and delete docs content: the docs.pages.manage
 * permission, narrowed to the roles chosen under Docs settings when any are
 * chosen. An empty selection means no extra restriction.
 */
final class DocsEditors
{
    public static function canManage(?object $user): bool
    {
        if (! $user instanceof User || ! $user->can('docs.pages.manage')) {
            return false;
        }

        $roles = DocsSettings::get()->editor_roles;

        if ($roles === [] || $user->isSuperAdmin()) {
            return true;
        }

        foreach ($roles as $handle) {
            if (is_string($handle) && $user->hasRole($handle)) {
                return true;
            }
        }

        return false;
    }
}
