<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Her ay aynı tutarla gelen fatura şablonu; her dönem için bir bekleyen gider üretir. */
class RecurringExpense extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_active' => 'boolean', 'vat_rate' => 'integer', 'day_of_month' => 'integer'];
    }

    /** KDV dahil tutar (kuruş) */
    public function totalCents(): int
    {
        return (int) round((int) round((float) $this->amount * 100) * (100 + $this->vat_rate) / 100);
    }

    public function apartment(): BelongsTo
    {
        return $this->belongsTo(Apartment::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
