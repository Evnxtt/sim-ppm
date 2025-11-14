<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'email',
        'password',       // Laravel's standard password field (will be processed by setPasswordAttribute)
        'password_hash',  // Original column name
        'nama_lengkap',   // Original column name
        'nip_nidn',
        'is_active',
        'prodi_id',
        'nidn',
        'npp',
        'homebase_jurusan_id',
    ];



    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
        'reset_expires_at' => 'datetime',
    ];

    // Map the original database column to Laravel's expected 'name' field
    public function getNameAttribute()
    {
        return $this->nama_lengkap;
    }

    // Map Laravel's expected 'name' assignment to the original column
    public function setNameAttribute($value)
    {
        $this->attributes['nama_lengkap'] = $value;
    }

    // Map the original database column to Laravel's expected 'password' field
    public function getPasswordAttribute()
    {
        return $this->attributes['password_hash'];
    }

    // Map Laravel's expected 'password' assignment to both original and standard columns
    public function setPasswordAttribute($value)
    {
        $hashedValue = bcrypt($value);
        $this->attributes['password'] = $hashedValue;
        $this->attributes['password_hash'] = $hashedValue;
    }

    /**
     * Get the password for the user.
     *
     * @return string
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
    
    // Relationship to jurusan
    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'homebase_jurusan_id');
    }

    // Relationship to prodi
    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    // Relationship to roles
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role', 'user_id', 'role_id');
    }

    // Check if user has a specific role
    public function hasRole($roleName)
    {
        return $this->roles->contains('name', $roleName);
    }

    // Check if user has any of the given roles
    public function hasAnyRole(...$roles)
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }
        return false;
    }

    // Relationship to roles (singular form for convenience)
    public function role()
    {
        return $this->roles();
    }

    // Get permissions through roles
    public function permissions()
    {
        return Permission::join('role_permission', 'permissions.id', '=', 'role_permission.permission_id')
            ->join('user_role', 'role_permission.role_id', '=', 'user_role.role_id')
            ->where('user_role.user_id', $this->id)
            ->select('permissions.*');
    }

    // Check if user has a specific permission
    public function hasPermission($permissionName)
    {
        // Admin role should have access to everything
        if ($this->hasRole('admin')) {
            return true;
        }

        return $this->permissions()->where('name', $permissionName)->exists();
    }

    // Check if user has any of the given permissions
    public function hasAnyPermission(...$permissions)
    {
        // Admin role should have access to everything
        if ($this->hasRole('admin')) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    // Check if user has all of the given permissions
    public function hasAllPermissions(...$permissions)
    {
        // Admin role should have access to everything
        if ($this->hasRole('admin')) {
            return true;
        }

        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }
    

}