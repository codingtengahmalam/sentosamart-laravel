<?php

namespace App\Enums;

/**
 * The one job a user has in monitoring. A Role decides which features a user can use and
 * which Alerts they receive, never which Stores they see (ADR 0007). A Regional Manager has
 * an Assigned Region and a Store Manager an Assigned Store; every other Role has neither.
 */
enum Role: string
{
    case Admin = 'admin';
    case BiLead = 'bi_lead';
    case BiAnalyst = 'bi_analyst';
    case RegionalManager = 'regional_manager';
    case StoreManager = 'store_manager';

    /**
     * The Role's name as the UI shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::BiLead => 'BI Lead',
            self::BiAnalyst => 'BI Analyst',
            self::RegionalManager => 'Regional Manager',
            self::StoreManager => 'Store Manager',
        };
    }
}
