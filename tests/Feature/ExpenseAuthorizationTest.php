<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Cashbox;
use App\Models\Expense;
use App\Models\User;
use App\Services\FinanceException;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Onay sınırını aşan gider: ödenmeden önce giren kişiden farklı bir yöneticinin onayı */
class ExpenseAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private FinanceService $finance;

    private User $owner;

    private User $secondManager;

    private Apartment $site;

    private Cashbox $box;

    protected function setUp(): void
    {
        parent::setUp();
        $this->finance = app(FinanceService::class);
        $this->owner = $this->admin();
        $this->secondManager = $this->admin();
        $this->site = $this->site(1, $this->owner);
        $this->site->managers()->attach($this->secondManager->id, ['role' => 'manager']);
        $this->site->update(['expense_approval_limit' => 5000]);
        $this->box = $this->cashbox($this->site);
        $this->finance->recordOpeningBalance($this->box, 5_000_000);
    }

    private function expense(float $total): Expense
    {
        return $this->site->expenses()->create([
            'description' => 'Çatı tamiri', 'amount' => $total, 'vat_rate' => 0, 'total_amount' => $total, 'created_by' => $this->owner->id,
        ]);
    }

    public function test_sinirin_altindaki_gider_dogrudan_odenir(): void
    {
        $expense = $this->expense(4999.99);

        $this->finance->payExpense($expense, $this->box, null, $this->owner);

        $this->assertSame('approved', $expense->fresh()->status);
    }

    public function test_sinirin_ustundeki_gider_onaysiz_odenemez(): void
    {
        $expense = $this->expense(5000);

        $this->expectException(FinanceException::class);
        $this->finance->payExpense($expense, $this->box, null, $this->owner);
    }

    public function test_giren_kisi_kendi_giderini_onaylayamaz(): void
    {
        $expense = $this->expense(8000);

        $this->expectException(FinanceException::class);
        $this->finance->authorizeExpense($expense, $this->owner);
    }

    public function test_ikinci_yonetici_onaylayinca_gider_odenir_ve_denetime_yazilir(): void
    {
        $expense = $this->expense(8000);

        $this->actingAs($this->secondManager)->post(route('site.expenses.authorize', [$this->site, $expense]))
            ->assertSessionHas('status');
        $this->finance->payExpense($expense->fresh(), $this->box, null, $this->owner);

        $this->assertSame($this->secondManager->id, $expense->fresh()->authorized_by);
        $this->assertSame('approved', $expense->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'AUTHORIZE_EXPENSE', 'user_id' => $this->secondManager->id]);
    }

    public function test_muhasebeci_onay_veremez(): void
    {
        $accountant = $this->admin();
        $this->site->managers()->attach($accountant->id, ['role' => 'accountant']);
        $expense = $this->expense(8000);

        $this->actingAs($accountant)->post(route('site.expenses.authorize', [$this->site, $expense]))
            ->assertSessionHas('error');

        $this->assertNull($expense->fresh()->authorized_at);
    }

    public function test_onaylanan_giderin_tutari_degisince_yeniden_onay_ister(): void
    {
        $expense = $this->expense(8000);
        $this->finance->authorizeExpense($expense, $this->secondManager);

        $this->actingAs($this->owner)->put(route('site.expenses.update', [$this->site, $expense]), [
            'amount' => 900000, 'vat_rate' => 0, 'description' => 'Çatı tamiri',
        ])->assertSessionHas('status');

        $this->assertNull($expense->fresh()->authorized_at);
        $this->expectException(FinanceException::class);
        $this->finance->payExpense($expense->fresh(), $this->box, null, $this->owner);
    }

    public function test_onaylanan_giderin_yalnizca_aciklamasi_degisince_onay_korunur(): void
    {
        $expense = $this->expense(8000);
        $this->finance->authorizeExpense($expense, $this->secondManager);

        $this->actingAs($this->owner)->put(route('site.expenses.update', [$this->site, $expense]), [
            'amount' => 8000, 'vat_rate' => 0, 'description' => 'Çatı tamiri (kuzey)',
        ])->assertSessionHas('status');

        $this->assertNotNull($expense->fresh()->authorized_at);
    }

    public function test_sinir_ayarlardan_kaydedilir_ve_sifir_kapatir(): void
    {
        $this->actingAs($this->owner)->put(route('site.settings.update', $this->site), [
            'name' => $this->site->name, 'code' => $this->site->code, 'expense_approval_limit' => 0,
        ])->assertSessionHas('status');

        $this->assertNull($this->site->fresh()->expense_approval_limit);
    }
}
