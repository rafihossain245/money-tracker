<?php

namespace App\Models\Money;

use App\Models\Money\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use BelongsToOwner, SoftDeletes;

    protected $table = 'mm_accounts';

    protected $fillable = [
        'user_id', 'name', 'type', 'account_number', 'opening_balance', 'current_balance',
        'currency', 'color', 'icon', 'include_in_total', 'is_active', 'sort_order', 'note',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'include_in_total' => 'boolean',
        'is_active' => 'boolean',
    ];

    public const TYPES = [
        'cash' => 'Cash',
        'bank' => 'Bank',
        'mobile' => 'Mobile Banking',
        'investment' => 'Investment',
        'savings' => 'Savings',
        'other' => 'Other',
    ];

    /** Transactions where this account is the source, or the sole side. */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'account_id');
    }

    /** Transactions where this account is the destination of a transfer. */
    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transaction::class, 'to_account_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    /**
     * Fallback swatch so an account always has a colour even before one is picked.
     */
    public function displayColor(): string
    {
        return $this->color ?: match ($this->type) {
            'cash' => '#16a34a',
            'bank' => '#2563eb',
            'mobile' => '#db2777',
            'investment' => '#7c3aed',
            'savings' => '#0891b2',
            default => '#64748b',
        };
    }

    public function displayIcon(): string
    {
        return $this->icon ?: match ($this->type) {
            'cash' => 'fa-wallet',
            'bank' => 'fa-building-columns',
            'mobile' => 'fa-mobile-screen',
            'investment' => 'fa-chart-line',
            'savings' => 'fa-piggy-bank',
            default => 'fa-coins',
        };
    }
}
