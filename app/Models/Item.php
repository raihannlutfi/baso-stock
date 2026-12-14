<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $fillable = ['category_id', 'unit_id', 'distributor_id', 'name', 'allow_decimal', 'is_active', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['allow_decimal' => 'boolean', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    /** Satuan terkunci setelah ada pergerakan stok di cabang mana pun (PRD 8). */
    public function hasMovements(): bool
    {
        return StockMovement::withoutGlobalScopes()
            ->where('item_id', $this->id)
            ->where('movement_type', '<>', 'opening')
            ->exists();
    }
}
