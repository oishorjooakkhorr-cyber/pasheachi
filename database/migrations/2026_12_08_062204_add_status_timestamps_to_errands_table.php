<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F5: when each step of the errand was reached, so the client's tracking
 * page can show a time under every step.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('errands', function (Blueprint $table) {
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('on_the_way_at')->nullable();
            $table->timestamp('in_progress_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('errands', function (Blueprint $table) {
            $table->dropColumn(['accepted_at', 'on_the_way_at', 'in_progress_at']);
        });
    }
};
