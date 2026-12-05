<?php

namespace Tests\Feature;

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
}
