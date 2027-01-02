<?php

declare(strict_types=1);

namespace Magna\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Magna\Docs\Spaces\SpaceVisibility;

/**
 * A private knowledge base belonging to one tenant of a host application,
 * identified by the host's own owner_type and owner_id strings.
 *
 * Create and delete spaces through Magna\Docs\Spaces\Spaces.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $owner_type
 * @property string $owner_id
 * @property SpaceVisibility $visibility
 */
class DocSpace extends Model
{
    protected $table = 'docs_spaces';

    protected $fillable = ['slug', 'name', 'owner_type', 'owner_id', 'visibility'];

    protected $casts = ['visibility' => SpaceVisibility::class];
}
