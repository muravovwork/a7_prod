<?php

namespace App\Models;

use App\Services\ApiCacheInvalidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'address_line',
        'address_full',
        'city',
        'district',
        'property_type',
        'area_m2',
        'rent_monthly',
        'rent_terms',
        'description',
        'floor_plan_path',
        'presentation_path',
        'characteristics',
        'latitude',
        'longitude',
        'featured_on_home',
        'meta_title',
        'meta_description',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'characteristics' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'featured_on_home' => 'boolean',
            'published_at' => 'datetime',
            'area_m2' => 'integer',
            'rent_monthly' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = function (Property $property): void {
            app(ApiCacheInvalidator::class)->invalidateProperty($property->slug);
        };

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

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
