<?php

namespace App\Models\Money;

use App\Models\Money\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Recurring extends Model
{
    use BelongsToOwner;

    protected $table = 'mm_recurrings';

    protected $fillable = [
        'user_id', 'type', 'amount', 'fee', 'vat', 'account_id', 'to_account_id', 'category_id',
        'person_id', 'title', 'note', 'frequency', 'start_date', 'runs', 'next_date', 'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fee' => 'decimal:2',
        'vat' => 'decimal:2',
        'start_date' => 'date',
        'next_date' => 'date',
        'is_active' => 'boolean',
    ];

    public const FREQUENCIES = ['weekly' => 'Every week', 'monthly' => 'Every month', 'yearly' => 'Every year'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    /** Active ones whose date has arrived. */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereDate('next_date', '<=', now()->toDateString());
    }

    /** The date of the n-th occurrence, counting the first as zero. */
    public function dateFor(int $n): Carbon
    {
        $start = $this->start_date->copy();

        return match ($this->frequency) {
            'weekly' => $start->addWeeks($n),
            'yearly' => $start->addYearsNoOverflow($n),
            default => $start->addMonthsNoOverflow($n),
        };
    }

    /** Move on to the following due date, whether this one was paid or skipped. */
    public function advance(): void
    {
        $runs = $this->runs + 1;

        $this->update(['runs' => $runs, 'next_date' => $this->dateFor($runs)]);
    }

    /** An entry can only be posted while everything it points at is still in use. */
    public function isPostable(): bool
    {
        return $this->account?->is_active
            && ($this->type !== 'transfer' || $this->toAccount?->is_active)
            && (! in_array($this->type, Transaction::CATEGORY_TYPES, true) || $this->category?->is_active)
            && (! in_array($this->type, Transaction::PERSON_TYPES, true) || $this->person?->is_active);
    }
}
