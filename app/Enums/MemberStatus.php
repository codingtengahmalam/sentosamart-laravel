<?php

namespace App\Enums;

/**
 * Where a Member stands on a Business Day (glossary): a New Member joined within the last 30
 * days and is counted apart; of the others, an Active Member's Last Activity is within the last
 * 60 days and an Inactive Member's is longer ago. See App\Monitoring\Rules\MemberActivity.
 */
enum MemberStatus: string
{
    case New = 'new';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Member baru',
            self::Active => 'Member aktif',
            self::Inactive => 'Member tidak aktif',
        };
    }
}
