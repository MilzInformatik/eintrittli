<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('form_fields', function (Blueprint $table) {
            $table->boolean('keep_on_anonymization')->default(false)->after('must_be_true');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->unsignedSmallInteger('anonymization_period')->default(30)->after('registration_closes_at');
            $table->timestamp('anonymize_at')->nullable()->after('anonymization_period');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->timestamp('anonymized_at')->nullable()->after('notes');
        });

        DB::table('events')
            ->whereNotNull('registration_closes_at')
            ->get(['id', 'registration_closes_at'])
            ->each(fn (object $event) => DB::table('events')->where('id', $event->id)->update([
                'anonymize_at' => Carbon::parse($event->registration_closes_at)->addDays(30),
            ]));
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
            $table->dropColumn(['anonymization_period', 'anonymize_at']);
        });

        Schema::table('form_fields', function (Blueprint $table) {
            $table->dropColumn('keep_on_anonymization');
        });
    }
};
