<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustment extends Model
{
    use BelongsToBranch;

    protected $fillable = [
        'branch_id', 'item_id', 'kind', 'system_quantity', 'counted_quantity', 'difference',
        'reason', 'adjusted_by', 'adjusted_at',
    ];

    protected function casts(): array
    {
        return [
            'system_quantity' => 'decimal:3',
            'counted_quantity' => 'decimal:3',
            'difference' => 'decimal:3',
            'adjusted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $block = fn () => throw new \LogicException('Penyesuaian stok tidak dapat diubah atau dihapus.');
        static::updating($block);
        static::deleting($block);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
