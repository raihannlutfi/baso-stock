<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = ['code', 'name', 'address', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function hasTransactions(): bool
    {
        return StockTransaction::withoutGlobalScopes()->where('branch_id', $this->id)->exists();
    }
}
