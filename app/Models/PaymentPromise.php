<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Borçlu dairenin belirli bir tarihte belirli tutarı ödeme sözü */
class PaymentPromise extends Model
{
    public const STATUSES = ['pending' => 'Bekliyor', 'kept' => 'Tutuldu', 'broken' => 'Tutulmadı', 'cancelled' => 'İptal'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'promised_on' => 'date', 'resolved_at' => 'datetime'];
    }

    public function isOpen(): bool
    {
        return $this->status === 'pending';
    }

    public function apartment(): BelongsTo
    {
        return $this->belongsTo(Apartment::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
