<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TenantMembership extends Model {
    protected $fillable=['tenant_id','user_id','role','active'];
    protected function casts():array{return ['active'=>'boolean'];}
    public function tenant(){return $this->belongsTo(Tenant::class);}
    public function user(){return $this->belongsTo(User::class);}
    public function branches(){return $this->belongsToMany(Branch::class,'branch_memberships','tenant_membership_id','branch_id')->withPivot('tenant_id');}
    public function canAccessBranch(Branch $branch):bool {
        if ($branch->tenant_id !== $this->tenant_id || !$this->active || !$branch->active) return false;
        if (in_array($this->role,['owner','org_admin'],true)) return true;
        return $this->branches()->where('branches.id',$branch->id)->where('branches.tenant_id',$this->tenant_id)->exists();
    }
}
