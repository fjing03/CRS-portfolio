<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the stored block width so a request remembers how long it was after its
 * slot links are released.
 *
 * A replacement slot is a half-hour cell, so a one-hour class books two and a
 * two-hour class four. The width lived only in the link rows, which the release
 * actions delete, leaving the anchor as the only evidence and every request
 * reading as half an hour. A null width keeps the single-cell behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('replacement_requests', function (Blueprint $table) {
            // the number of 30-minute cells the proposal covers (the full block width)
            $table->smallInteger('replacement_span')->nullable()->after('replacement_time_slot_id');
        });
    }

    public function down(): void
    {
        Schema::table('replacement_requests', function (Blueprint $table) {
            $table->dropColumn('replacement_span');
        });
    }
};
