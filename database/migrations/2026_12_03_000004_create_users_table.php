<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('faculty_id')->nullable()->constrained('faculties')->restrictOnDelete();
            $table->foreignId('study_program_id')->nullable()->constrained('study_programs')->restrictOnDelete();

            $table->string('name', 120);
            $table->string('email', 150)->unique();
            $table->string('password');
            // Normalized identifier (BR-09). Nullable for non-academic staff; unique when present.
            $table->string('nim_nip', 30)->nullable()->unique();
            $table->string('nim_legacy', 40)->nullable();
            $table->enum('academic_status', ['active', 'leave', 'graduated'])->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('role_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
