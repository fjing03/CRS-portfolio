<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Adds one nullable timestamp and one index. Nothing existing changes: every
   current notification reads as not hidden. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable();
            $table->index(['user_id', 'hidden_at']);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'hidden_at']);
            $table->dropColumn('hidden_at');
        });
    }
};
