<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'assigned_store_id',
        'primary_role_id',
        'created_by',
        'updated_by',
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
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    /**
     * PHASE 4 FIX: Scope to filter only active users.
     * Prevents inactive users from appearing in assignment dropdowns.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * PHASE 4 FIX: Boot method to prevent inactive users from authenticating.
     */
    protected static function booted(): void
    {
        // Revoke all tokens when user is deactivated
        static::updated(function (self $user) {
            if ($user->wasChanged('is_active') && ! $user->is_active) {
                $user->tokens()->delete();
            }
        });
    }

    // Relationships
    public function orders()
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\Order::class, 'current_owner_id');
    }

    public function createdOrders()
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\Order::class, 'created_by');
    }

    public function updatedOrders()
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\Order::class, 'updated_by');
    }

    public function notes()
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\OrderNote::class, 'created_by');
    }

    public function statusLogs()
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\OrderStatusLog::class, 'changed_by');
    }

    public function warehouseTasks()
    {
        return $this->hasMany(\App\Modules\InventoryWarehouse\Models\WarehouseTask::class, 'assigned_to');
    }

    /** Spatie role row used for dashboard UI (explicit primary, not pivot order). */
    public function primaryRole()
    {
        return $this->belongsTo(SpatieRole::class, 'primary_role_id');
    }

    /**
     * Role name for dashboard shell: primary_role_id if it matches an assigned role, else first assigned role.
     */
    public static function computeDashboardRoleName(self $user): ?string
    {
        $user->loadMissing('roles');

        if ($user->primary_role_id) {
            $match = $user->roles->firstWhere('id', (int) $user->primary_role_id);
            if ($match) {
                return $match->name;
            }
        }

        return $user->roles->first()?->name;
    }

    /** Sets dashboard_role on the model for JSON responses (login /me / lists). */
    public function withApiRoleMetadata(): self
    {
        $this->setAttribute('dashboard_role', static::computeDashboardRoleName($this));

        return $this;
    }

    /** Persist primary_role_id from a role name (must exist for current guard). */
    public function setPrimaryRoleByName(string $primaryRoleName): void
    {
        $guard = config('auth.defaults.guard', 'web');
        $id = SpatieRole::where('name', $primaryRoleName)->where('guard_name', $guard)->value('id');
        $this->forceFill(['primary_role_id' => $id])->saveQuietly();
    }

    public function shippingDelegate()
    {
        return $this->hasOne(\App\Modules\Shipping\Models\ShippingDelegate::class, 'user_id');
    }

    /**
     * Get the current store ID for the user.
     * Falls back to assigned_store_id if current_store_id is not set.
     */
    public function getCurrentStoreIdAttribute(): ?int
    {
        return $this->attributes['current_store_id'] ?? $this->assigned_store_id ?? null;
    }
}
