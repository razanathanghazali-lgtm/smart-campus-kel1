<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_category_id')->constrained('facility_categories')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('location', 160)->nullable();
            $table->unsignedInteger('capacity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('facility_category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
