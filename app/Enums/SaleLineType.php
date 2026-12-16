<?php

namespace App\Enums;

/**
 * The kind of a sale line. Returns and voids carry a negative quantity and net amount, so
 * Net Sales is the plain sum of net amounts.
 */
enum SaleLineType: string
{
    case Sale = 'sale';
    case Return = 'return';
    case Void = 'void';
}
