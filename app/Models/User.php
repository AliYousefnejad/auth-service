<?php

namespace App\Models;

use App\Enums\KycLevel;
use App\Enums\Permission;
use App\Enums\UserStatus;
use App\Notifications\EmailVerificationLink;
use App\Notifications\PasswordResetLink;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token', 'national_code', 'national_code_hash', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kyc_level' => KycLevel::Unverified->value,
        'two_factor_last_step' => 0,
    ];

    /**
     * @return HasMany<KycReview, $this>
     */
    public function kycReviews(): HasMany
    {
        return $this->hasMany(KycReview::class);
    }

    /**
     * @return HasMany<LoginAttempt, $this>
     */
    public function loginAttempts(): HasMany
    {
        return $this->hasMany(LoginAttempt::class);
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->roles->contains(fn (Role $role): bool => $role->hasPermission($permission));
    }

    /**
     * Whether this user has every permission that the other user has.
     */
    public function holdsPermissionsOf(User $user): bool
    {
        return collect(Permission::cases())
            ->every(fn (Permission $permission): bool => ! $user->hasPermission($permission) || $this->hasPermission($permission));
    }

    /**
     * Find the user who proved to own this phone number.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function withVerifiedPhone(Builder $query, string $phone): void
    {
        $query->where('phone', $phone)->whereNotNull('phone_verified_at');
    }

    /**
     * The national code is stored encrypted, so finding duplicates needs a separate keyed hash.
     */
    public static function hashNationalCode(#[\SensitiveParameter] string $nationalCode): string
    {
        return hash_hmac('sha256', $nationalCode, config('app.key'));
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new EmailVerificationLink);
    }

    public function status(): UserStatus
    {
        return $this->isBlocked() ? UserStatus::Blocked : UserStatus::Active;
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Send the reset link from the queue, so the response time does not reveal whether an account exists.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new PasswordResetLink($token));
    }

    /**
     * Store emails in lowercase, because PostgreSQL compares text case-sensitively.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value): string => Str::lower($value));
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => $value === null ? null : PhoneNumber::normalize($value));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'blocked_at' => 'datetime',
            'national_code' => 'encrypted',
            'national_code_verified_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'kyc_level' => KycLevel::class,
            'password' => 'hashed',
        ];
    }
}
