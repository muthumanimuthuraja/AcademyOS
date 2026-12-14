<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (Schema::hasTable('emergency_audit_logs')) return;
  Schema::create('emergency_audit_logs', function (Blueprint $t) {
   $t->id(); $t->unsignedBigInteger('tenant_id'); $t->unsignedBigInteger('user_id')->nullable();
   $t->string('action',64); $t->text('details')->nullable(); $t->unsignedBigInteger('created_at_ts');
   $t->index(['tenant_id','created_at_ts']);
  });
 }
 public function down(): void { Schema::dropIfExists('emergency_audit_logs'); }
};
