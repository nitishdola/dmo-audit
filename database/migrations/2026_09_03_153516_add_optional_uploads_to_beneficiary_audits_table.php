<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('beneficiary_audits', function (Blueprint $table) {
            // Optional GPS-tagged photo taken during the home visit
            $table->string('gps_photo_path')->nullable()->after('photo_match');
            $table->decimal('gps_photo_latitude', 10, 7)->nullable()->after('gps_photo_path');
            $table->decimal('gps_photo_longitude', 10, 7)->nullable()->after('gps_photo_latitude');

            // Optional scan/photo of the audit format signed by the beneficiary
            $table->string('signed_audit_form_path')->nullable()->after('gps_photo_longitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('beneficiary_audits', function (Blueprint $table) {
            $table->dropColumn([
                'gps_photo_path',
                'gps_photo_latitude',
                'gps_photo_longitude',
                'signed_audit_form_path',
            ]);
        });
    }
};
