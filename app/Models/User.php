<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;
    use HasRoles {
        assignRole as protected assignSpatieRole;
        getPermissionsViaRoles as protected getPermissionsViaRolesThroughRoles;
        hasPermissionTo as protected hasPermissionToThroughRoles;
    }

    protected $fillable = [
        'email',
        'phone',
        'password',
        'full_name',
        'avatar_url',
        'gender',
        'birthday',
        'status',
        'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'birthday' => 'date',
        'permissions_override' => 'boolean',
    ];

    /* ---------- Relations ---------- */

    /* ---------- Helpers ---------- */
    /**
     * URL đầy đủ của avatar — hỗ trợ cả URL external (http) và path storage local.
     */
    public function getAvatarUrlFullAttribute(): ?string
    {
        $v = $this->avatar_url;
        if (empty($v)) {
            return null;
        }

        return str_starts_with($v, 'http') ? $v : asset('storage/'.$v);
    }

    public function canOpenAdminMenu(): bool
    {
        return $this->canAny([
            'dashboard.view', 'product.view', 'inventory.view', 'import-receipt.view',
            'order.view', 'order.refund', 'category.view', 'brand.view', 'attribute.view',
            'coupon.view', 'user.view', 'review.manage', 'content.manage',
            'warehouse.manage', 'supplier.manage',
        ]);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Managed staff and warehouse accounts can replace their role's default permissions.
     *
     * @param  string|int|\BackedEnum|Permission  $permission
     */
    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        if ($this->permissions_override && ! $this->hasRole('admin')) {
            return $this->hasDirectPermission($this->filterPermission($permission, $guardName));
        }

        return $this->hasPermissionToThroughRoles($permission, $guardName);
    }

    public function getPermissionsViaRoles(): Collection
    {
        if ($this->permissions_override && ! $this->hasRole('admin')) {
            return collect();
        }

        return $this->getRoleDefaultPermissions();
    }

    public function getRoleDefaultPermissions(): Collection
    {
        return $this->getPermissionsViaRolesThroughRoles();
    }

    public function adminProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Admin::class, 'user_id');
    }

    public function assignRole(...$roles): static
    {
        $this->assignSpatieRole(...$roles);
        if ($this->exists && $this->roles()->whereIn('roles.name', Admin::ROLES)->where('roles.guard_name', 'web')->exists()) {
            Admin::record($this->getKey());
            $this->unsetRelation('adminProfile');
        }

        return $this;
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'created_by_user_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->latest();
    }

    public function defaultAddress()
    {
        return $this->hasOne(Address::class)->where('is_default', true);
    }
}
