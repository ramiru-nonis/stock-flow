<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * "role" and "is_active" are deliberately NOT mass assignable, so that no
     * request payload can ever promote or reactivate an account.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * Mirrors the database defaults on freshly instantiated models.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'staff',
        'is_active' => true,
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @param Builder<User> $query */
    public function scopeStaff(Builder $query): void
    {
        $query->where('role', UserRole::Staff);
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Block the account while keeping the row, so historical stock movements
     * still show who performed them. All existing access is revoked at once.
     */
    public function deactivate(): void
    {
        DB::transaction(function (): void {
            $this->forceFill([
                'is_active' => false,
                'remember_token' => Str::random(60), // invalidates "remember me" cookies
            ])->save();

            $this->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $this->getKey())->delete();
            }
        });
    }

    public function activate(): void
    {
        $this->forceFill(['is_active' => true])->save();
    }
}
