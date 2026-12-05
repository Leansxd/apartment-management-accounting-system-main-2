<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Tekrarlayan gider şablonlarından dönem giderlerini üretir. Üretilen gider onay bekler; ödeme her zamanki
 * gibi gider ekranından yapılır. Şablon + dönem tekildir: aynı dönemi tekrar çalıştırmak mükerrer gider yazmaz.
 */
class RecurringExpenseService
{
    public function __construct(private FinanceService $finance) {}

    /** @return array{created: int, skipped: int} */
    public function generate(Apartment $apartment, string $period, ?User $by = null): array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new FinanceException('Dönem YYYY-AA biçiminde olmalıdır.');
        }
        $this->finance->assertPeriodOpen($apartment, CarbonImmutable::parse("{$period}-01")->endOfMonth());
        $result = ['created' => 0, 'skipped' => 0];

        foreach ($apartment->recurringExpenses()->where('is_active', true)->get() as $template) {
            $this->generateOne($apartment, $template, $period, $by) ? $result['created']++ : $result['skipped']++;
        }
        if ($by || $result['created']) {
            $this->finance->audit($apartment, $by, 'RECURRING_EXPENSES', 'EXPENSE', $period, $result);
        }

        return $result;
    }

    private function generateOne(Apartment $apartment, RecurringExpense $template, string $period, ?User $by): bool
    {
        if ($template->expenses()->where('period', $period)->exists()) {
            return false;
        }

        try {
            DB::transaction(function () use ($apartment, $template, $period, $by) {
                $apartment->expenses()->create([
                    'recurring_expense_id' => $template->id, 'period' => $period,
                    'vendor_id' => $template->vendor_id, 'category_id' => $template->category_id,
                    'description' => mb_substr("{$template->description} ({$period})", 0, 200),
                    'amount' => $template->amount, 'vat_rate' => $template->vat_rate,
                    'total_amount' => Money::decimal($template->totalCents()),
                    'invoice_date' => FinanceService::dueDateForPeriod($period, $template->day_of_month),
                    'created_by' => $by?->id,
                ]);
                $template->update(['last_generated_period' => max($period, (string) $template->last_generated_period)]);
            });
        } catch (UniqueConstraintViolationException) {
            return false; // eşzamanlı çalışan diğer işlem bu dönemi zaten yazdı
        }

        return true;
    }
}
