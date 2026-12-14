<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionSequence extends Model
{
    protected $fillable = ['branch_id', 'type', 'sequence_date', 'last_number'];

    protected function casts(): array
    {
        return ['sequence_date' => 'date'];
    }
}
