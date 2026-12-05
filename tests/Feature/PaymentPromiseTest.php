<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\PaymentPromise;
use App\Models\Unit;
use App\Models\User;
use App\Services\FinanceException;
use App\Services\FinanceService;
use App\Services\PaymentPromiseService;
use App\Services\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ödeme sözü: kayıt, tek açık söz kuralı, vadede sonuçlanma ve hatırlatmadan muafiyet */
class PaymentPromiseTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Apartment $site;

    private Unit $flat;

    private PaymentPromiseService $promises;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 10:00');
        $this->manager = $this->admin();
        $this->site = $this->site(2, $this->manager);
        $this->flat = $this->unit($this->site);
        $this->promises = app(PaymentPromiseService::class);
        app(FinanceService::class)->accrue($this->flat, ['description' => 'Aidat', 'amount' => 100_000, 'due_date' => '2026-02-28']);
    }

    public function test_daireye_tek_acik_soz_verilebilir(): void
    {
        $this->promises->create($this->flat, 100_000, '2026-03-15');

        $this->expectException(FinanceException::class);
        $this->promises->create($this->flat, 50_000, '2026-03-20');
    }

    public function test_gecmis_tarihe_soz_alinamaz(): void
    {
        $this->expectException(FinanceException::class);
        $this->promises->create($this->flat, 100_000, '2026-03-09');
    }

    public function test_soz_tarihine_kadar_odenirse_tutuldu_olur(): void
    {
        $promise = $this->promises->create($this->flat, 100_000, '2026-03-15');
        $this->travelTo('2026-03-14 12:00');
        app(FinanceService::class)->collect($this->flat, $this->cashbox($this->site), 100_000);

        $result = $this->promises->settle($this->site, CarbonImmutable::parse('2026-03-16'));

        $this->assertSame(['kept' => 1, 'broken' => 0], $result);
        $this->assertSame('kept', $promise->fresh()->status);
        $this->assertEquals(1000.00, (float) $promise->fresh()->paid_amount);
    }

    public function test_eksik_odenirse_veya_iptal_edilen_tahsilatta_tutulmadi_olur(): void
    {
        $promise = $this->promises->create($this->flat, 100_000, '2026-03-15');
        $finance = app(FinanceService::class);
        $tx = $finance->collect($this->flat, $this->cashbox($this->site), 100_000);
        $finance->reverse($tx, 'Karşılıksız');
        $finance->collect($this->flat, $this->cashbox($this->site), 40_000);

        $this->promises->settle($this->site, CarbonImmutable::parse('2026-03-16'));

        $this->assertSame('broken', $promise->fresh()->status);
        $this->assertEquals(400.00, (float) $promise->fresh()->paid_amount);
    }

    public function test_tarihi_gelmemis_soz_sonuclanmaz(): void
    {
        $promise = $this->promises->create($this->flat, 100_000, '2026-03-15');

        $this->promises->settle($this->site, CarbonImmutable::parse('2026-03-15'));

        $this->assertSame('pending', $promise->fresh()->status);
    }

    public function test_acik_sozu_olan_daireye_otomatik_hatirlatma_gitmez(): void
    {
        $other = $this->unit($this->site, 1);
        app(FinanceService::class)->accrue($other, ['description' => 'Aidat', 'amount' => 50_000, 'due_date' => '2026-02-28']);
        $this->site->update(['reminder_auto_run' => true, 'reminder_interval_days' => 7]);
        $this->promises->create($this->flat, 100_000, '2026-03-15');

        $sent = app(ReminderService::class)->runScheduled($this->site->fresh());

        $this->assertSame(1, $sent);
    }

    public function test_ekrandan_soz_alinir_ve_iptal_edilir(): void
    {
        $this->actingAs($this->manager)->post(route('site.collections.promises.store', $this->site), [
            'unit_id' => $this->flat->id, 'amount' => 1000, 'promised_on' => '2026-03-20', 'note' => 'Telefonla',
        ])->assertSessionHas('status');
        $promise = PaymentPromise::firstOrFail();

        $this->actingAs($this->manager)->get(route('site.reminders.index', $this->site))->assertOk()->assertSee('Telefonla');
        $this->actingAs($this->manager)->patch(route('site.collections.promises.cancel', [$this->site, $promise]))->assertSessionHas('status');

        $this->assertSame('cancelled', $promise->fresh()->status);
    }
}
