<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mock_pdf_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('track', 8); // jee | neet
            $table->unsignedTinyInteger('grade');
            $table->string('title', 120);
            $table->json('questions');
            $table->json('report');
            $table->json('source_files'); // private paths + original names, never public URLs
            $table->string('status', 24)->default('preview'); // preview | needs_correction | published
            $table->unsignedBigInteger('mock_id')->nullable(); // jee_mocks.id or neet_mocks.id by track
            $table->timestamps();
            $table->index(['tenant_id', 'track', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mock_pdf_imports');
    }
};
