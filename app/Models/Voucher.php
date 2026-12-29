<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Voucher extends Model
{
    protected $fillable = [
        'name',
        'code',
        'amount',
        'min_order_amount',
        'expiry_date',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'expiry_date' => 'date',
        'is_active' => 'boolean',
    ];

    public static function ready(): bool
    {
        return Schema::hasTable('vouchers') && Schema::hasColumn('orders', 'voucher_discount');
    }

    public static function supportsCodes(): bool
    {
        return static::ready() && Schema::hasColumn('vouchers', 'code');
    }

    public static function normalizeCode(mixed $code): string
    {
        return is_scalar($code) ? mb_strtoupper(trim((string) $code)) : '';
    }

    public static function codeExists(mixed $code, ?int $ignoreId = null): bool
    {
        $code = static::normalizeCode($code);
        if ($code === '' || ! static::supportsCodes()) {
            return false;
        }

        return static::query()
            ->whereRaw('UPPER(code) = ?', [$code])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    public static function findUsableCode(mixed $code): ?self
    {
        $code = static::normalizeCode($code);
        if ($code === '' || ! static::supportsCodes()) {
            return null;
        }

        return static::query()->usable()->whereRaw('UPPER(code) = ?', [$code])->first();
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('amount', '>', 0)
            ->where(fn ($query) => $query->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', now()->toDateString()));
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->toDateString() < now()->toDateString();
    }

    public function meetsMinimum(float $subtotal): bool
    {
        return $this->min_order_amount === null || round($subtotal, 2) >= round((float) $this->min_order_amount, 2);
    }
}
