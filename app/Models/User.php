<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasActivity, HasFactory, HasRoles, Notifiable;

    public const ROLES = [
        'administrator' => 'Administrator',
        'manager' => 'Manager',
        'cashier' => 'Cashier',
    ];

    protected $attributes = ['is_active' => true, 'session_version' => 0];

    public function roleName(): ?string
    {
        return $this->getRoleNames()->first();
    }

    public static function roleLabel(?string $role): string
    {
        if ($role === null || $role === '') {
            return __('Cashier');
        }

        return __(self::ROLES[$role] ?? Str::headline($role));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('staff')
            ->logOnly(['name', 'email', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public static function newPasswordRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'min:12', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'];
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
            'is_active' => 'boolean',
            'session_version' => 'integer',
        ];
    }
}
