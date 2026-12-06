<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Initial order of the existing types; others stay null (shown last).
     */
    private const ORDER = [
        'eat' => 1,
        'play' => 2,
        'wellness' => 3,
    ];

    public function up(): void
    {
        Schema::table('experience_types', function (Blueprint $table) {
            $table->unsignedInteger('order')->nullable()->after('name');
        });

        foreach (self::ORDER as $name => $order) {
            DB::table('experience_types')
                ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                ->update(['order' => $order]);
        }
    }

    public function down(): void
    {
        Schema::table('experience_types', function (Blueprint $table) {
            $table->dropColumn('order');
        });
    }
};
