<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Apartment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'landlord_id','name','location','address',
        'water_rate','is_active','sold_date','sold_notes',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sold_date'  => 'date',
        'water_rate' => 'decimal:2',
    ];

    public function landlord()   { return $this->belongsTo(User::class, 'landlord_id'); }
    public function caretakers() { return $this->belongsToMany(User::class, 'caretaker_apartments', 'apartment_id', 'caretaker_id'); }
    public function unitTypes()  { return $this->hasMany(UnitType::class); }
    public function units()      { return $this->hasMany(Unit::class); }
    public function tenants()    { return $this->hasMany(Tenant::class); }
    public function payments()   { return $this->hasMany(Payment::class); }
    public function waterReadings() { return $this->hasMany(WaterReading::class); }
    public function maintenanceRequests() { return $this->hasMany(MaintenanceRequest::class); }

    public function occupiedCount(): int
    {
        return $this->units()->where('status','occupied')->count();
    }

    public function vacantCount(): int
    {
        return $this->units()->where('status','vacant')->count();
    }
}
