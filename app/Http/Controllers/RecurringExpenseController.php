<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\RecurringExpense;
use App\Services\RecurringExpenseService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Tekrarlayan gider şablonları: ekle, düzenle, durdur, sil ve seçilen dönem için üret. */
class RecurringExpenseController extends Controller
{
    public function store(Request $request, Apartment $apartment)
    {
        $apartment->recurringExpenses()->create($this->validated($request, $apartment) + ['created_by' => $request->user()->id]);

        return back()->with('status', 'Tekrarlayan gider eklendi. Her ay onay bekleyen gider olarak yazılır.');
    }

    public function update(Request $request, Apartment $apartment, RecurringExpense $recurringExpense)
    {
        $recurringExpense->update($this->validated($request, $apartment));

        return back()->with('status', 'Tekrarlayan gider güncellendi. Daha önce yazılmış giderler değişmedi.');
    }

    public function toggle(Apartment $apartment, RecurringExpense $recurringExpense)
    {
        $recurringExpense->update(['is_active' => ! $recurringExpense->is_active]);

        return back()->with('status', $recurringExpense->is_active ? 'Şablon aktifleştirildi.' : 'Şablon durduruldu.');
    }

    public function destroy(Apartment $apartment, RecurringExpense $recurringExpense)
    {
        $recurringExpense->delete();

        return back()->with('status', 'Şablon silindi (yazılmış giderler korunur).');
    }

    public function run(Request $request, Apartment $apartment, RecurringExpenseService $recurring)
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);

        return $this->attempt(function () use ($recurring, $apartment, $data, $request) {
            $r = $recurring->generate($apartment, $data['period'], $request->user());

            return "{$data['period']}: {$r['created']} gider yazıldı, {$r['skipped']} zaten vardı.";
        }, '');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Apartment $apartment): array
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:150'],
            'vendor_id' => ['nullable', Rule::exists('vendors', 'id')->where('apartment_id', $apartment->id)],
            'category_id' => ['nullable', Rule::exists('transaction_categories', 'id')->where('apartment_id', $apartment->id)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'vat_rate' => ['required', Rule::in([0, 1, 10, 20])],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
        ]);
        $data['amount'] = Money::decimal((int) round((float) $data['amount'] * 100));

        return $data;
    }
}
