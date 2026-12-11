<?php

use Database\Migrations\Traits\HasCustomMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tags of an Experience Area, from the same master list as the Experience tags.
 */
return new class extends Migration
{
    use HasCustomMigration;

    public function up(): void
    {
        Schema::create('experience_area_tag', function (Blueprint $table) {
            $table->foreignId('experienceAreaId');
            $table->foreignId('tagId');

            $table->unique(['experienceAreaId', 'tagId']);

            $table->foreign('experienceAreaId')
                ->references('id')
                ->on('experience_areas')
                ->cascadeOnDelete();

            $table->foreign('tagId')
                ->references('id')
                ->on('experience_tags')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experience_area_tag');
    }
};
