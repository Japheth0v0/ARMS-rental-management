<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitType extends Model
{
    protected $fillable = ['apartment_id','name','description','rent_amount'];
    protected $casts    = ['rent_amount' => 'decimal:2'];

    public function apartment() { return $this->belongsTo(Apartment::class); }
    public function units()     { return $this->hasMany(Unit::class); }
}
