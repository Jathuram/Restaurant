<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'role_id', 'default_branch_id', 'name', 'email', 'phone',
        'avatar', 'pin_code', 'password', 'is_active',
        'last_login_at', 'last_login_ip',
    ];

    protected $hidden = ['password', 'remember_token', 'pin_code'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function defaultBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'default_branch_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_user')->withPivot('is_primary');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function loginActivities(): HasMany
    {
        return $this->hasMany(LoginActivity::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function hasRole(string|array $roles): bool
    {
        $slug = $this->role?->slug;
        if (!$slug) {
            return false;
        }
        return in_array($slug, (array) $roles, true);
    }

    public function isGlobalAdmin(): bool
    {
        return $this->hasRole(['super_admin', 'owner']);
    }

    public function hasPermission(string $slug): bool
    {
        if (!$this->role) {
            return false;
        }
        if ($this->role->slug === 'super_admin') {
            return true;
        }
        $this->loadMissing('role.permissions');
        return $this->role->permissions->contains('slug', $slug);
    }

    public function accessibleBranchIds(): array
    {
        if ($this->isGlobalAdmin()) {
            return Branch::query()->pluck('id')->all();
        }
        $ids = $this->branches()->pluck('branches.id')->all();
        if ($this->default_branch_id && !in_array($this->default_branch_id, $ids, true)) {
            $ids[] = $this->default_branch_id;
        }
        return array_values(array_unique($ids));
    }

    public function canAccessBranch(int $branchId): bool
    {
        if ($this->isGlobalAdmin()) {
            return true;
        }
        return in_array($branchId, $this->accessibleBranchIds(), true);
    }

    public function homeRoute(): string
    {
        return match ($this->role?->slug) {
            'chef' => route('kds.index'),
            'waiter' => route('waiter.index'),
            'cashier' => route('pos.index'),
            'customer' => route('online.menu'),
            default => route('dashboard'),
        };
    }
}
