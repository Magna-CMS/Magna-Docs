<?php

declare(strict_types=1);

namespace Magna\Docs\Spaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Magna\Docs\Models\DocCollection;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Support\DocTree;

/**
 * Space lifecycle, for the host application's own code. There is no HTTP
 * endpoint for it: which tenants get a space is the host's business.
 */
final class Spaces
{
    /** The slug is global (it is the space's URL); a random one is made when none is given. */
    public function create(
        string $ownerType,
        string $ownerId,
        string $name,
        ?string $slug = null,
        SpaceVisibility $visibility = SpaceVisibility::Private,
    ): DocSpace {
        return DocSpace::create([
            'slug' => $slug ?? Str::lower((string) Str::ulid()),
            'name' => $name,
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'visibility' => $visibility,
        ]);
    }

    /** @return Collection<int, DocSpace> */
    public function forOwner(string $ownerType, string $ownerId): Collection
    {
        return DocSpace::query()
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->orderBy('id')
            ->get();
    }

    /** Removes the space and everything in it. */
    public function delete(DocSpace $space): void
    {
        DB::transaction(function () use ($space): void {
            DocPage::inSpace($space)->delete();
            DocCollection::inSpace($space)->delete();
            $space->delete();
        });

        DocTree::flush();
    }
}
