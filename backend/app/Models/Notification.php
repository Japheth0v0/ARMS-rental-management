<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['user_id','title','message','type','notifiable_type','notifiable_id','is_read'];
    protected $casts    = ['is_read'=>'boolean'];
    public function user() { return $this->belongsTo(User::class); }
}
