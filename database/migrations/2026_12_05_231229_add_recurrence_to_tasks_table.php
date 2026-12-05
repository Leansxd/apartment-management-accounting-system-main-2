<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Periyodik bakım (asansör etiketi, yangın tüpü, jeneratör): görev tamamlanınca bir sonraki görev açılır.
     * document_id: süresi dolan belgeden (poliçe, sözleşme) açılan yenileme görevi.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedTinyInteger('repeat_months')->nullable()->after('due_date');
            $table->foreignId('previous_task_id')->nullable()->after('repeat_months')->constrained('tasks')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->after('previous_task_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_id');
            $table->dropConstrainedForeignId('previous_task_id');
            $table->dropColumn('repeat_months');
        });
    }
};
