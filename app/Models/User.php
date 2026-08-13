<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
// The 2FA columns must never leave the server — the encrypted casts would
// otherwise decrypt them into every serialized user (the Inertia auth.user
// prop, API responses, …), leaking the TOTP secret and recovery codes.
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Billable, HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Staff can use the internal messaging system (students/parents cannot).
     */
    public function isStaff(): bool
    {
        return $this->can('messages.manage');
    }

    /**
     * Primary role name used for labels and chips.
     */
    public function primaryRole(): ?string
    {
        return $this->roles->first()?->name;
    }

    /**
     * Whether TOTP two-factor authentication is active for this account.
     *
     * A stored-but-unconfirmed secret (mid-setup) never enforces a challenge.
     */
    public function twoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /**
     * Two-factor authentication is offered to the finance-adjacent staff
     * roles only — admin and accountant — per the system design.
     */
    public function eligibleForTwoFactor(): bool
    {
        return $this->hasAnyRole(['admin', 'accountant']);
    }

    /**
     * The phone number the SMS notification channel should use — the linked
     * guardian record's phone for parent accounts (the one on file with the
     * school), falling back to nothing for everyone else.
     */
    public function routeNotificationForSms(): ?string
    {
        $phone = Guardian::query()
            ->where('user_id', $this->getKey())
            ->value('phone');

        return $phone !== null && trim((string) $phone) !== '' ? $phone : null;
    }
}
