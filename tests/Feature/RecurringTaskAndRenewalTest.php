<?php

namespace Tests\Feature;

use App\Models\Apartment;
use App\Models\Task;
use App\Models\User;
use App\Services\DocumentRenewalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tekrarlayan bakım görevleri ve süresi dolacak belgeler için yenileme görevi */
class RecurringTaskAndRenewalTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Apartment $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 09:00');
        $this->manager = $this->admin();
        $this->site = $this->site(1, $this->manager);
    }

    private function document(string $expiresOn): void
    {
        $this->site->documents()->create([
            'title' => 'DASK poliçesi', 'category' => 'Sigorta', 'expires_on' => $expiresOn,
            'file_path' => 'documents/x.pdf', 'original_name' => 'x.pdf', 'mime' => 'application/pdf', 'size' => 10,
        ]);
    }

    public function test_tekrarlayan_gorev_tamamlaninca_sonraki_donem_acilir_ve_bir_kez_acilir(): void
    {
        $this->actingAs($this->manager)->post(route('site.tasks.store', $this->site), [
            'title' => 'Yangın tüpü kontrolü', 'priority' => 'medium', 'category' => 'maintenance',
            'due_date' => '2026-01-31', 'repeat_months' => 3,
        ]);
        $task = Task::firstOrFail();

        $this->actingAs($this->manager)->patch(route('site.tasks.update', [$this->site, $task]), ['status' => 'completed'])
            ->assertSessionHas('status', 'Görev güncellendi. Bir sonraki görev 30.04.2026 için açıldı.');
        $this->actingAs($this->manager)->patch(route('site.tasks.update', [$this->site, $task]), ['status' => 'completed']);

        $this->assertSame(2, Task::count());
        $next = Task::where('previous_task_id', $task->id)->firstOrFail();
        $this->assertSame('pending', $next->status);
        $this->assertSame(3, $next->repeat_months);
    }

    public function test_tek_seferlik_gorev_tamamlaninca_yeni_gorev_acilmaz(): void
    {
        $task = $this->site->tasks()->create(['title' => 'Kapı tamiri', 'due_date' => '2026-03-01']);

        $task->update(['status' => 'completed']);

        $this->assertNull($task->scheduleNext());
    }

    public function test_bitisine_30_gun_kalan_belgeye_tek_yenileme_gorevi_acilir(): void
    {
        $this->document('2026-04-05');
        $this->document('2026-06-01');
        $renewals = app(DocumentRenewalService::class);

        $this->assertSame(1, $renewals->createRenewalTasks($this->site));
        $this->assertSame(0, $renewals->createRenewalTasks($this->site));

        $task = Task::firstOrFail();
        $this->assertSame('Belge yenile: DASK poliçesi', $task->title);
        $this->assertSame('2026-04-05', $task->due_date->toDateString());
    }

    public function test_tamamlanan_yenileme_gorevi_ayni_bitis_icin_tekrar_acilmaz(): void
    {
        $this->document('2026-04-05');
        $renewals = app(DocumentRenewalService::class);
        $renewals->createRenewalTasks($this->site);
        Task::firstOrFail()->update(['status' => 'completed']);

        $this->assertSame(0, $renewals->createRenewalTasks($this->site));
    }

    public function test_gece_isi_yenileme_gorevini_acar(): void
    {
        $this->document('2026-03-20');

        $this->artisan('app:run-billing')->assertExitCode(0);

        $this->assertSame(1, Task::whereNotNull('document_id')->count());
    }
}
