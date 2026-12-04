<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'name',
        'email',
        'phone',
        'birthdate',
        'address',
        'id_photo_path',
        'profile_completed_at',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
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
            'birthdate' => 'date',
            'profile_completed_at' => 'immutable_datetime',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->public_id ??= (string) Str::ulid();
            $user->email = Str::lower(trim($user->email));
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('email')) {
                $user->email = Str::lower(trim($user->email));
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function hasIdPhoto(): bool
    {
        return filled($this->id_photo_path);
    }

    public function hasCompleteProfile(): bool
    {
        return filled($this->name)
            && filled($this->phone)
            && $this->birthdate !== null
            && $this->hasIdPhoto();
    }
}
