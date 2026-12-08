<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Format Rupiah & tanggal Indonesia (WIB). */
class Fmt
{
    private const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    private const BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public static function rp(int|float|null $n): string
    {
        return 'Rp'.number_format((int) round((float) $n), 0, ',', '.');
    }

    private static function wib(CarbonInterface|string|null $d): ?Carbon
    {
        if ($d === null || $d === '') {
            return null;
        }
        return Carbon::parse($d)->setTimezone('Asia/Jakarta');
    }

    public static function date(CarbonInterface|string|null $d): string
    {
        $c = self::wib($d);
        return $c ? $c->day.' '.self::BULAN[$c->month - 1].' '.$c->year : '—';
    }

    public static function dt(CarbonInterface|string|null $d): string
    {
        $c = self::wib($d);
        return $c ? self::date($c).', '.$c->format('H.i').' WIB' : '—';
    }

    public static function long(CarbonInterface|string|null $d = null): string
    {
        $c = self::wib($d ?? now());
        return self::HARI[$c->dayOfWeek].', '.$c->day.' '.self::BULAN_PANJANG[$c->month - 1].' '.$c->year;
    }

    public static function monthYear(CarbonInterface|string|null $d = null): string
    {
        $c = self::wib($d ?? now());
        return self::BULAN_PANJANG[$c->month - 1].' '.$c->year;
    }

    public static function greet(): string
    {
        $h = now('Asia/Jakarta')->hour;
        return $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
    }
}
