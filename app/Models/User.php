<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Money\Account;
use App\Models\Money\Transaction;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasRoles;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'is_super_admin',
        'email_verified_at',
        'remember_token',
        'phone',
        'address',
        'contact_person',
        'status', // Added status field
        'deleted_at',
        'created_at',
        'updated_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'is_super_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->username) && ! empty($user->name)) {
                $user->username = static::generateUniqueUsername($user->name, (string) $user->email);
            }

            // Everyone new starts on the free trial. The dates are not fillable,
            // so no form can grant itself more.
            if (! $user->is_super_admin && ! $user->trial_ends_at && ! $user->subscription_ends_at) {
                $user->trial_ends_at = now()->addDays((int) config('billing.trial_days', 14))->endOfDay();
            }
        });
    }

    protected static function generateUniqueUsername($name, string $email = '')
    {
        // A name with no Latin letters can slug to nothing.
        $base = Str::slug($name) ?: (Str::slug(Str::before($email, '@')) ?: 'user');
        $username = $base;
        $counter = 1;

        while (static::withTrashed()->where('username', $username)->exists()) {
            $username = $base.'-'.$counter++;
        }

        return $username;
    }

    /** When the trial or paid time runs out; null means it never does. */
    public function accessEndsAt(): ?Carbon
    {
        if ($this->is_super_admin) {
            return null;
        }

        return collect([$this->trial_ends_at, $this->subscription_ends_at])->filter()->max();
    }

    /** Adds paid time on top of whatever trial or paid time is still left. */
    public function extendSubscription(int $months): void
    {
        $from = collect([now(), $this->trial_ends_at, $this->subscription_ends_at])
            ->filter()
            ->max();

        // The date is not fillable, so no form can grant itself time.
        $this->forceFill(['subscription_ends_at' => Carbon::parse($from)->addMonthsNoOverflow($months)])->save();
    }

    /** Signs the account out everywhere, except the session named. */
    public function forgetOtherSessions(?string $keepId = null): void
    {
        // Only the database driver can be searched by user.
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', $this->id)
            ->when($keepId, fn ($query) => $query->where('id', '!=', $keepId))
            ->delete();
    }

    public function canWrite(): bool
    {
        $ends = $this->accessEndsAt();

        return $ends === null || $ends->isFuture();
    }

    /** Everything this person has recorded in the money ledger. */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function accounts()
    {
        return $this->hasMany(Account::class);
    }
}
