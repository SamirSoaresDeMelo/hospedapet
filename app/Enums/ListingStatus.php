<?php

namespace App\Enums;

enum ListingStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Paused = 'paused';
    case Archived = 'archived';

    /**
     * RF-11: a paused listing is published again to resume it. Archiving is final (RN-23).
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, match ($this) {
            self::Draft => [self::Published],
            self::Published => [self::Paused, self::Archived],
            self::Paused => [self::Published, self::Archived],
            self::Archived => [],
        }, true);
    }
}
