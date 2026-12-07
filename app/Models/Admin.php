<?php

namespace App\Models;

use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use App\Traits\Apptraits;

class admin extends Authenticatable
{
    use Apptraits;
    use HasFactory;

    protected $fillable = [
        'username',
        'password',
        'email',
        'is_active',
        'is_hidden',
        'role_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_hidden' => 'boolean',
    ];

    protected $table = 'admins';

    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
    }

    public function isHidden(): bool
    {
        return (bool) $this->is_hidden;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function allows(string $permission): bool
    {
        $this->loadMissing('role.permissions');

        if (! $this->role) {
            return false;
        }

        if ($this->role->key === AdminAccess::SUPER) {
            return true;
        }

        return $this->role->permissions->contains('key', $permission);
    }

    public function isLastSuper(): bool
    {
        $this->loadMissing('role');
        if ($this->role?->key !== AdminAccess::SUPER || ! $this->role_id) {
            return false;
        }

        return static::query()->where('role_id', $this->role_id)->count() === 1;
    }

    public function isOnlyActiveSuper(): bool
    {
        $this->loadMissing('role');
        if ($this->role?->key !== AdminAccess::SUPER || ! $this->is_active || ! $this->role_id) {
            return false;
        }

        return static::query()
            ->where('role_id', $this->role_id)
            ->where('is_active', true)
            ->where('id', '!=', $this->id)
            ->doesntExist();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(self::class, 'updated_by');
    }

    public function stampCurrentAdmin(bool $creating = false): void
    {
        $actorId = Auth::guard('admin')->id();
        if (! $actorId) {
            return;
        }

        if ($creating && empty($this->created_by)) {
            $this->created_by = $actorId;
        }

        $this->updated_by = $actorId;
    }
}
