<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WaterReading extends Model
{
    protected $fillable = [
        'unit_id','apartment_id','landlord_id','recorded_by',
        'previous_reading','current_reading','units_used',
        'rate_per_unit','amount_billed','period_month','reading_date','is_paid',
    ];
    protected $casts = ['reading_date'=>'date','is_paid'=>'boolean','amount_billed'=>'decimal:2'];

    public function unit()     { return $this->belongsTo(Unit::class); }
    public function apartment(){ return $this->belongsTo(Apartment::class); }
    public function recorder() { return $this->belongsTo(User::class,'recorded_by'); }
}
