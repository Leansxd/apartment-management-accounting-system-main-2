<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\User;
use App\Models\Vendor;
use App\Services\FinanceService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tedarikçi cari ekstresi: fatura, ödeme ve ödeme iptaliyle yürüyen bakiye */
class VendorStatementTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Apartment $site;

    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->admin();
        $this->site = $this->site(1, $this->manager);
        $this->vendor = $this->site->vendors()->create(['name' => 'Uludağ Asansör']);
    }

    public function test_fatura_odeme_ve_iptal_bakiyeye_dogru_yansir(): void
    {
        $finance = app(FinanceService::class);
        $box = $this->cashbox($this->site);
        $finance->recordOpeningBalance($box, 1_000_000);
        $expense = $this->site->expenses()->create(['vendor_id' => $this->vendor->id, 'description' => 'Bakım', 'amount' => 1000,
            'vat_rate' => 20, 'total_amount' => 1200, 'invoice_date' => today()->subDay()]);
        $finance->payExpense($expense, $box, 50_000);
        $second = $finance->payExpense($expense, $box, 70_000);
        $finance->reverse($second, 'Yanlış tutar');

        $statement = app(ReportService::class)->vendorStatement($this->vendor);

        $this->assertSame(['Fatura', 'Ödeme', 'Ödeme', 'Ödeme iptali'], $statement['rows']->pluck('type')->all());
        $this->assertEquals(1200.00, $statement['invoiced']);
        $this->assertEquals(500.00, $statement['paid']);
        $this->assertEquals(700.00, $statement['balance']);
        $this->assertEquals(700.00, $statement['rows']->last()['balance']);
    }

    public function test_ekstre_ekrani_acilir_ve_baska_sitenin_firmasi_acilmaz(): void
    {
        $other = $this->site(1, $this->manager)->vendors()->create(['name' => 'Diğer Firma']);

        $this->actingAs($this->manager)->get(route('site.vendors.show', [$this->site, $this->vendor]))
            ->assertOk()->assertSee('Uludağ Asansör');
        $this->actingAs($this->manager)->get(route('site.vendors.show', [$this->site, $other]))->assertNotFound();
    }
}
