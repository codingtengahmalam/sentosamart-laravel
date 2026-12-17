<?php

namespace App\Enums;

/**
 * The result of a Store's one Sales Drop evaluation of a Business Day: a Drop (Net Sales so
 * far at least 20% below the weekday baseline) raises a Sales Drop Alert; NoDrop doesn't.
 */
enum SalesDropOutcome: string
{
    case Drop = 'drop';
    case NoDrop = 'no_drop';
}
