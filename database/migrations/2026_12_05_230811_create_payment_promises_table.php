<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Borçlu dairenin "şu tarihte şu kadar öderim" sözü. Söz tarihi geçince tahsilata göre tutuldu / tutulmadı olur.
     */
    public function up(): void
    {
        Schema::create('payment_promises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('promised_on');
            $table->string('note', 255)->nullable();
            $table->string('status', 12)->default('pending'); // pending | kept | broken | cancelled
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['apartment_id', 'status', 'promised_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_promises');
    }
};
