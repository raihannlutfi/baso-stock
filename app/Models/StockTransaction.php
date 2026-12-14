<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransaction extends Model
{
    use BelongsToBranch;

    protected $fillable = [
        'branch_id', 'transaction_no', 'type', 'transacted_at', 'recorded_at', 'recorded_by',
        'counterparty_name', 'receiver_name', 'notes', 'status',
        'voided_by', 'voided_at', 'void_reason',
    ];

    protected function casts(): array
    {
        return ['transacted_at' => 'datetime', 'recorded_at' => 'datetime', 'voided_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransactionItem::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function typeLabel(): string
    {
        return $this->type === 'in' ? 'Masuk' : 'Keluar';
    }
}
