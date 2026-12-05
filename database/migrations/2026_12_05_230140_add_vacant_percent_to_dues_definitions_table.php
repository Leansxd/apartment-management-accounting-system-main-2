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
        Schema::table('dues_definitions', function (Blueprint $table) {
            // Boş dairelere yansıtılan oran: 100 tam aidat, 50 yarım, 0 muaf
            $table->unsignedTinyInteger('vacant_percent')->default(100)->after('due_day');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dues_definitions', function (Blueprint $table) {
            $table->dropColumn('vacant_percent');
        });
    }
};
