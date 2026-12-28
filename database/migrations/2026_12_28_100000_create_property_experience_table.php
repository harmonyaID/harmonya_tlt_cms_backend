<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_experience', function (Blueprint $table) {
            $table->id();
            $table->foreignId('propertyId')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('experienceId')->constrained('experiences')->cascadeOnDelete();
            $table->integer('order')->default(0);

            $table->unique(['propertyId', 'experienceId']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_experience');
    }
};
