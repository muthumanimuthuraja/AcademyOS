<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Branch extends Model {
    protected $fillable=['tenant_id','code','name','active'];
    protected function casts():array{return ['active'=>'boolean'];}
    public function tenant(){return $this->belongsTo(Tenant::class);}
}
