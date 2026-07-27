<?php

namespace App\Support;

final class AdminLabels
{
    /** @var array<string, string> */
    public const LEAD_SOURCES = [
        'home' => 'Главная',
        'contacts' => 'Контакты',
        'fab' => 'Плавающая кнопка',
        'property' => 'Карточка объекта',
    ];

    /** @var array<string, string> */
    public const LEAD_STATUSES = [
        'new' => 'Новое',
        'in_progress' => 'В работе',
        'done' => 'Закрыто',
        'spam' => 'Спам',
    ];

    public static function leadSource(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return self::LEAD_SOURCES[$value] ?? $value;
    }

    public static function leadStatus(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return self::LEAD_STATUSES[$value] ?? $value;
    }
}
