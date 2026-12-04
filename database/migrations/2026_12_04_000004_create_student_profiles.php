<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('preferred_name', 100)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('photo_mime', 30)->nullable();
            $table->mediumText('photo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
