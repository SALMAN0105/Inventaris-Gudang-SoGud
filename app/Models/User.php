<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'nip', 'password', 'photo', 'role', 
        'user_type', 'is_verified', 'kejuruan_id', 'program_pelatihan_id',
    ];

    /**
     * --- HELPER 3 ROLE ---
     */
    public function isSuperAdmin() { 
        return $this->role === 'super_admin'; 
    }
    public function isAdmin() { 
        return $this->role === 'admin'; 
    }
    public function isInstruktur() { 
        return $this->role === 'instruktur'; 
    }

    public function getAuthIdentifierName() { 
        return 'email'; 
    }

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
        ];
    }
    
    public function kejuruan() { return $this->belongsTo(Kejuruan::class); }
    public function programPelatihan() { return $this->belongsTo(ProgramPelatihan::class); }
    public function paket() { return $this->belongsTo(Paket::class); }
}