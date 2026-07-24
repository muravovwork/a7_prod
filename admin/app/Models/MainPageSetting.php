<?php

namespace App\Models;

use App\Services\ApiCacheInvalidator;
use Illuminate\Database\Eloquent\Model;

class MainPageSetting extends Model
{
    public const SINGLETON_ID = 1;

    protected $table = 'main_page_settings';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'hero_title',
        'hero_subtitle',
        'advantages',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'advantages' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = fn () => app(ApiCacheInvalidator::class)->invalidateMainPage();

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public static function singleton(): self
    {
        return static::query()->firstOrCreate(
            ['id' => self::SINGLETON_ID],
            [
                'hero_title' => 'Коммерческая недвижимость в аренду',
            ]
        );
    }
}
