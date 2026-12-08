<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'name' => 'UMKMGo',
        'wa' => '+62 812-0000-0000',
        'email' => 'halo@umkmgo.id',
        'address' => 'Jl. Almamater No. 1, Medan',
        'hours' => 'Senin–Sabtu, 08.00–17.00 WIB',
        'bank' => 'Bank Contoh',
        'acc_no' => '0000 1234 5678',
        'acc_name' => 'UMKMGo Digital',
        'qris' => '1',
    ];

    /** @return array<string,string> */
    public static function all_values(): array
    {
        return Cache::remember('umkmgo.settings', 300, function () {
            return array_merge(self::DEFAULTS, static::query()->pluck('value', 'key')->all());
        });
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all_values()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => (string) $v]);
        }
        Cache::forget('umkmgo.settings');
    }
}
