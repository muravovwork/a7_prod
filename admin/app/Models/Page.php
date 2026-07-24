<?php

namespace App\Models;

use App\Services\ApiCacheInvalidator;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'seo_title',
        'seo_description',
        'content',
    ];

    protected static function booted(): void
    {
        $invalidate = fn () => app(ApiCacheInvalidator::class)->invalidatePages();

        static::saved($invalidate);
        static::deleted($invalidate);
    }
}
