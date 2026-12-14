<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\TransactionSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class TransactionNumberGenerator
{
    /** Harus dipanggil di dalam DB::transaction; baris urutan dikunci sampai commit. */
    public function next(int $branchId, string $type, CarbonInterface $date): string
    {
        $day = $date->toDateString();
        $key = ['branch_id' => $branchId, 'type' => $type, 'sequence_date' => $day];

        // insertOrIgnore menghindari galat unik saat dua permintaan membuat baris hari itu bersamaan.
        DB::table('transaction_sequences')->insertOrIgnore([
            ...$key, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $sequence = TransactionSequence::query()->where($key)->lockForUpdate()->firstOrFail();
        $sequence->increment('last_number');

        $code = Branch::query()->whereKey($branchId)->value('code');

        return sprintf('TRX-%s-%s-%s-%04d', $code, strtoupper($type), $date->format('Ymd'), $sequence->last_number);
    }
}
