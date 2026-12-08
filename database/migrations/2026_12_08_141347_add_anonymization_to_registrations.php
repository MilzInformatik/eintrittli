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
        Schema::table('form_fields', function (Blueprint $table) {
            $table->boolean('is_personal_data')->default(false)->after('must_be_true');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->timestamp('anonymize_at')->nullable()->after('registration_closes_at');
            $table->boolean('anonymize_notes')->default(false)->after('anonymize_at');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->timestamp('anonymized_at')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('anonymized_at');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['anonymize_at', 'anonymize_notes']);
        });

        Schema::table('form_fields', function (Blueprint $table) {
            $table->dropColumn('is_personal_data');
        });
    }
};
