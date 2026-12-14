<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLE_OWNER = 'owner';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_PIC = 'pic';

    public const PERMISSIONS = [
        'manage_items' => 'Kelola barang',
        'manage_stock' => 'Kelola stok (stok awal, penyesuaian, pembatalan)',
        'record_transactions' => 'Catat barang masuk/keluar',
        'view_reports' => 'Lihat laporan',
        'export_reports' => 'Unduh laporan',
    ];

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'branch_id', 'permissions',
        'is_active', 'must_change_password', 'created_by',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPic(): bool
    {
        return $this->role === self::ROLE_PIC;
    }

    public function roleLabel(): string
    {
        return ['owner' => 'Owner', 'admin' => 'Admin', 'pic' => 'PIC'][$this->role];
    }

    public function hasPermission(string $code): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        if (! $this->isAdmin()) {
            return false;
        }

        $granted = $this->permissions ?? [];

        // export_reports tidak sah tanpa view_reports (PRD 6.3).
        if ($code === 'export_reports' && ! in_array('view_reports', $granted, true)) {
            return false;
        }

        return in_array($code, $granted, true);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
