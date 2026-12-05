<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\Block;
use App\Models\Debt;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Services\AuditTrail;
use App\Services\ModuleStatsService;
use App\Services\ReportService;
use App\Services\UnitImportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Bloklar, daireler (üniteler) ve daire grupları */
class StructureController extends Controller
{
    /** Daire detayı: sakinler, bakiye, borçlar ve ödemeler */
    public function showUnit(Apartment $apartment, Unit $unit, ReportService $reports, ModuleStatsService $stats)
    {
        $unit->load('block', 'members');

        return view('site.unit', [
            'apartment' => $apartment,
            'unit' => $unit,
            'statement' => $reports->statement($unit),
            'moduleSummary' => $stats->unit($unit),
            'debts' => $unit->debts()->latest('due_date')->get(),
            'payments' => $unit->cashTransactions()->effective()->where('type', 'income')->with('payer')->latest('id')->limit(30)->get(),
        ]);
    }

    public function index(Request $request, Apartment $apartment)
    {
        return view('site.units', [
            'apartment' => $apartment,
            'blocks' => $apartment->blocks()->withCount('units')->orderBy('name')->get(),
            'debtByUnit' => $apartment->debts()->where('status', Debt::PENDING)->groupBy('unit_id')->selectRaw('unit_id, SUM(remaining_amount) total')->pluck('total', 'unit_id'),
            'units' => $apartment->units()->with(['block', 'members'])
                ->when($request->integer('block_id'), fn ($q, $block) => $q->where('block_id', $block))
                ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
                ->when($request->query('usage_type'), fn ($q, $usage) => $q->where('usage_type', $usage))
                ->when($request->boolean('debtors'), fn ($q) => $q->whereHas('debts', fn ($d) => $d->where('status', Debt::PENDING)))
                ->get()
                ->sortBy(fn (Unit $u) => [$u->block?->name, (int) $u->unit_no, $u->unit_no]),
            'groups' => $apartment->unitGroups()->with('units:id')->withCount('units')->get(),
            'allUnits' => $apartment->units()->with('block')->get()->sortBy(fn (Unit $u) => [$u->block?->name, (int) $u->unit_no, $u->unit_no]),
        ]);
    }

