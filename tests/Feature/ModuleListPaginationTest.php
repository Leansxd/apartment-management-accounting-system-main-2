<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Modül listeleri 10'arlı sayfalanır; özet ve uyarılar yine tüm kayıtlardan hesaplanır */
class ModuleListPaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Apartment $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->admin();
        $this->site = $this->site(1, $this->manager);
        $this->actingAs($this->manager);
    }

    public function test_stok_listesi_sayfalanir_ama_kritik_stok_uyarisi_tum_kalemleri_kapsar(): void
    {
        foreach (range(1, 11) as $n) {
            $this->site->inventoryItems()->create(['name' => sprintf('Kalem %02d', $n), 'category' => 'Ofis', 'quantity' => $n === 11 ? 0 : 5,
                'unit' => 'adet', 'min_stock' => 1, 'location' => 'Depo']);
        }

        $this->get(route('site.inventory.index', $this->site))->assertOk()
            ->assertSee('Kalem 10')->assertDontSee('Kalem 11</', false)
            ->assertSee('Kritik stok seviyesinde: Kalem 11');
    }

    public function test_demirbas_listesi_sayfalanir_ama_toplam_maliyet_tum_demirbaslardan_hesaplanir(): void
    {
        foreach (range(1, 11) as $n) {
            $this->site->assets()->create(['name' => sprintf('Demirbaş %02d', $n), 'purchase_date' => today(), 'cost' => 1000, 'useful_life_years' => 5, 'salvage_value' => 0]);
        }

        $this->get(route('site.assets.index', $this->site))->assertOk()
            ->assertSee('Demirbaş 10')->assertDontSee('Demirbaş 11')
            ->assertSee('11.000,00');
    }

    public function test_karar_defteri_yazdirmasi_tum_kararlari_basar(): void
    {
        foreach (range(1, 11) as $n) {
            $this->site->decisions()->create(['decision_no' => sprintf('2026/%03d', $n), 'subject' => sprintf('Karar konusu %02d', $n), 'content' => 'Oybirliğiyle kabul edildi.',
                'decided_on' => today()->subDays($n)->toDateString()]);
        }

        $this->get(route('site.decisions.index', $this->site))->assertOk()->assertDontSee('Karar konusu 11');
        $this->get(route('site.decisions.index', [$this->site, 'print' => 1]))->assertOk()
            ->assertSee('Karar konusu 01')->assertSee('Karar konusu 11')->assertSee('window.print()', false);
    }
}
