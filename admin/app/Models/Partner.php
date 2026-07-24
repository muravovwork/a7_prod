<?php

namespace App\Models;

use App\Services\ApiCacheInvalidator;
use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'name',
        'logo_path',
        'url',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = fn () => app(ApiCacheInvalidator::class)->invalidatePartners();

        static::saved($invalidate);
        static::deleted($invalidate);
    }
}
