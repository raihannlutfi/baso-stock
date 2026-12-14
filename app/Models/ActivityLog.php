<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use BelongsToBranch;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'branch_id', 'action', 'subject_type', 'subject_id', 'description', 'properties', 'ip_address',
    ];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    protected static function booted(): void
    {
        $block = fn () => throw new \LogicException('Log aktivitas tidak dapat diubah atau dihapus.');
        static::updating($block);
        static::deleting($block);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
