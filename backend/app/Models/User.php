<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name','email','phone','role','password','is_active','landlord_id',
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'password'  => 'hashed',
        'is_active' => 'boolean',
    ];

    // ── Role helpers ──────────────────────────────────
    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isLandlord(): bool   { return $this->role === 'landlord'; }
    public function isCaretaker(): bool  { return $this->role === 'caretaker'; }

    // ── Relationships ─────────────────────────────────
    public function apartments()
    {
        return $this->hasMany(Apartment::class, 'landlord_id');
    }

    /** Apartments assigned to this caretaker */
    public function assignedApartments()
    {
        return $this->belongsToMany(
            Apartment::class,
            'caretaker_apartments',
            'caretaker_id',
            'apartment_id'
        );
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
