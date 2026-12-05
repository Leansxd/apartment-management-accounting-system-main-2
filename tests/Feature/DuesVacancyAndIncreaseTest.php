<?php

namespace Tests\Feature;

use App\Http\Controllers\DuesController;
use App\Models\Apartment;
use App\Models\Debt;
use App\Models\DuesDefinition;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Boş daire aidat oranı ve toplu aidat artışı */
class DuesVacancyAndIncreaseTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Apartment $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->admin();
        $this->site = $this->site(2, $this->manager);
    }

    private function definition(int $vacantPercent, float $amount = 1000): DuesDefinition
    {
        return $this->site->duesDefinitions()->create(['name' => 'Aidat', 'amount' => $amount, 'calculation' => 'fixed',
            'target_type' => 'all', 'due_day' => 31, 'is_active' => true, 'vacant_percent' => $vacantPercent]);
    }

    public function test_bos_daireye_tanimdaki_oran_uygulanir(): void
    {
        $this->unit($this->site, 1)->update(['status' => 'Boş']);
        $this->definition(50);

        app(FinanceService::class)->generateDues($this->site, '2026-01');

        $this->assertEquals(1000.00, (float) Debt::where('unit_id', $this->unit($this->site, 0)->id)->value('amount'));
        $this->assertEquals(500.00, (float) Debt::where('unit_id', $this->unit($this->site, 1)->id)->value('amount'));
    }

    public function test_orani_sifir_olan_bos_daire_muaf_tutulur_ve_raporlanir(): void
    {
        $this->unit($this->site, 1)->update(['status' => 'Boş']);
        $this->definition(0);

        $report = app(FinanceService::class)->generateDues($this->site, '2026-01');

        $this->assertSame(1, $report['created']);
        $this->assertSame(1, $report['vacant_exempt']);
        $this->assertSame(0, Debt::where('unit_id', $this->unit($this->site, 1)->id)->count());
    }

    public function test_toplu_artis_tutarlari_gunceller_yazilmis_borclara_dokunmaz(): void
    {
        $definition = $this->definition(100, 1000);
        app(FinanceService::class)->generateDues($this->site, '2026-01');

        $this->actingAs($this->manager)->post(route('site.dues.increase', $this->site), [
            'definition_ids' => [$definition->id], 'mode' => 'percent', 'value' => 25, 'round_to' => 10,
        ])->assertSessionHas('status');

        $this->assertEquals(1250.00, (float) $definition->fresh()->amount);
        $this->assertEquals(1000.00, (float) Debt::first()->amount);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DUES_INCREASE', 'apartment_id' => $this->site->id]);
    }

    public function test_baska_sitenin_tanimi_artirilamaz(): void
    {
        $other = $this->site(1, $this->manager)->duesDefinitions()->create(['name' => 'X', 'amount' => 100, 'target_type' => 'all', 'due_day' => 31]);

        $this->actingAs($this->manager)->post(route('site.dues.increase', $this->site), [
            'definition_ids' => [$other->id], 'mode' => 'fixed', 'value' => 50,
        ])->assertSessionHasErrors('definition_ids.0');

        $this->assertEquals(100.00, (float) $other->fresh()->amount);
    }

    public function test_artis_hesabi_yuzde_sabit_ve_yuvarlama(): void
    {
        $this->assertSame(112_350, DuesController::increasedAmount(100_000, 'percent', 12.35));
        $this->assertSame(115_000, DuesController::increasedAmount(100_000, 'percent', 12.35, 50));
        $this->assertSame(107_550, DuesController::increasedAmount(100_000, 'fixed', 75.5));
    }
}
