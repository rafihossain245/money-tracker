<?php

namespace App\Models\Money\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Every money record belongs to exactly one person. Stamping user_id on create
 * and filtering on read here means no controller has to remember to do it.
 */
trait BelongsToOwner
{
    protected static function bootBelongsToOwner(): void
    {
        static::creating(function ($model) {
            if (empty($model->user_id) && Auth::check()) {
                $model->user_id = Auth::id();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Restrict to the signed-in person's records. Pass an id to override.
     */
    public function scopeOwned(Builder $query, ?int $userId = null): Builder
    {
        return $query->where($this->getTable() . '.user_id', $userId ?? Auth::id());
    }
}
