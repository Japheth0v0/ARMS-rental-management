<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'unit_id','apartment_id','landlord_id','name','phone','email','national_id',
        'next_of_kin_name','next_of_kin_phone','move_in_date','move_out_date',
        'lease_end_date','notice_period_days','deposit_amount','deposit_status',
        'deposit_refund_amount','status',
    ];

    protected $casts = [
        'move_in_date'         => 'date',
        'move_out_date'        => 'date',
        'lease_end_date'       => 'date',
        'deposit_amount'       => 'decimal:2',
        'deposit_refund_amount'=> 'decimal:2',
    ];

    public function unit()          { return $this->belongsTo(Unit::class); }
    public function apartment()     { return $this->belongsTo(Apartment::class); }
    public function landlord()      { return $this->belongsTo(User::class, 'landlord_id'); }
    public function payments()      { return $this->hasMany(Payment::class); }
    public function penalties()     { return $this->hasMany(RentPenalty::class); }
    public function serviceCharges(){ return $this->hasMany(ServiceCharge::class); }
    public function inspections()   { return $this->hasMany(Inspection::class); }

    /** Monthly rent from unit type */
    public function getRentAmount(): float
    {
        return (float)optional($this->unit?->unitType)->rent_amount;
    }

    /** Total outstanding for a period */
    public function totalOwed(string $period): float
    {
        $rent    = $this->getRentAmount();
        $penalty = (float)$this->penalties()->where('period_month',$period)->where('is_paid',false)->sum('total_penalty');
        $water   = (float)WaterReading::where('unit_id',$this->unit_id)->where('period_month',$period)->where('is_paid',false)->sum('amount_billed');
        $service = (float)$this->serviceCharges()->where('period_month',$period)->where('is_paid',false)->sum('amount');
        $paid    = (float)$this->payments()->where('period_month',$period)->sum('amount');
        return max(0, $rent + $penalty + $water + $service - $paid);
    }
}
