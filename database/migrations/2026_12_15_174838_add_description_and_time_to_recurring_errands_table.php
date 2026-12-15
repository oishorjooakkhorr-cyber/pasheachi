<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F7: what the runner should do and at what time of day. Every errand the
 * rule creates copies these two values.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('recurring_errands', function (Blueprint $table) {
            $table->text('description')->nullable()->after('errand_category_id');
            $table->time('scheduled_time')->default('10:00:00')->after('day_of_month');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recurring_errands', function (Blueprint $table) {
            $table->dropColumn(['description', 'scheduled_time']);
        });
    }
};
