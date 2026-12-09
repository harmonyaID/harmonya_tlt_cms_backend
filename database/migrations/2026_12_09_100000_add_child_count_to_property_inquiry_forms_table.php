<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Number of children as entered on the website. Before this, the count was
     * only derived from childrenAges (one entry per child).
     */
    public function up(): void
    {
        Schema::table('property_inquiry_forms', function (Blueprint $table) {
            $table->unsignedInteger('childCount')->nullable()->after('adultCount');
        });
    }

    public function down(): void
    {
        Schema::table('property_inquiry_forms', function (Blueprint $table) {
            $table->dropColumn('childCount');
        });
    }
};
