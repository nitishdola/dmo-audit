<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1. audit_drafts           — "Save as draft" for Medical, Home Visit, Live and Infrastructure forms (answers only, no files)
 * 2. submit_* GPS columns   — device location captured when the DMO submits (Medical, Home Visit, Live, Infrastructure)
 * 3. authority_* columns    — hospital authority name, designation and photo with them (Live, Infrastructure)
 *
 * All new audit columns are nullable so existing audits stay valid; the forms make them required for new audits.
 */
return new class extends Migration
{
    private array $gpsTables = ['medical_audits', 'beneficiary_audits', 'live_audits', 'infrastructure_audits'];
    private array $authorityTables = ['live_audits', 'infrastructure_audits'];

    public function up(): void
    {
        Schema::create('audit_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('form', 20);          // medical | home | live | infra
            $table->string('draft_key', 64);     // PMJAY case id, or "new" for Live / Infrastructure
            $table->json('data');
            $table->timestamps();
            $table->unique(['user_id', 'form', 'draft_key']);
        });

        foreach ($this->gpsTables as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->decimal('submit_latitude', 10, 7)->nullable();
                $table->decimal('submit_longitude', 10, 7)->nullable();
                $table->decimal('submit_accuracy', 8, 2)->nullable();   // metres
                $table->timestamp('submit_gps_at')->nullable();
            });
        }

        foreach ($this->authorityTables as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('authority_name', 150)->nullable();
                $table->string('authority_designation', 150)->nullable();
                $table->string('authority_photo_path')->nullable();
                $table->decimal('authority_photo_latitude', 10, 7)->nullable();
                $table->decimal('authority_photo_longitude', 10, 7)->nullable();
                $table->timestamp('authority_photo_taken_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->authorityTables as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn([
                'authority_name', 'authority_designation', 'authority_photo_path',
                'authority_photo_latitude', 'authority_photo_longitude', 'authority_photo_taken_at',
            ]));
        }
        foreach ($this->gpsTables as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn([
                'submit_latitude', 'submit_longitude', 'submit_accuracy', 'submit_gps_at',
            ]));
        }
        Schema::dropIfExists('audit_drafts');
    }
};
