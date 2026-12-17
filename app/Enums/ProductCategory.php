<?php

namespace App\Enums;

/**
 * The catalog's product categories, stored as their Indonesian names as shown in the UI.
 */
enum ProductCategory: string
{
    case Sembako = 'Sembako';
    case Minuman = 'Minuman';
    case MakananRingan = 'Makanan ringan';
    case SusuDanOlahan = 'Susu dan olahan';
    case KebutuhanRumah = 'Kebutuhan rumah';
    case PerawatanDiri = 'Perawatan diri';
    case Lainnya = 'Lainnya';
}
