<?php

declare(strict_types=1);

namespace Magna\Docs\Spaces;

/**
 * A hint for the host's access policy. Neither value opens a space by itself:
 * every request to either is decided by the SpaceAccessPolicy. Unlisted lets a
 * policy distinguish spaces it is willing to open to holders of a link.
 */
enum SpaceVisibility: string
{
    case Private = 'private';
    case Unlisted = 'unlisted';
}
