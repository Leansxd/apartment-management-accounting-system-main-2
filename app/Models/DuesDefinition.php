<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aidat / periyodik borç tanımı: seçilen dönem için hedef dairelere borç üretir. */
class DuesDefinition extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_active' => 'boolean', 'last_run_at' => 'datetime', 'waived_unit_periods' => 'array', 'vacant_percent' => 'integer'];
    }

    /** Boş daireye yazılacak tutar: tanım tutarının vacant_percent yüzdesi (kuruş). */
    public function vacantAmount(int $cents): int
    {
        return (int) round($cents * $this->vacant_percent / 100);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class);
    }

    public function apartment(): BelongsTo
    {
        return $this->belongsTo(Apartment::class);
    }
}
