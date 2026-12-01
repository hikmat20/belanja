<?php

namespace App\Support;

use Carbon\Carbon;

class Fmt
{
    public static function rp(float|int|string|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }

    public static function qty(float|int|string|null $n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }

    /** Angka dengan titik desimal, untuk nilai input HTML (mis. 2.5). */
    public static function num(float|int|string|null $n): string
    {
        $s = rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');

        return $s === '' ? '0' : $s;
    }

    public static function date(Carbon|string $d): string
    {
        return Carbon::parse($d)->translatedFormat('j F Y');
    }
}
