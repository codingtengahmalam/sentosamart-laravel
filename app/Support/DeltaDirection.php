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

    /**
     * The semantic tone of a delta: a rise reads positive, a fall negative, no change neutral.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Up => 'positive',
            self::Down => 'negative',
            self::Flat => 'neutral',
        };
    }

    /**
     * The direction in words, for screen readers that would otherwise read the arrow glyph.
     */
    public function label(): string
    {
        return match ($this) {
            self::Up => 'naik',
            self::Down => 'turun',
            self::Flat => 'tetap',
        };
    }
}
