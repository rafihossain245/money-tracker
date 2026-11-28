<?php

namespace App\Models\Money;

use App\Models\Money\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Person extends Model
{
    use BelongsToOwner, SoftDeletes;

    protected $table = 'mm_people';

    protected $fillable = [
        'user_id', 'name', 'phone', 'relation', 'opening_balance', 'is_active', 'note',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public const RELATIONS = ['Family', 'Friend', 'Colleague', 'Neighbour', 'Business', 'Other'];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'person_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Net position. Positive = they owe me (পাবো), negative = I owe them (দিবো).
     *
     * Summed in SQL rather than through effectOnPerson() so person lists stay a
     * single query; the CASE below mirrors that method exactly.
     */
    public function balance(): float
    {
        $net = (float) $this->transactions()
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ('lend','repay') THEN amount
                                           WHEN type IN ('borrow','collect') THEN -amount
                                           ELSE 0 END), 0) AS net")
            ->value('net');

        return round((float) $this->opening_balance + $net, 2);
    }
}
