<?php

namespace App\Enums;

/**
 * Where a Store stands in monitoring: added but never pulled, connected after its first
 * successful Pull, or closed. A Deactivated Store keeps its history but is no longer monitored.
 */
enum StoreStatus: string
{
    case NotConnected = 'not_connected';
    case Connected = 'connected';
    case Deactivated = 'deactivated';
}
