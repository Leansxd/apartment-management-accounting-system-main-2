<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\PaymentPromise;
use App\Services\PaymentPromiseService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Borçlu daireden ödeme sözü alma ve iptal */
class PaymentPromiseController extends Controller
{
    public function store(Request $request, Apartment $apartment, PaymentPromiseService $promises)
    {
        $data = $request->validate([
            'unit_id' => ['required', Rule::exists('units', 'id')->where('apartment_id', $apartment->id)->whereNull('deleted_at')],
            'member_id' => ['nullable', Rule::exists('members', 'id')->where('apartment_id', $apartment->id)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'promised_on' => ['required', 'date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $unit = $apartment->units()->with('block')->findOrFail($data['unit_id']);
        $member = isset($data['member_id']) ? $apartment->members()->find($data['member_id']) : null;

        return $this->attempt(fn () => $promises->create($unit, $this->cents($data['amount']), $data['promised_on'],
            $data['note'] ?? null, $member, $request->user()), 'Ödeme sözü kaydedildi; söz tarihine kadar otomatik hatırlatma gönderilmez.');
    }

    public function cancel(Request $request, Apartment $apartment, PaymentPromise $paymentPromise, PaymentPromiseService $promises)
    {
        return $this->attempt(fn () => $promises->cancel($paymentPromise, $request->user()), 'Ödeme sözü iptal edildi.');
    }
}
