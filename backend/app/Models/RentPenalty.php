<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RentPenalty extends Model
{
    protected $fillable = [
        'tenant_id','unit_id','landlord_id','period_month',
        'days_overdue','penalty_per_day','total_penalty','is_paid','calculated_date',
    ];
    protected $casts = ['is_paid'=>'boolean','calculated_date'=>'date','total_penalty'=>'decimal:2'];
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function unit()   { return $this->belongsTo(Unit::class); }
}
