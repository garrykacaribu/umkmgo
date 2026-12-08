<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'slug', 'name', 'tagline', 'price', 'est_days', 'revisions', 'renewal_price', 'domain_ext',
        'pages_label', 'products_label', 'emails', 'has_shop', 'has_training', 'features',
        'is_visible', 'is_recommended', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'has_shop' => 'boolean',
            'has_training' => 'boolean',
            'is_visible' => 'boolean',
            'is_recommended' => 'boolean',
            'price' => 'integer',
            'renewal_price' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_visible', true)->orderBy('sort')->orderBy('price');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
