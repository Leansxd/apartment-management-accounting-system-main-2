<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Şablondan üretilen gider, şablona ve döneme bağlanır; aynı dönem için ikinci gider üretilmez.
     */
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('recurring_expense_id')->nullable()->after('staff_id')->constrained()->nullOnDelete();
            $table->unique(['recurring_expense_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropUnique(['recurring_expense_id', 'period']);
            $table->dropConstrainedForeignId('recurring_expense_id');
        });
    }
};
