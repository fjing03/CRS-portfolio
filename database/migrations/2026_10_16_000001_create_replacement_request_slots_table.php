<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * One row per reserved slot, linking a request to its live reservation. The
     * rows are deleted on release, so the unique index keeps its meaning: a slot
     * belongs to at most one request at a time. The anchor column on the request
     * stays, for identity and older rows.
     */
    public function up(): void
    {
        Schema::create('replacement_request_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('replacement_request_id')->constrained('replacement_requests')->cascadeOnDelete();
            $table->foreignId('time_slot_id')->constrained('time_slots')->cascadeOnDelete();
            $table->unique('time_slot_id');
            $table->timestamps();

            $table->index('replacement_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_request_slots');
    }
};
