<?php

namespace App\Models;

use App\Services\ApiCacheInvalidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class News extends Model
{
    protected $table = 'news';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'cover_path',
        'published_at',
        'meta_title',
        'meta_description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = fn () => app(ApiCacheInvalidator::class)->invalidateNews();

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
