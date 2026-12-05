<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Services\FinanceException;
use App\Services\RecurringExpenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tekrarlayan gider şablonları: dönem başına bir bekleyen gider */
class RecurringExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Apartment $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->admin();
        $this->site = $this->site(1, $this->manager);
    }

    private function template(array $overrides = []): RecurringExpense
    {
        return $this->site->recurringExpenses()->create($overrides + [
            'description' => 'Asansör bakımı', 'amount' => 1000, 'vat_rate' => 20, 'day_of_month' => 31, 'is_active' => true,
        ]);
    }

    public function test_donem_icin_kdv_dahil_bekleyen_gider_yazar_ve_tekrar_calisinca_mukerrer_yazmaz(): void
    {
        $template = $this->template();
        $service = app(RecurringExpenseService::class);

        $first = $service->generate($this->site, '2026-02');
        $second = $service->generate($this->site, '2026-02');

        $this->assertSame(['created' => 1, 'skipped' => 0], $first);
        $this->assertSame(['created' => 0, 'skipped' => 1], $second);
        $expense = Expense::firstOrFail();
        $this->assertSame('pending', $expense->status);
        $this->assertEquals(1200.00, (float) $expense->total_amount);
        $this->assertSame('2026-02-28', $expense->invoice_date->toDateString());
        $this->assertSame('2026-02', $template->fresh()->last_generated_period);
    }

    public function test_durdurulan_sablon_gider_yazmaz(): void
    {
        $this->template(['is_active' => false]);

        app(RecurringExpenseService::class)->generate($this->site, '2026-02');

        $this->assertSame(0, Expense::count());
    }

    public function test_kapali_doneme_gider_yazilmaz(): void
    {
        $this->template();
        $this->site->update(['closed_until' => '2026-02-28']);

        $this->expectException(FinanceException::class);
        app(RecurringExpenseService::class)->generate($this->site, '2026-02');
    }

    public function test_gece_isi_bu_ayin_giderini_yazar(): void
    {
        $this->template();

        $this->artisan('app:run-billing')->assertExitCode(0);

        $this->assertSame(now()->format('Y-m'), Expense::value('period'));
    }

    public function test_ekrandan_sablon_eklenir_ve_donem_calistirilir(): void
    {
        $this->actingAs($this->manager)->post(route('site.expenses.recurring.store', $this->site), [
            'description' => 'İnternet', 'amount' => 500, 'vat_rate' => 20, 'day_of_month' => 5,
        ])->assertSessionHas('status');

        $this->actingAs($this->manager)->post(route('site.expenses.recurring.run', $this->site), ['period' => '2026-03'])
            ->assertSessionHas('status', '2026-03: 1 gider yazıldı, 0 zaten vardı.');

        $this->actingAs($this->manager)->get(route('site.expenses.index', $this->site))->assertOk()->assertSee('İnternet');
    }

    public function test_baska_sitenin_sablonu_degistirilemez(): void
    {
        $other = $this->site(1, $this->manager)->recurringExpenses()->create([
            'description' => 'X', 'amount' => 10, 'vat_rate' => 0, 'day_of_month' => 1,
        ]);

        $this->actingAs($this->manager)->delete(route('site.expenses.recurring.destroy', [$this->site, $other]))->assertNotFound();
    }
}
