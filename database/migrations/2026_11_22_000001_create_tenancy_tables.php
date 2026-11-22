<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('tenants',function(Blueprint $t){$t->id();$t->string('name');$t->string('slug')->unique();$t->string('type');$t->string('status')->default('trial');$t->string('timezone')->default('Asia/Kolkata');$t->timestamps();});
        Schema::create('branches',function(Blueprint $t){$t->id();$t->foreignId('tenant_id')->constrained()->cascadeOnDelete();$t->string('code');$t->string('name');$t->boolean('active')->default(true);$t->timestamps();$t->unique(['tenant_id','code']);$t->unique(['tenant_id','id']);});
        Schema::create('tenant_memberships',function(Blueprint $t){$t->id();$t->foreignId('tenant_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('role');$t->boolean('active')->default(true);$t->timestamps();$t->unique(['tenant_id','user_id']);$t->unique(['tenant_id','id']);});
        Schema::create('branch_memberships',function(Blueprint $t){$t->id();$t->foreignId('tenant_id');$t->foreignId('branch_id');$t->foreignId('tenant_membership_id');$t->timestamps();$t->unique(['branch_id','tenant_membership_id']);$t->foreign(['tenant_id','branch_id'])->references(['tenant_id','id'])->on('branches')->cascadeOnDelete();$t->foreign(['tenant_id','tenant_membership_id'])->references(['tenant_id','id'])->on('tenant_memberships')->cascadeOnDelete();});
        Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();$t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();$t->string('action',100);$t->string('entity_type')->nullable();$t->string('entity_id')->nullable();$t->json('metadata')->nullable();$t->ipAddress('ip_address')->nullable();$t->timestamps();$t->index(['tenant_id','created_at']);});
    }
    public function down():void{Schema::dropIfExists('audit_logs');Schema::dropIfExists('branch_memberships');Schema::dropIfExists('tenant_memberships');Schema::dropIfExists('branches');Schema::dropIfExists('tenants');}
};
