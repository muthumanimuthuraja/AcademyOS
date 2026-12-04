<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('written_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('filename', 160);
            $table->string('checksum', 64);
            $table->unsignedInteger('bytes');
            $table->longText('encrypted_pdf');
            $table->timestamp('created_at');
            $table->unique(['exam_run_id', 'kind', 'checksum']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('written_evidence');
    }
};
