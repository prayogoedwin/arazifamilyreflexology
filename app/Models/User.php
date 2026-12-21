<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Pelanggan\Pelanggan;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'theme_preference',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->cachedRoleNames(), true);
    }

    public function hasRoles(array $roles): bool
    {
        return count(array_intersect($roles, $this->cachedRoleNames())) > 0;
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->cachedPermissionNames(), true);
    }

    public function assignRole(string|Role $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->syncWithoutDetaching([$role->id]);
        $this->forgetAccessCache();
    }

    public function removeRole(string|Role $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->detach($role->id);
        $this->forgetAccessCache();
    }

    public function forgetAccessCache(): void
    {
        Cache::forget($this->roleCacheKey());
        Cache::forget($this->permissionCacheKey());
    }

    public static function forgetAccessCacheForRole(Role $role): void
    {
        $role->users()->pluck('users.id')->each(function ($userId) {
            Cache::forget('user.'.$userId.'.roles');
            Cache::forget('user.'.$userId.'.permissions');
        });
    }

    private function cachedRoleNames(): array
    {
        return Cache::remember($this->roleCacheKey(), 300, function () {
            return $this->roles()->pluck('name')->all();
        });
    }

    private function cachedPermissionNames(): array
    {
        return Cache::remember($this->permissionCacheKey(), 300, function () {
            return $this->roles()
                ->with('permissions:id,name')
                ->get()
                ->pluck('permissions')
                ->flatten()
                ->pluck('name')
                ->unique()
                ->values()
                ->all();
        });
    }

    private function roleCacheKey(): string
    {
        return 'user.'.$this->id.'.roles';
    }

    private function permissionCacheKey(): string
    {
        return 'user.'.$this->id.'.permissions';
    }

    public function cabangs(): BelongsToMany
    {
        return $this->belongsToMany(Cabang::class, 'user_cabangs', 'user_id', 'cabang_id');
    }

    public function terapiss(): HasMany
    {
        return $this->hasMany(Terapis::class);
    }

    public function pelanggans(): HasMany
    {
        return $this->hasMany(Pelanggan::class);
    }
}
