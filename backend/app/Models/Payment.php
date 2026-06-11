<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'tenant_id','unit_id','apartment_id','landlord_id','recorded_by',
        'receipt_number','amount','payment_type','payment_mode',
        'reference_number','payment_date','period_month','notes',
    ];
    protected $casts = ['payment_date'=>'date','amount'=>'decimal:2'];

    public function tenant()     { return $this->belongsTo(Tenant::class); }
    public function unit()       { return $this->belongsTo(Unit::class); }
    public function apartment()  { return $this->belongsTo(Apartment::class); }
    public function landlord()   { return $this->belongsTo(User::class,'landlord_id'); }
    public function recordedBy() { return $this->belongsTo(User::class,'recorded_by'); }

    protected static function booted(): void
    {
        static::creating(function (Payment $p) {
            $year  = now()->year;
            $count = static::whereYear('created_at',$year)->count() + 1;
            $p->receipt_number = sprintf('RCPT-%s-%05d', $year, $count);
        });
    }
}
