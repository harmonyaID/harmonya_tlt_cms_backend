<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_visitors', function (Blueprint $table) {
            $table->string('ipAddress', 100)->change();
            $table->string('countryCode', 10)->nullable()->after('userAgent');
            $table->string('country', 100)->nullable()->after('countryCode');
            $table->index('country');
        });
    }

    public function down(): void
    {
        Schema::table('content_visitors', function (Blueprint $table) {
            $table->dropIndex(['country']);
            $table->dropColumn(['countryCode', 'country']);
            $table->string('ipAddress', 45)->change();
        });
    }
};
