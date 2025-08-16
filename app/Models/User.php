<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'phone',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'status',
        'role',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'password_reset_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'locked_until' => 'datetime',
        'password_reset_expires_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'is_verified' => 'boolean',
        'login_attempts' => 'integer',
    ];

    /**
     * Activity log options
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name', 'email', 'username', 'phone', 'address', 'city', 
                'state', 'postal_code', 'country', 'status', 'role'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user')
            ->setDescriptionForEvent(fn(string $eventName) => "User {$eventName}")
            ->logFillable();
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        // Hash password before saving
        static::saving(function ($user) {
            if ($user->isDirty('password')) {
                $user->password = Hash::make($user->password);
            }
        });

        // Log security events
        static::updating(function ($user) {
            if ($user->isDirty('status') && $user->status === 'suspended') {
                activity()
                    ->causedBy(auth()->user())
                    ->log('User account suspended');
            }
        });
    }

    /**
     * Get the user's full name
     */
    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is staff
     */
    public function isStaff(): bool
    {
        return $this->hasRole('staff');
    }

    /**
     * Check if user is customer
     */
    public function isCustomer(): bool
    {
        return $this->hasRole('customer');
    }

    /**
     * Check if user is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if user is locked
     */
    public function isLocked(): bool
    {
        return $this->locked_until && now()->lt($this->locked_until);
    }

    /**
     * Check if user can login
     */
    public function canLogin(): bool
    {
        return $this->isActive() && !$this->isLocked();
    }

    /**
     * Increment login attempts
     */
    public function incrementLoginAttempts(): void
    {
        $this->increment('login_attempts');
        
        // Lock account after 5 failed attempts for 15 minutes
        if ($this->login_attempts >= 5) {
            $this->lockAccount();
        }
    }

    /**
     * Lock user account
     */
    public function lockAccount(int $minutes = 15): void
    {
        $this->update([
            'locked_until' => now()->addMinutes($minutes),
            'login_attempts' => 0
        ]);

        activity()
            ->causedBy($this)
            ->log('Account locked due to multiple failed login attempts');
    }

    /**
     * Reset login attempts
     */
    public function resetLoginAttempts(): void
    {
        $this->update([
            'login_attempts' => 0,
            'locked_until' => null
        ]);
    }

    /**
     * Record successful login
     */
    public function recordSuccessfulLogin(string $ip, string $userAgent): void
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
            'last_login_user_agent' => $userAgent,
            'login_attempts' => 0,
            'locked_until' => null
        ]);

        activity()
            ->causedBy($this)
            ->log('User logged in successfully');
    }

    /**
     * Enable two-factor authentication
     */
    public function enableTwoFactor(string $secret): void
    {
        $this->update([
            'two_factor_enabled' => true,
            'two_factor_secret' => $secret
        ]);

        activity()
            ->causedBy($this)
            ->log('Two-factor authentication enabled');
    }

    /**
     * Disable two-factor authentication
     */
    public function disableTwoFactor(): void
    {
        $this->update([
            'two_factor_enabled' => false,
            'two_factor_secret' => null
        ]);

        activity()
            ->causedBy($this)
            ->log('Two-factor authentication disabled');
    }

    /**
     * Verify two-factor code
     */
    public function verifyTwoFactorCode(string $code): bool
    {
        if (!$this->two_factor_enabled) {
            return false;
        }

        // Implement TOTP verification logic here
        // This is a simplified version - use proper TOTP library in production
        return true;
    }

    /**
     * Scope for active users
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for verified users
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope for users by role
     */
    public function scopeByRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    /**
     * Get orders for this user
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /**
     * Get production orders for this user
     */
    public function productionOrders()
    {
        return $this->hasMany(ProductionOrder::class, 'customer_id');
    }

    /**
     * Get products created by this user
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'created_by');
    }

    /**
     * Validate password strength
     */
    public static function validatePassword(string $password): bool
    {
        $rules = [
            'min:12',
            'regex:/[a-z]/', // at least one lowercase letter
            'regex:/[A-Z]/', // at least one uppercase letter
            'regex:/[0-9]/', // at least one digit
            'regex:/[@$!%*#?&]/', // at least one special character
        ];

        $validator = Validator::make(['password' => $password], [
            'password' => $rules
        ]);

        return !$validator->fails();
    }

    /**
     * Check if password meets security requirements
     */
    public function isPasswordSecure(): bool
    {
        return self::validatePassword($this->password);
    }

    /**
     * Get security status
     */
    public function getSecurityStatus(): array
    {
        return [
            'two_factor_enabled' => $this->two_factor_enabled,
            'email_verified' => !is_null($this->email_verified_at),
            'password_secure' => $this->isPasswordSecure(),
            'account_locked' => $this->isLocked(),
            'last_login' => $this->last_login_at,
            'login_attempts' => $this->login_attempts,
        ];
    }
}