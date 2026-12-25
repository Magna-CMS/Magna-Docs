<?php

declare(strict_types=1);

namespace Magna\Docs\Filament\Resources;

use Illuminate\Database\Eloquent\Model;
use Magna\Docs\Support\DocsEditors;

/**
 * Authorization shared by the docs resources: anyone with `docs.pages.view`
 * may see them, managing (create, edit, delete) is for docs editors. Reuses
 * the docs.pages.* permissions the plugin declares in magna.json.
 */
trait GuardsDocsResource
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('docs.pages.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return DocsEditors::canManage(auth()->user());
    }

    public static function canEdit(Model $record): bool
    {
        return DocsEditors::canManage(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return DocsEditors::canManage(auth()->user());
    }

    public static function canDeleteAny(): bool
    {
        return DocsEditors::canManage(auth()->user());
    }
}
