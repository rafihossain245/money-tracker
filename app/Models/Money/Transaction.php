<?php

namespace App\Models\Money;

use App\Models\Money\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One line of the notebook. The `type` constants below are the single source of
 * truth for which way the money runs; nothing else in the app should hard-code
 * a list of types.
 */
class Transaction extends Model
{
    use BelongsToOwner, SoftDeletes;

    protected $table = 'mm_transactions';

    protected $fillable = [
        'user_id', 'type', 'amount', 'fee', 'vat', 'account_id', 'to_account_id',
        'category_id', 'person_id', 'txn_date', 'due_date', 'title', 'note', 'reference', 'attachment',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fee' => 'decimal:2',
        'vat' => 'decimal:2',
        'txn_date' => 'date',
        'due_date' => 'date',
    ];

    public const TYPES = [
        'income' => 'Income',
        'expense' => 'Expense',
        'transfer' => 'Transfer',
        'lend' => 'Lend (money given)',
        'borrow' => 'Borrow (money taken)',
        'collect' => 'Collect (loan returned to me)',
        'repay' => 'Repay (debt paid back)',
    ];

    /** Types where `account_id` gains money. */
    public const MONEY_IN = ['income', 'borrow', 'collect'];

    /** Types where `account_id` loses money. `transfer` is handled separately. */
    public const MONEY_OUT = ['expense', 'lend', 'repay'];

    /** Types that move a person's ledger instead of a category. */
    public const PERSON_TYPES = ['lend', 'borrow', 'collect', 'repay'];

    /** Types that are filed under a category. */
    public const CATEGORY_TYPES = ['income', 'expense'];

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

    public function isMoneyIn(): bool
    {
        return in_array($this->type, self::MONEY_IN, true);
    }

    public function isMoneyOut(): bool
    {
        return in_array($this->type, self::MONEY_OUT, true);
    }

    public function isTransfer(): bool
    {
        return $this->type === 'transfer';
    }

    /**
     * How this transaction changes one account's balance. Fees and VAT leave
     * the primary account, on top of the amount.
     */
    public function effectOnAccount(int $accountId): float
    {
        $delta = 0.0;

        if ((int) $this->account_id === $accountId) {
            $delta += $this->isMoneyIn() ? (float) $this->amount : -(float) $this->amount;
            $delta -= (float) $this->fee + (float) $this->vat;
        }

        if ((int) $this->to_account_id === $accountId) {
            $delta += (float) $this->amount;
        }

        return $delta;
    }

    /**
     * How this transaction changes what a person owes me. Positive means they
     * owe me more (পাবো), negative means I owe them more (দিবো).
     */
    public function effectOnPerson(): float
    {
        return match ($this->type) {
            'lend', 'repay' => (float) $this->amount,
            'borrow', 'collect' => -(float) $this->amount,
            default => 0.0,
        };
    }

    /** Total leaving or entering the wallet, fees and VAT included. */
    public function totalAmount(): float
    {
        return (float) $this->amount + (float) $this->fee + (float) $this->vat;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    /** Short badge text for tables, where the long labels do not fit. */
    public function shortTypeLabel(): string
    {
        return match ($this->type) {
            'lend' => 'Lend',
            'borrow' => 'Borrow',
            'collect' => 'Collect',
            'repay' => 'Repay',
            default => ucfirst((string) $this->type),
        };
    }

    public function scopeBetween(Builder $query, $from, $to): Builder
    {
        return $query->whereBetween('txn_date', [$from, $to]);
    }

    public function scopeOfType(Builder $query, array|string $types): Builder
    {
        return $query->whereIn('type', (array) $types);
    }
}
