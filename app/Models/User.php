<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_HR = 'hr';
    public const ROLE_RESTAURANT = 'restaurant';

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role',
        'is_active',
        'must_change_password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'last_login_at',
        'notify_email',
        'notify_inapp',
        'notify_email_digest',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'notify_email' => 'boolean',
            'notify_inapp' => 'boolean',
            'notify_email_digest' => 'boolean',
        ];
    }

    public function restaurants(): BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class, 'restaurant_user')
            ->withPivot('created_at');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isHr(): bool
    {
        return $this->role === self::ROLE_HR;
    }

    public function isHrOrAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_HR], true);
    }

    public function isRestaurant(): bool
    {
        return $this->role === self::ROLE_RESTAURANT;
    }

    /**
     * Tra ve danh sach ID nha hang user duoc phep truy cap (null neu la Admin/HR -> toan bo).
     *
     * @return array<int>|null
     */
    public function accessibleRestaurantIds(): ?array
    {
        if ($this->isHrOrAdmin()) {
            return null;
        }

        return $this->restaurants()->pluck('restaurants.id')->map(fn ($id) => (int) $id)->all();
    }

    public function canAccessRestaurant(int $restaurantId): bool
    {
        if ($this->isHrOrAdmin()) {
            return true;
        }

        return $this->restaurants()->where('restaurants.id', $restaurantId)->exists();
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function requiresTwoFactorSetup(): bool
    {
        return $this->isHrOrAdmin()
            && (bool) config('shift.require_2fa_for_admin_hr', true)
            && !$this->hasTwoFactorEnabled();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Quản trị (Admin)',
            self::ROLE_HR => 'Nhân sự (HR)',
            default => 'Nhà hàng',
        };
    }
}
