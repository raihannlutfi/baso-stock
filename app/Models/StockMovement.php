<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ledger append-only: pembaruan dan penghapusan ditolak di level model. */
class StockMovement extends Model
{
    use BelongsToBranch;

    public const UPDATED_AT = null;

    protected $fillable = [
        'branch_id', 'item_id', 'movement_type', 'quantity_change', 'balance_before', 'balance_after',
        'occurred_at', 'stock_transaction_item_id', 'stock_adjustment_id', 'opening_stock_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'decimal:3',
            'balance_before' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $block = fn () => throw new \LogicException('Ledger stok hanya dapat ditambah.');
        static::updating($block);
        static::deleting($block);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
