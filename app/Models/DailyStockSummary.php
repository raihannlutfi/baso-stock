<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use App\Models\Concerns\BelongsToBranch;
use App\Support\BusinessDay;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStockSummary extends Model
{
    use BelongsToBranch;

    protected $fillable = [
        'branch_id', 'item_id', 'summary_date', 'opening_qty', 'opening_source', 'opening_set_by',
        'opening_set_reason', 'opening_set_at', 'total_in', 'count_in', 'total_out', 'count_out',
        'total_adjustment', 'count_adjustment', 'closing_qty',
    ];

    protected function casts(): array
    {
        return [
            'summary_date' => 'date',
            'opening_qty' => 'decimal:3',
            'total_in' => 'decimal:3',
            'total_out' => 'decimal:3',
            'total_adjustment' => 'decimal:3',
            'closing_qty' => 'decimal:3',
            'opening_set_at' => 'datetime',
        ];
    }

    /** Penjaga terpusat: hari yang sudah ditutup hanya-baca (PRD 9.3). */
    protected static function booted(): void
    {
        static::updating(function (self $summary) {
            if (BusinessDay::isClosed($summary->getOriginal('summary_date'))) {
                throw new BusinessRuleException('Hari yang sudah ditutup tidak dapat diubah. Lakukan koreksi sebagai penyesuaian stok hari ini.');
            }
        });

        static::deleting(fn () => throw new \LogicException('Ringkasan harian tidak dapat dihapus.'));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function isClosed(): bool
    {
        return BusinessDay::isClosed($this->summary_date);
    }

    public function openingSourceLabel(): string
    {
        return [
            'default' => 'Bawaan',
            'initial' => 'Inisiasi',
            'carried' => 'Otomatis',
            'manual' => 'Manual',
        ][$this->opening_source];
    }
}
