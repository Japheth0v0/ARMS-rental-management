<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Inspection extends Model
{
    protected $fillable = [
        'unit_id','tenant_id','apartment_id','landlord_id','conducted_by',
        'type','inspection_date','walls','windows','doors','floor','sink',
        'toilet','electrical','water_system','damage_notes','repair_cost','photos','is_complete',
    ];
    protected $casts = ['inspection_date'=>'date','is_complete'=>'boolean','photos'=>'array','repair_cost'=>'decimal:2'];
    public function unit()        { return $this->belongsTo(Unit::class); }
    public function tenant()      { return $this->belongsTo(Tenant::class); }
    public function conductedBy() { return $this->belongsTo(User::class,'conducted_by'); }
}
