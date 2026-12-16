<?php

namespace App\Enums;

/**
 * What a Pull reads from a Store System. Each Store keeps its last successful Pull per kind.
 */
enum PullKind: string
{
    case Sales = 'sales';
    case Stock = 'stock';
    case Members = 'members';

    /**
     * The stores column holding the Reference Time of the Store's last successful Pull of this kind.
     */
    public function lastSuccessfulPullColumn(): string
    {
        return "last_{$this->value}_pull_at";
    }
}