    public function storeBlock(Request $request, Apartment $apartment)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:30',
            Rule::unique('blocks')->where('apartment_id', $apartment->id)->whereNull('deleted_at')]]);
        $apartment->blocks()->create(['name' => mb_strtoupper($data['name'])]);

        return back()->with('status', 'Blok eklendi.');
    }

    public function updateBlock(Request $request, Apartment $apartment, Block $block)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:30',
            Rule::unique('blocks')->where('apartment_id', $apartment->id)->whereNull('deleted_at')->ignore($block->id)]]);
        $block->update(['name' => mb_strtoupper($data['name'])]);

        return back()->with('status', 'Blok güncellendi.');
    }

    public function destroyBlock(Apartment $apartment, Block $block)
    {
        if ($block->units()->exists()) {
            return back()->with('error', 'İçinde daire bulunan blok silinemez. Önce daireleri silin.');
        }
        $block->delete();

        return back()->with('status', 'Blok silindi.');
    }

    public function storeUnit(Request $request, Apartment $apartment)
    {
        $data = $this->validateUnit($request, $apartment);
        $apartment->units()->create($data);

        return back()->with('status', 'Daire eklendi.');
    }

    /** Daire ve sakin listesini CSV'den içe aktarır; hatalı satır varsa hiçbir şey yazılmaz. */
    public function importUnits(Request $request, Apartment $apartment, UnitImportService $importer)
    {
        $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:csv,txt']]);

        return $this->attempt(function () use ($request, $apartment, $importer) {
            $r = $importer->import($apartment, $importer->parse((string) file_get_contents($request->file('file')->getRealPath())), $request->user());

            return "İçe aktarıldı: {$r['units_created']} yeni daire, {$r['units_updated']} daire güncellendi, {$r['blocks']} yeni blok, "
                ."{$r['members']} sakin eklendi".($r['members_skipped'] ? " ({$r['members_skipped']} sakin dairede aynı türde kayıt olduğu için atlandı)" : '').'.';
        }, '');
    }

    /** İçe aktarma için örnek CSV (Excel'de açılır) */
    public function importTemplate(Apartment $apartment)
    {
        $rows = [
            ['Blok', 'Daire No', 'Kat', 'Brüt m2', 'Arsa Payı', 'Kullanım', 'Durum', 'Ad Soyad', 'Tür', 'Telefon', 'E-posta'],
            ['A', '1', '1', '120', '0,025', 'Konut', 'Dolu', 'Ayşe Yılmaz', 'Mülk Sahibi', '0532 000 00 00', 'ayse@ornek.com'],
            ['A', '2', '1', '95', '0,020', 'Konut', 'Boş', '', '', '', ''],
        ];
        $csv = "\xEF\xBB\xBF".implode("\r\n", array_map(fn ($row) => implode(';', $row), $rows))."\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="daire-sakin-sablonu.csv"',
        ]);
    }

    /** Bir bloğa 1..N arası daireleri tek seferde ekler (var olan numaralar atlanır) */
    public function bulkUnits(Request $request, Apartment $apartment)
    {
        $data = $request->validate([
            'block_id' => ['required', Rule::exists('blocks', 'id')->where('apartment_id', $apartment->id)->whereNull('deleted_at')],
            'from' => ['required', 'integer', 'min:1', 'max:5000'],
            'to' => ['required', 'integer', 'gte:from', 'max:5000'],
            'gross_area' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);
        if ($data['to'] - $data['from'] > 500) {
            return back()->with('error', 'Tek seferde en fazla 500 daire eklenebilir.');
        }
        $existing = $apartment->units()->where('block_id', $data['block_id'])->pluck('unit_no')->all();
        $created = 0;
        for ($no = $data['from']; $no <= $data['to']; $no++) {
            if (in_array((string) $no, $existing, true)) {
                continue;
            }
            $apartment->units()->create(['block_id' => $data['block_id'], 'unit_no' => (string) $no,
                'gross_area' => $data['gross_area'] ?? null]);
            $created++;
        }

        return back()->with('status', "{$created} daire eklendi.");
    }

    public function updateUnit(Request $request, Apartment $apartment, Unit $unit)
    {
        $unit->update($this->validateUnit($request, $apartment, $unit));

        return back()->with('status', 'Daire güncellendi.');
    }

    public function destroyUnit(Apartment $apartment, Unit $unit)
    {
        if ($unit->debts()->where('status', Debt::PENDING)->exists()) {
            return back()->with('error', 'Açık borcu olan daire silinemez.');
        }
        if ((float) $unit->credit_balance > 0) {
            return back()->with('error', 'Avans bakiyesi bulunan daire silinemez. Önce avansı iade edin veya mahsup edin.');
        }
        if ($unit->members()->exists()) {
            return back()->with('error', 'Dairede kayıtlı üye var. Önce üyeyi silin.');
        }
        $unit->delete();

        return back()->with('status', 'Daire silindi.');
    }

    public function storeGroup(Request $request, Apartment $apartment)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'details' => ['nullable', 'string', 'max:255'],
            'unit_ids' => ['array'],
            'unit_ids.*' => [Rule::exists('units', 'id')->where('apartment_id', $apartment->id)],
        ]);
        $group = $apartment->unitGroups()->create(['name' => $data['name'], 'details' => $data['details'] ?? null]);
        $group->units()->sync($data['unit_ids'] ?? []);

        return back()->with('status', 'Grup oluşturuldu.');
    }

    public function updateGroup(Request $request, Apartment $apartment, UnitGroup $unitGroup, AuditTrail $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'details' => ['nullable', 'string', 'max:255'],
            'unit_ids' => ['array'],
            'unit_ids.*' => [Rule::exists('units', 'id')->where('apartment_id', $apartment->id)],
        ]);
        $unitGroup->update(['name' => $data['name'], 'details' => $data['details'] ?? null]);
        $changes = $unitGroup->units()->sync($data['unit_ids'] ?? []);
        if ($changes['attached'] || $changes['detached']) {
            $audit->log($apartment->id, 'UPDATE_UNIT_GROUP_MEMBERS', 'STRUCTURE', "unit_group:{$unitGroup->id}", [
                'attached' => $changes['attached'], 'detached' => $changes['detached'],
            ]);
        }

        return back()->with('status', 'Grup güncellendi.');
    }

    public function destroyGroup(Apartment $apartment, UnitGroup $unitGroup)
    {
        $unitGroup->delete();

        return back()->with('status', 'Grup silindi.');
    }

    private function validateUnit(Request $request, Apartment $apartment, ?Unit $unit = null): array
    {
        $data = $request->validate([
            'block_id' => ['required', Rule::exists('blocks', 'id')->where('apartment_id', $apartment->id)->whereNull('deleted_at')],
            'unit_no' => ['required', 'string', 'max:20'],
            'floor' => ['nullable', 'string', 'max:10'],
            'usage_type' => ['required', Rule::in(['Konut', 'İşyeri', 'Depo', 'Otopark'])],
            'status' => ['required', Rule::in(['Dolu', 'Boş'])],
            'gross_area' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'land_share' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);

        $duplicate = $apartment->units()->where('block_id', $data['block_id'])->where('unit_no', $data['unit_no'])
            ->when($unit, fn ($q) => $q->whereKeyNot($unit->id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['unit_no' => 'Bu blokta aynı numaralı daire zaten var.']);
        }

        return $data;
    }
}
