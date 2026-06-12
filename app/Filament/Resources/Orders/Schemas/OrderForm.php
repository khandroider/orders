<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('client_id')
                    ->label('Клиент')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('title')
                    ->label('Название')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Тип заказа')
                    ->options(OrderType::class)
                    ->default(OrderType::Standard)
                    ->required(),
                TextInput::make('amount')
                    ->label('Сумма')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('₽')
                    ->required(),
                Select::make('status')
                    ->label('Статус')
                    ->options(OrderStatus::class)
                    ->default(OrderStatus::New)
                    ->required(),
                DatePicker::make('ordered_at')
                    ->label('Дата')
                    ->required()
                    ->default(now()),
            ]);
    }
}
