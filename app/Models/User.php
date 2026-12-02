<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'user_id';
    public $timestamps = true;
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    protected $fillable = [
        'username',
        'password_hash',
        'full_name',
        'role_id',
        'class_dept',
        'phone',
        'line_id',
        'status',
    ];

    protected $hidden = [
        'password_hash',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'user_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(UserResponse::class, 'user_id', 'user_id');
    }

    public function roleName(): string
    {
        return (string) ($this->role?->role_name ?? '');
    }

    public function permissionNames(): array
    {
        if (!$this->relationLoaded('role') || !$this->role?->relationLoaded('permissions')) {
            $this->load('role.permissions');
        }

        return $this->role?->permissions->pluck('permission_name')->all() ?? [];
    }

    public function hasRole(string|array $roles): bool
    {
        $current = $this->roleName();
        if (is_array($roles)) {
            return in_array($current, $roles, true);
        }

        return $current === $roles;
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    public function profileDisplayName(): string
    {
        $sessionRole = session('active_role_display');
        $sessionUserId = session('active_role_user_id');
        if (is_string($sessionRole) && $sessionRole !== '' && (int) $sessionUserId === (int) $this->user_id) {
            return $sessionRole;
        }

        return (string) ($this->full_name ?: $this->roleName() ?: $this->username);
    }

    public function profileRoleLabel(): string
    {
        $sessionRole = session('active_role_display');
        $sessionUserId = session('active_role_user_id');
        if (is_string($sessionRole) && $sessionRole !== '' && (int) $sessionUserId === (int) $this->user_id) {
            return $sessionRole;
        }

        return $this->roleName();
    }

    public function toSafeArray(): array
    {
        return [
            'user_id' => (int) $this->user_id,
            'username' => $this->username,
            'full_name' => $this->full_name,
            'class_dept' => $this->class_dept,
            'display_name' => $this->profileDisplayName(),
            'role_id' => (int) $this->role_id,
            'role_name' => $this->roleName(),
            'permissions' => $this->permissionNames(),
        ];
    }
}
