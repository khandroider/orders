<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ClientRole: string implements HasLabel
{
    case Regular = 'regular';
    case Vip = 'vip';
    case Partner = 'partner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Regular => 'Обычный',
            self::Vip => 'VIP',
            self::Partner => 'Партнёр',
        };
    }

    /**
     * Backing values of every client segment role.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
