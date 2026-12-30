<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Locale;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * A person who signs in. Owns one or more workspaces through memberships (P0-10).
 *
 * Stays in App\Models rather than a module: authentication, Fortify and every
 * module need it, and module models are private to their module (ADR-006).
 * For the same reason it has no relations to workspaces; the Workspace module
 * reads memberships by user id.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $locale
 * @property string|null $timezone
 * @property Carbon|null $terms_accepted_at when they last agreed to the terms (P4-11, Q16)
 * @property string|null $terms_version the version of the terms they agreed to (config legal.version)
 * @property bool $is_staff
 * @property string|null $current_workspace_id
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'locale', 'timezone'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Same as the column default, so a new model answers before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_staff' => false,
    ];

    /**
     * The dashboard language the user chose, used for the UI and for emails sent to them.
     */
    public function preferredLocale(): ?string
    {
        return Locale::tryFrom((string) $this->locale)?->value;
    }

    /**
     * Whether they agreed to the terms in force (config legal.version). Always true while the
     * terms are drafts (config legal.reviewed), which nobody is asked to agree to again.
     */
    public function hasAcceptedCurrentTerms(): bool
    {
        return ! config('legal.reviewed') || $this->terms_version === (string) config('legal.version');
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
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_staff' => 'boolean',
            'terms_accepted_at' => 'datetime',
        ];
    }
}
