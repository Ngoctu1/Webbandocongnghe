<?php

namespace App\Models;

use App\Enums\RoleCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'password',
        'default_address',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role'            => RoleCode::class,
            'password'        => 'hashed',
            'default_address' => 'array',
            'status'          => 'integer',
        ];
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function roleCode(): string
    {
        return $this->role instanceof RoleCode ? $this->role->value : (string) ($this->role ?: 'customer');
    }

    public function roleLabel(): string
    {
        return $this->role instanceof RoleCode
            ? $this->role->label()
            : (RoleCode::tryFrom((string) $this->role)?->label() ?? 'Khách hàng');
    }

    public function hasRole(string ...$codes): bool
    {
        return in_array($this->roleCode(), $codes, true);
    }

    public function isStaff(): bool
    {
        return $this->hasRole('staff', 'manager');
    }

    public function isManager(): bool
    {
        return $this->hasRole('manager');
    }

    public function permissionCodes(): array
    {
        $enum = $this->role instanceof RoleCode ? $this->role : RoleCode::tryFrom((string) $this->role);

        return $enum ? $enum->permissions() : [];
    }

    public function hasPermission(string $code): bool
    {
        return in_array($code, $this->permissionCodes(), true);
    }
}
