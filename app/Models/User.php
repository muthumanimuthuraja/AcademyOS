<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'must_change_password', 'is_demo', 'username', 'faculty_subject', 'emp_id', 'school'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'is_demo' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function memberships()
    {
        return $this->hasMany(TenantMembership::class);
    }
}
