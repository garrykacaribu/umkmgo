<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Addon extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'price', 'unit', 'icon'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function isMonthly(): bool
    {
        return $this->unit === 'bulan';
    }
}
