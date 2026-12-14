<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Support\AuditLabels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** İşlem kayıtları ekranı kodları değil Türkçe karşılıklarını gösterir */
class AuditLabelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_kayit_islemleri_tur_ve_fiil_ile_okunur(): void
    {
        $this->assertSame('Tahsilat alındı', AuditLabels::action('COLLECTION'));
        $this->assertSame('Daire güncellendi', AuditLabels::action('UPDATE_UNIT'));
        $this->assertSame('Kategori eklendi', AuditLabels::action('CREATE_TRANSACTION_CATEGORY'));
        $this->assertSame('Borç #12', AuditLabels::reference('debt:12'));
        $this->assertSame('Bilinmeyen islem', AuditLabels::action('BILINMEYEN_ISLEM'));
        $this->assertSame(['COLLECTION'], AuditLabels::actionsMatching('tahsilat'));
    }

    public function test_islem_kayitlari_sayfasi_turkce_gosterir_ve_turkce_aranir(): void
    {
        $manager = $this->admin();
        $site = $this->site(1, $manager);
        AuditLog::create(['apartment_id' => $site->id, 'user_id' => $manager->id, 'action' => 'COLLECTION', 'module' => 'FINANCE',
            'reference' => 'cash_tx:7', 'data' => ['changes' => ['paid_amount' => ['old' => '0', 'new' => '100']]]]);

        $this->actingAs($manager)->get(route('site.audit', [$site, 'q' => 'tahsilat']))->assertOk()
            ->assertSee('Tahsilat alındı')->assertSee('Finans')->assertSee('Kasa hareketi #7')->assertSee('Ödenen:')
            ->assertDontSee('>COLLECTION<', false)->assertDontSee('paid_amount:');
    }
}
