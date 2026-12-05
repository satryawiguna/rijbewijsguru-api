<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Laravel\Sanctum\HasApiTokens; // Pastikan baris ini ada
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;
    use HasApiTokens, HasRoles, Billable;

    public $incrementing = false;

    public $keyType = 'string';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'email',
        'password',
        'pin',
        'is_enable',
        'email_verified_at',
        'last_login_at',
        'two_factor_code',
        'two_factor_expires_at',
        'two_factor_attempts',
        'two_factor_last_attempt_at',
        'failed_login_attempts',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'string',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_expires_at' => 'datetime',
            'two_factor_last_attempt_at' => 'datetime',
            'is_enable' => 'boolean',
            'password' => 'hashed',
            'failed_login_attempts' => 'integer',
        ];
    }

    /**
     * Get the profile associated with the user.
     */
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Get the student exams for the user.
     */
    public function studentExams()
    {
        return $this->hasMany(StudentExam::class);
    }

    /**
     * Get the subscriptions for the user.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the domain associated with the user.
     */
    public function domain()
    {
        return $this->hasOne(Domain::class);
    }

    /**
     * Get the partner students where this user is the partner.
     */
    public function partnerStudents()
    {
        return $this->hasMany(PartnerStudent::class, 'partner_id');
    }

    /**
     * Get the partner students where this user is the student.
     */
    public function enrolledPartnerStudents()
    {
        return $this->hasMany(PartnerStudent::class, 'student_id');
    }

    /**
     * Generate a secure 6-digit two-factor authentication code.
     *
     * @return string
     */
    public function generateTwoFactorCode(): string
    {
        // Generate a cryptographically secure 6-digit code
        $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        
        $this->update([
            'two_factor_code' => $code,
            'two_factor_expires_at' => now()->addMinutes(10),
            'two_factor_attempts' => 0,
            'two_factor_last_attempt_at' => null,
        ]);

        return $code;
    }

    /**
     * Verify if the provided 2FA code is valid.
     *
     * @param string $code
     * @return bool
     */
    public function isTwoFactorCodeValid(string $code): bool
    {
        // Check if code exists and hasn't expired
        if (!$this->two_factor_code || !$this->two_factor_expires_at) {
            return false;
        }

        // Check if code has expired
        if ($this->two_factor_expires_at->isPast()) {
            $this->clearTwoFactorCode();
            return false;
        }

        // Use hash_equals for timing-safe comparison
        return hash_equals($this->two_factor_code, $code);
    }

    /**
     * Check if user can attempt 2FA verification (rate limiting).
     *
     * @return bool
     */
    public function canAttemptTwoFactor(): bool
    {
        // Allow if no previous attempts
        if (!$this->two_factor_last_attempt_at) {
            return true;
        }

        // Allow if more than 1 minute has passed since last attempt
        if ($this->two_factor_last_attempt_at->diffInMinutes(now()) >= 1) {
            return true;
        }

        // Allow if less than 3 attempts in the current minute
        return $this->two_factor_attempts < 3;
    }

    /**
     * Record a failed 2FA attempt.
     */
    public function recordTwoFactorAttempt(): void
    {
        $now = now();
        
        // Reset attempts if more than 1 minute has passed
        if (!$this->two_factor_last_attempt_at || 
            $this->two_factor_last_attempt_at->diffInMinutes($now) >= 1) {
            $this->two_factor_attempts = 0;
        }

        $this->update([
            'two_factor_attempts' => $this->two_factor_attempts + 1,
            'two_factor_last_attempt_at' => $now,
        ]);
    }

    /**
     * Reset 2FA attempts counter.
     */
    public function resetTwoFactorAttempts(): void
    {
        $this->update([
            'two_factor_attempts' => 0,
            'two_factor_last_attempt_at' => null,
        ]);
    }

    /**
     * Clear 2FA code and related data.
     */
    public function clearTwoFactorCode(): void
    {
        $this->update([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
            'two_factor_attempts' => 0,
            'two_factor_last_attempt_at' => null,
        ]);
    }

    /**
     * Increment the failed login attempts counter.
     *
     * @return int The new count after incrementing.
     */
    public function incrementFailedLoginAttempts(): int
    {
        $this->increment('failed_login_attempts');
        return $this->failed_login_attempts;
    }

    /**
     * Reset the failed login attempts counter to 0.
     */
    public function resetFailedLoginAttempts(): void
    {
        $this->update(['failed_login_attempts' => 0]);
    }

    /**
     * Lock the account by setting is_enable to false.
     */
    public function lockAccount(): void
    {
        $this->update(['is_enable' => false]);
    }

    /**
     * Get the student badges for the user.
     */
    public function studentBadges()
    {
        return $this->hasMany(StudentBadge::class);
    }

    /**
     * Get the badges earned by the user through student badges.
     */
    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'student_badges')
            ->withPivot('earned_at', 'notified_at')
            ->withTimestamps();
    }
}
