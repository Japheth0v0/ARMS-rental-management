<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'apartment_id','unit_type_id','unit_number','floor',
        'status','water_meter_number','previous_water_reading',
    ];

    protected $casts = [
        'previous_water_reading' => 'decimal:2',
    ];

    public function apartment()    { return $this->belongsTo(Apartment::class); }
    public function unitType()     { return $this->belongsTo(UnitType::class); }
    public function tenants()      { return $this->hasMany(Tenant::class); }
    public function payments()     { return $this->hasMany(Payment::class); }
    public function waterReadings(){ return $this->hasMany(WaterReading::class); }
    public function penalties()    { return $this->hasMany(RentPenalty::class); }
    public function serviceCharges(){ return $this->hasMany(ServiceCharge::class); }
    public function inspections()  { return $this->hasMany(Inspection::class); }
    public function maintenanceRequests() { return $this->hasMany(MaintenanceRequest::class); }

    /** Currently active tenant in this unit */
    public function activeTenant()
    {
        return $this->hasOne(Tenant::class)->where('status','active');
    }

    /** Rent comes from unit type, not unit itself */
    public function getRentAmountAttribute(): float
    {
        return (float)($this->unitType->rent_amount ?? 0);
    }
}
