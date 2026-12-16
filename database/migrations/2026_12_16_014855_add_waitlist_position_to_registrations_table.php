<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->unsignedBigInteger('waitlist_position')
                ->nullable()
                ->after('status');

            $table->unique(['event_id', 'waitlist_position']);
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'waitlist_position']);
            $table->dropColumn('waitlist_position');
        });
    }
};
