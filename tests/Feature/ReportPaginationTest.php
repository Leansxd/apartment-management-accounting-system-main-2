<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapor ekranı sayfa sayfa gösterilir; yazdırma ve Excel tüm kayıtları verir */
class ReportPaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Apartment $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->admin();
        $this->site = $this->site(12, $this->manager);
        foreach ($this->site->units()->orderBy('id')->get() as $i => $unit) {
            $this->site->members()->create(['unit_id' => $unit->id, 'full_name' => sprintf('Sakin %02d', $i + 1)]);
        }
    }

    public function test_ekranda_ilk_on_kayit_ve_sayfalama_gorunur(): void
    {
        $this->actingAs($this->manager)->get(route('site.reports.show', [$this->site, 'members']))
            ->assertOk()->assertSee('Sakin 01')->assertSee('Sakin 10')->assertDontSee('Sakin 11')->assertSee('12 kayıt');

        $this->get(route('site.reports.show', [$this->site, 'members', 'page' => 2]))
            ->assertOk()->assertSee('Sakin 12')->assertDontSee('Sakin 01');
    }

    public function test_yazdirma_tum_kayitlari_icerir(): void
    {
        $this->actingAs($this->manager)->get(route('site.reports.show', [$this->site, 'members', 'print' => 1]))
            ->assertOk()->assertSee('Sakin 01')->assertSee('Sakin 12')->assertSee('window.print()', false);
    }

    public function test_excel_tum_kayitlari_icerir(): void
    {
        $xml = $this->spreadsheetXml($this->actingAs($this->manager)->get(route('site.reports.show', [$this->site, 'members', 'format' => 'xlsx', 'page' => 2])));

        $this->assertStringContainsString('Sakin 01', $xml);
        $this->assertStringContainsString('Sakin 12', $xml);
    }
}
