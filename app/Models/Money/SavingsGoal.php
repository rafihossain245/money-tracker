<?php

namespace App\Models\Money;

use App\Models\Money\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsGoal extends Model
{
    use BelongsToOwner;

    protected $table = 'mm_savings_goals';

    protected $fillable = [
        'user_id', 'name', 'target_amount', 'saved_amount', 'target_date',
        'account_id', 'status', 'note',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'saved_amount' => 'decimal:2',
        'target_date' => 'date',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /**
     * A linked account is the truth when there is one, so paying into the
     * savings account is all it takes to move the bar.
     */
    public function progressAmount(): float
    {
        return $this->account
            ? (float) $this->account->current_balance
            : (float) $this->saved_amount;
    }

    public function progressPercent(): float
    {
        if ((float) $this->target_amount <= 0) {
            return 0;
        }

        return min(100, round($this->progressAmount() / (float) $this->target_amount * 100, 1));
    }

    public function remaining(): float
    {
        return max(0, (float) $this->target_amount - $this->progressAmount());
    }
}
