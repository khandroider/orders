<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OrderType: string implements HasLabel
{
    case Standard = 'standard';
    case Express = 'express';
    case Wholesale = 'wholesale';

    public function getLabel(): string
    {
        return match ($this) {
            self::Standard => 'Стандартный',
            self::Express => 'Срочный',
            self::Wholesale => 'Оптовый',
        };
    }
}
