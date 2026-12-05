<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\CashTransaction;
use App\Models\Member;
use App\Models\PaymentPromise;
use App\Models\Unit;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Ödeme sözleri: bir dairenin aynı anda tek açık sözü olur. Söz tarihi geçince, söz verildiği andan söz gününün
 * sonuna kadar daireden alınan (iptal edilmemiş) tahsilatlara bakılır: tutar karşılandıysa söz tutuldu, değilse tutulmadı.
 */
class PaymentPromiseService
{
    public function __construct(private FinanceService $finance) {}

    /** @param int $amount kuruş */
    public function create(Unit $unit, int $amount, string $promisedOn, ?string $note = null, ?Member $member = null, ?User $by = null): PaymentPromise
    {
        if ($amount <= 0) {
            throw new FinanceException('Söz verilen tutar 0\'dan büyük olmalıdır.');
        }
        if (CarbonImmutable::parse($promisedOn)->lt(CarbonImmutable::today())) {
            throw new FinanceException('Söz tarihi bugünden önce olamaz.');
        }
        if ($member && $member->unit_id !== $unit->id) {
            throw new FinanceException('Söz veren kişi bu dairenin sakini değil.');
        }
        if ($unit->paymentPromises()->where('status', 'pending')->exists()) {
            throw new FinanceException("{$unit->label()} dairesinin zaten açık bir ödeme sözü var.");
        }

        $promise = $unit->paymentPromises()->create([
            'apartment_id' => $unit->apartment_id, 'member_id' => $member?->id, 'amount' => Money::decimal($amount),
            'promised_on' => $promisedOn, 'note' => $note, 'created_by' => $by?->id,
        ]);
        $this->finance->audit($unit->apartment, $by, 'PAYMENT_PROMISE', 'FINANCE', "promise:{$promise->id}",
            ['unit' => $unit->label(), 'amount' => Money::decimal($amount), 'promised_on' => $promisedOn]);

        return $promise;
    }

    public function cancel(PaymentPromise $promise, ?User $by = null): void
    {
        if (! $promise->isOpen()) {
            throw new FinanceException('Yalnızca bekleyen söz iptal edilebilir.');
        }
        $promise->update(['status' => 'cancelled', 'resolved_at' => now()]);
        $this->finance->audit($promise->apartment, $by, 'CANCEL_PAYMENT_PROMISE', 'FINANCE', "promise:{$promise->id}");
    }

    /**
     * Tarihi geçmiş açık sözleri sonuçlandırır.
     *
     * @return array{kept: int, broken: int}
     */
    public function settle(Apartment $apartment, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $result = ['kept' => 0, 'broken' => 0];
        $due = $apartment->paymentPromises()->with('unit')->where('status', 'pending')->whereDate('promised_on', '<', $today)->get();

        foreach ($due as $promise) {
            $paid = $this->paidSince($promise);
            $kept = $paid >= Money::cents($promise->amount);
            $promise->update(['status' => $kept ? 'kept' : 'broken', 'paid_amount' => Money::decimal($paid), 'resolved_at' => now()]);
            $kept ? $result['kept']++ : $result['broken']++;
        }

        return $result;
    }

    /** Sözün verildiği andan söz gününün sonuna kadar daireden alınan iptal edilmemiş tahsilat (kuruş) */
    public function paidSince(PaymentPromise $promise): int
    {
        return Money::cents((string) CashTransaction::where('unit_id', $promise->unit_id)->where('type', 'income')
            ->whereIn('sub_type', ['collection', 'pos', 'advance'])->whereNull('reversed_at')
            ->whereBetween('created_at', [$promise->created_at, $promise->promised_on->copy()->endOfDay()])
            ->sum('amount'));
    }

    /** Söz tarihi henüz gelmemiş açık sözü olan daire id'leri: bu dairelere hatırlatma gönderilmez. */
    public function unitsWithOpenPromise(Apartment $apartment): array
    {
        return $apartment->paymentPromises()->where('status', 'pending')->whereDate('promised_on', '>=', today())
            ->pluck('unit_id')->all();
    }
}
