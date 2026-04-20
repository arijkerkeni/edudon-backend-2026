<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name','email','password','phone','role',
        'status','rejection_reason','avatar','locale','adresse','Wilaya','cin','qr_token'
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = ['email_verified_at' => 'datetime'];

    // --- Rôles ---
    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isDirecteur(): bool  { return $this->role === 'directeur'; }
    public function isDonateur(): bool   { return $this->role === 'donateur'; }
    public function isAgent(): bool      { return $this->role === 'agent'; }     // ✅ AJOUTÉ
    public function isApproved(): bool   { return $this->status === 'approved'; }
    public function isPending(): bool    { return $this->status === 'pending'; }

    // --- Relations ---
    public function school()    { return $this->hasOne(School::class); }
    public function donations() { return $this->hasMany(Don::class, 'donor_id'); }
    public function dons()      { return $this->hasMany(Don::class, 'agent_id'); } // ✅ AJOUTÉ
}