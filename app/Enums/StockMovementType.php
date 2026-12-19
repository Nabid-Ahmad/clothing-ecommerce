<?php

namespace App\Enums;

enum StockMovementType: string
{
    case StockIn = 'stock_in';
    case StockOut = 'stock_out';
    case OrderDeduction = 'order_deduction';
    case OrderRestock = 'order_restock';
    case ReturnRestock = 'return_restock';
    case Adjustment = 'adjustment';
    case Damage = 'damage';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';

    public function label(): string
    {
        return match ($this) {
            self::StockIn => 'Stock Added',
            self::StockOut => 'Stock Removed',
            self::OrderDeduction => 'Sold (Order)',
            self::OrderRestock => 'Cancelled Order Restock',
            self::ReturnRestock => 'Customer Return',
            self::Adjustment => 'Manual Edit',
            self::Damage => 'Damaged / Lost',
            self::TransferIn => 'Transfer In',
            self::TransferOut => 'Transfer Out',
        };
    }

    public function isInbound(): bool
    {
        return in_array($this, [
            self::StockIn,
            self::OrderRestock,
            self::ReturnRestock,
            self::TransferIn,
        ], true);
    }

    public function isOutbound(): bool
    {
        return in_array($this, [
            self::StockOut,
            self::OrderDeduction,
            self::Damage,
            self::TransferOut,
        ], true);
    }
}
