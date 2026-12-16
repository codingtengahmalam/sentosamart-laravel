<?php

namespace App\Enums;

/**
 * What a Report Coverage (glossary) summarises: every Store, one Region or one Store.
 */
enum ReportCoverageKind: string
{
    case AllStores = 'all_stores';
    case Region = 'region';
    case Store = 'store';
}
