<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guesty's own internal name of the listing (e.g. "Gecko - Bungalow (1)").
 * "nickname" keeps the guest-facing Guesty title; this column is read only:
 * it is filled by the Guesty import / sync and never pushed back to Guesty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_variants', function (Blueprint $table) {
            $table->string('guestyNickname')->nullable()->after('nickname');
        });
    }

    public function down(): void
    {
        Schema::table('property_variants', function (Blueprint $table) {
            $table->dropColumn('guestyNickname');
        });
    }
};
