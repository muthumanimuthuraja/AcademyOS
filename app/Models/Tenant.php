<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Tenant extends Model {
    protected $fillable=['name','slug','type','status','timezone'];
    public function getRouteKeyName():string{return 'slug';}
    public function branches(){return $this->hasMany(Branch::class);}
    public function memberships(){return $this->hasMany(TenantMembership::class);}
}
