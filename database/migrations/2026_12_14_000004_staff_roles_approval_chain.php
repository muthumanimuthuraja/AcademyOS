<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('staff_members', function (Blueprint $table) {
            $table->boolean('is_owner')->default(false);
            $table->boolean('is_administrator')->default(false);
            $table->boolean('is_hod')->default(false);
            $table->string('hod_department', 160)->nullable();
            $table->index(['tenant_id','is_owner']);
            $table->index(['tenant_id','is_administrator']);
            $table->index(['tenant_id','is_hod','hod_department']);
        });
        Schema::table('staff_leave_requests', function (Blueprint $table) {
            $table->foreignId('hod_staff_member_id')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->foreignId('hod_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hod_reviewed_at')->nullable();
            $table->string('hod_review_note', 255)->nullable();
            $table->foreignId('owner_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('owner_reviewed_at')->nullable();
            $table->string('owner_review_note', 255)->nullable();
            $table->string('rejected_stage', 20)->nullable();
        });
        // Existing pending requests had no HOD stage recorded; send them to
        // the Owner stage so nothing is lost. Approved/rejected unchanged.
        DB::table('staff_leave_requests')->where('status','pending')
            ->update(['status' => 'pending_owner', 'updated_at' => now()]);
        Schema::create('staff_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->foreignId('actor_staff_member_id')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->string('type', 40);
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('source_type', 40)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->date('source_date')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['recipient_staff_member_id','type','source_type','source_id'],
                'staff_notifications_unique_source');
            $table->index(['tenant_id','recipient_staff_member_id','read_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('staff_notifications');
        DB::table('staff_leave_requests')->whereIn('status',['pending_hod','pending_owner'])
            ->update(['status' => 'pending', 'updated_at' => now()]);
        Schema::table('staff_leave_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hod_staff_member_id');
            $table->dropConstrainedForeignId('hod_reviewed_by');
            $table->dropConstrainedForeignId('owner_reviewed_by');
            $table->dropColumn(['hod_reviewed_at','hod_review_note',
                'owner_reviewed_at','owner_review_note','rejected_stage']);
        });
        Schema::table('staff_members', function (Blueprint $table) {
            $table->dropColumn(['is_owner','is_administrator','is_hod','hod_department']);
        });
    }
};
