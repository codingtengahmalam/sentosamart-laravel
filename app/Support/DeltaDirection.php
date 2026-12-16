<?php

namespace App\Support;

/**
 * Direction of a change, used to pick the tone and arrow of a delta.
 */
enum DeltaDirection: string
{
    case Up = 'up';
    case Down = 'down';
    case Flat = 'flat';

    /**
     * The arrow shown in front of a delta, or null when the value did not change.
     */
    public function arrow(): ?string
    {
        return match ($this) {
            self::Up => '▲',
            self::Down => '▼',
            self::Flat => null,
        };
    }
}
