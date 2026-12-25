<?php

declare(strict_types=1);

namespace Magna\Docs\Filament\Resources;

use Illuminate\Database\Eloquent\Model;
use Magna\Docs\Support\DocsEditors;

/**
 * Management authorization shared by the docs resources: create, edit and
 * delete are for docs editors. Each resource states its own view audience
 * (`canViewAny`) in its own class, as the architecture guard requires.
 */
trait ManagesDocsRecords
{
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
