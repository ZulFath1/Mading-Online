<?php

namespace App\Models;

use App\Enums\RoleEnum;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'nim_nip',
        'name',
        'email',
        'password',
        'is_active',
        'email_digest',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'nim_nip', // NFR-04 UU PDP: tidak terekspos pada serialisasi publik
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_digest' => 'boolean',
            'role_id' => 'integer',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function moderations(): HasMany
    {
        return $this->hasMany(Moderation::class, 'moderator_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function postReads(): HasMany
    {
        return $this->hasMany(PostRead::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class, 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role_id === RoleEnum::Admin->value;
    }

    public function isDosen(): bool
    {
        return $this->role_id === RoleEnum::Dosen->value;
    }

    public function isMahasiswa(): bool
    {
        return $this->role_id === RoleEnum::Mahasiswa->value;
    }

    public function isModerator(): bool
    {
        return $this->isAdmin() || $this->isDosen();
    }

    public function roleSlug(): string
    {
        return RoleEnum::tryFrom($this->role_id)?->slug() ?? 'mahasiswa';
    }

    public function roleLabel(): string
    {
        return RoleEnum::tryFrom($this->role_id)?->label() ?? 'Mahasiswa';
    }
}
