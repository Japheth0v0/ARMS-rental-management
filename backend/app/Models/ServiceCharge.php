<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ServiceCharge extends Model
{
    protected $fillable = ['tenant_id','unit_id','apartment_id','landlord_id','amount','period_month','is_paid'];
    protected $casts    = ['is_paid'=>'boolean','amount'=>'decimal:2'];
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function unit()   { return $this->belongsTo(Unit::class); }
}
