<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBalance extends Model
{
    use BelongsToBranch;

    public const UPDATED_AT = 'updated_at';
    public const CREATED_AT = null;

    protected $fillable = ['branch_id', 'item_id', 'quantity', 'min_stock', 'is_active'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'min_stock' => 'decimal:3', 'is_active' => 'boolean'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function isLow(): bool
    {
        return \App\Support\Decimal::cmp($this->quantity, $this->min_stock) <= 0;
    }
}
