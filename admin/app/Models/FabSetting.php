<?php

namespace App\Models;

use App\Services\ApiCacheInvalidator;
use Illuminate\Database\Eloquent\Model;

class FabSetting extends Model
{
    public const SINGLETON_ID = 1;

    protected $table = 'fab_settings';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'photo_path',
        'name',
        'subtitle',
        'message',
        'phone',
        'whatsapp_url',
        'telegram_url',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'is_visible' => 'boolean',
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
                'name' => 'Консультант',
                'is_visible' => false,
            ]
        );
    }
}
