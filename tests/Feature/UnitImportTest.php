<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Member;
use App\Models\Unit;
use App\Models\User;
use App\Services\FinanceException;
use App\Services\UnitImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Daire ve sakin listesini CSV'den içe aktarma */
class UnitImportTest extends TestCase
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

    private function csv(string ...$lines): string
    {
        return implode("\n", ['Blok;Daire No;Kat;Brüt m²;Arsa Payı;Kullanım;Durum;Ad Soyad;Tür;Telefon;E-posta', ...$lines]);
    }

    public function test_yeni_blok_daire_ve_sakin_acilir(): void
    {
        $importer = app(UnitImportService::class);

        $report = $importer->import($this->site, $importer->parse($this->csv(
            'Z;7;2;110,5;0,02;İşyeri;Boş;Ali Veli;Kiracı;0555;ali@ornek.com',
            'Z;8;2;;;;;;;;',
        )));

        $this->assertSame(['blocks' => 1, 'units_created' => 2, 'units_updated' => 0, 'members' => 1, 'members_skipped' => 0], $report);
        $unit = Unit::where('unit_no', '7')->firstOrFail();
        $this->assertEquals(110.5, (float) $unit->gross_area);
        $this->assertSame('İşyeri', $unit->usage_type);
        $this->assertSame('Boş', $unit->status);
        $member = Member::where('full_name', 'Ali Veli')->firstOrFail();
        $this->assertSame('tenant', $member->type);
        $this->assertNotEmpty($member->invite_code);
    }

    public function test_var_olan_daire_guncellenir_ayni_turde_sakin_atlanir(): void
    {
        $unit = $this->unit($this->site);
        $unit->load('block');
        $this->site->members()->create(['unit_id' => $unit->id, 'type' => 'owner', 'full_name' => 'Eski Sahip', 'invite_code' => 'X1']);
        $importer = app(UnitImportService::class);

        $report = $importer->import($this->site, $importer->parse($this->csv(
            "{$unit->block->name};{$unit->unit_no};;150;;;;Yeni Sahip;Mülk Sahibi;;",
        )));

        $this->assertSame(1, $report['units_updated']);
        $this->assertSame(1, $report['members_skipped']);
        $this->assertEquals(150.0, (float) $unit->fresh()->gross_area);
        $this->assertSame(0, Member::where('full_name', 'Yeni Sahip')->count());
    }

    public function test_hatali_satir_varsa_hicbir_sey_yazilmaz(): void
    {
        $before = Unit::count();

        try {
            app(UnitImportService::class)->parse($this->csv('Z;7;;abc;;;;;;;', 'Z;8;;;;;;X;;;bozuk-eposta'));
            $this->fail('Hatalı dosya reddedilmeliydi.');
        } catch (FinanceException $e) {
            $this->assertStringContainsString('Satır 2', $e->getMessage());
            $this->assertStringContainsString('Satır 3', $e->getMessage());
        }

        $this->assertSame($before, Unit::count());
    }

    public function test_blok_veya_daire_sutunu_yoksa_reddedilir(): void
    {
        $this->expectException(FinanceException::class);
        app(UnitImportService::class)->parse("Ad Soyad;Telefon\nAli;0555");
    }

    public function test_ekrandan_yuklenir_ve_sablon_indirilir(): void
    {
        $file = UploadedFile::fake()->createWithContent('liste.csv', $this->csv('Y;1;;;;;;Ayşe;;;'));

        $this->actingAs($this->manager)->post(route('site.units.import', $this->site), ['file' => $file])
            ->assertSessionHas('status');
        $this->actingAs($this->manager)->get(route('site.units.import-template', $this->site))
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertSame(1, Member::where('full_name', 'Ayşe')->count());
    }
}
