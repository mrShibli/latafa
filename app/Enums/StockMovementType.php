<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Sale = 'sale';
    case CancelRestore = 'cancel_restore';
    case ReturnRestore = 'return_restore';
    case ReturnDamaged = 'return_damaged';
    case StockIn = 'stock_in';
    case Adjustment = 'adjustment';
    case Damaged = 'damaged';
    case StockCount = 'stock_count';
    case OrderEdit = 'order_edit';
    case Restock = 'restock';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Sale',
            self::CancelRestore => 'Cancel restore',
            self::ReturnRestore => 'Return (sellable)',
            self::ReturnDamaged => 'Return (damaged)',
            self::StockIn => 'Stock in',
            self::Adjustment => 'Adjustment',
            self::Damaged => 'Damaged / lost',
            self::StockCount => 'Stock count',
            self::OrderEdit => 'Order edit',
            self::Restock => 'Restock',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sale, self::Damaged, self::ReturnDamaged => 'danger',
            self::CancelRestore, self::ReturnRestore, self::StockIn, self::Restock => 'success',
            self::StockCount, self::OrderEdit => 'info',
            self::Adjustment => 'warning',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
