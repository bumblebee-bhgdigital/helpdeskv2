<?php

namespace Platform\Servicepoint\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Niedrig',
            self::Normal => 'Normal',
            self::High => 'Hoch',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Low => '⬇',
            self::Normal => '⭘',
            self::High => '⬆',
        };
    }

    /**
     * Tailwind-Klassen für Prioritäts-Badges (analog TicketEscalationLevel::color()).
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-gray-100 text-gray-700',
            self::Normal => 'bg-blue-100 text-blue-800',
            self::High => 'bg-red-100 text-red-800',
        };
    }

    /**
     * Punkt-Farbe für kompakte Prioritäts-Anzeige.
     */
    public function dotClass(): string
    {
        return match ($this) {
            self::Low => 'bg-gray-400',
            self::Normal => 'bg-blue-500',
            self::High => 'bg-red-500',
        };
    }

    /**
     * Like tryFrom(), but also accepts common aliases (e.g. "medium" → Normal).
     */
    public static function tryFromWithAlias(string $value): ?self
    {
        $aliases = [
            'medium' => self::Normal,
        ];

        return self::tryFrom($value) ?? ($aliases[$value] ?? null);
    }
}
