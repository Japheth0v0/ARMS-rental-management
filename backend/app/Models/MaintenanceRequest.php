<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceRequest extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'unit_id','apartment_id','landlord_id','reported_by','assigned_to',
        'title','description','priority','status','repair_cost','resolved_date','resolution_notes',
    ];
    protected $casts = ['resolved_date'=>'date','repair_cost'=>'decimal:2'];
    public function unit()       { return $this->belongsTo(Unit::class); }
    public function apartment()  { return $this->belongsTo(Apartment::class); }
    public function reportedBy() { return $this->belongsTo(User::class,'reported_by'); }
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
}
