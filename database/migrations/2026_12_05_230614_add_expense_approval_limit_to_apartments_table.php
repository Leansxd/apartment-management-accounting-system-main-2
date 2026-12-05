<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bu tutar ve üzerindeki gider, ödenmeden önce giren kişiden farklı bir yöneticinin onayını ister (boş = kapalı).
     */
    public function up(): void
    {
        Schema::table('apartments', function (Blueprint $table) {
            $table->decimal('expense_approval_limit', 14, 2)->nullable()->after('allow_negative_cashbox');
        });
    }

    public function down(): void
    {
        Schema::table('apartments', function (Blueprint $table) {
            $table->dropColumn('expense_approval_limit');
        });
    }
};
