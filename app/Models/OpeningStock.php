<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpeningStock extends Model
{
    use BelongsToBranch;

    protected $fillable = ['branch_id', 'item_id', 'quantity', 'source', 'recorded_by', 'recorded_at'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'recorded_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
