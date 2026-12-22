<?php

use App\Services\Constant\Global\MailStatus;
use Database\Migrations\Traits\HasCustomMigration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use HasCustomMigration;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('property_management_forms', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('statusId')->default(MailStatus::MAIL_STATUS_PENDING_ID);

            $table->string('name');
            $table->string('phoneNumber');
            $table->string('email');
            $table->string('propertyName');
            $table->foreignId('propertyTypeId')->nullable();
            $table->string('propertyType')->nullable();
            $table->string('numberOfRooms');
            $table->string('propertyLocation');
            $table->string('serviceOfInterest');
            $table->text('description')->nullable();
            $table->boolean('isRead')->default(false);

            $this->getDefaultTimestamps($table);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_management_forms');
    }
};
