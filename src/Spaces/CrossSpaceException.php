<?php

declare(strict_types=1);

namespace Magna\Docs\Spaces;

use LogicException;

/** A write that would carry content across a space boundary. */
final class CrossSpaceException extends LogicException
{
    public static function moved(): self
    {
        return new self('Docs content cannot be moved into, out of, or between spaces.');
    }

    public static function foreign(string $relation): self
    {
        return new self("A docs page and its {$relation} must belong to the same space.");
    }
}
