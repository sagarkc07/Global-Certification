<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StockStatus: string implements HasColor, HasLabel
{
    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OnOrder = 'on_order';
    case OutOfStock = 'out_of_stock';

    /** At or below this many units a product shows "Only a few left". */
    public const LOW_STOCK_THRESHOLD = 5;

    public static function forQuantity(int $quantity): self
    {
        return match (true) {
            $quantity <= 0 => self::OutOfStock,
            $quantity <= self::LOW_STOCK_THRESHOLD => self::LowStock,
            default => self::InStock,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::InStock => __('In stock'),
            self::LowStock => __('Only a few left'),
            self::OnOrder => __('Available on order'),
            self::OutOfStock => __('Out of stock'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InStock => 'success',
            self::LowStock => 'warning',
            self::OnOrder => 'info',
            self::OutOfStock => 'gray',
        };
    }

    public function isAvailable(): bool
    {
        return $this === self::InStock || $this === self::LowStock;
    }
}
