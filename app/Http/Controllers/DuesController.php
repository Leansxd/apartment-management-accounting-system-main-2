<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\Debt;
use App\Models\DuesDefinition;
use App\Services\FinanceService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Aidat ve borçlandırma motoru: tanımlar + dönem çalıştırma */
class DuesController extends Controller
{
    public function index(Apartment $apartment)
    {
        return view('site.finance.dues', [
            'apartment' => $apartment,
            'definitions' => $apartment->duesDefinitions()->with('category')->latest()->get(),
            'blocks' => $apartment->blocks()->orderBy('name')->get(),
            'units' => $apartment->units()->with('block')->get()->sortBy(fn ($u) => [$u->block?->name, (int) $u->unit_no]),
            'categories' => $apartment->categories()->where('type', 'income')->orderBy('name')->get(),
            'unitCount' => $apartment->units()->count(),
        ]);
    }

    public function store(Request $request, Apartment $apartment)
    {
        $apartment->duesDefinitions()->create($this->validatedDefinition($request, $apartment));

        return back()->with('status', 'Tanım eklendi.');
    }

    /** Yeni tutar sonraki dönemlerde geçerlidir; üretilmiş borçlar değişmez. */
    public function update(Request $request, Apartment $apartment, DuesDefinition $duesDefinition)
    {
        $duesDefinition->update($this->validatedDefinition($request, $apartment));

        return back()->with('status', 'Tanım güncellendi. Daha önce üretilmiş borçlar değişmedi.');
    }

    /** @return array<string, mixed> */
    private function validatedDefinition(Request $request, Apartment $apartment): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'calculation' => ['required', Rule::in(['fixed', 'sqm', 'land_share'])],
            'responsible' => ['nullable', Rule::in(array_keys(Debt::RESPONSIBLES))],
            'target_type' => ['required', Rule::in(['all', 'block', 'unit'])],
            'block_id' => ['required_if:target_type,block', 'nullable', Rule::exists('blocks', 'id')->where('apartment_id', $apartment->id)],
            'unit_id' => ['required_if:target_type,unit', 'nullable', Rule::exists('units', 'id')->where('apartment_id', $apartment->id)],
            'category_id' => ['nullable', Rule::exists('transaction_categories', 'id')->where('apartment_id', $apartment->id)],
            'due_day' => ['required', 'integer', 'between:1,31'],
            'vacant_percent' => ['nullable', 'integer', 'between:0,100'],
        ]);

        return [
            'name' => $data['name'],
            'amount' => $data['amount'],
            'calculation' => $data['calculation'],
            'responsible' => $data['responsible'] ?? null,
            'target_type' => $data['target_type'],
            'target_id' => match ($data['target_type']) {
                'block' => $data['block_id'],
                'unit' => $data['unit_id'],
                default => null,
            },
            'category_id' => $data['category_id'] ?? null,
            'due_day' => $data['due_day'],
            'vacant_percent' => $data['vacant_percent'] ?? 100,
        ];
    }

    /**
     * Seçilen tanımların tutarını yüzde veya sabit tutar kadar artırır, istenirse yukarı yuvarlar.
     * Yalnızca sonraki dönemleri etkiler; değişim denetim kaydına yazılır.
     */
    public function increase(Request $request, Apartment $apartment, FinanceService $finance)
    {
        $data = $request->validate([
            'definition_ids' => ['required', 'array', 'min:1'],
            'definition_ids.*' => [Rule::exists('dues_definitions', 'id')->where('apartment_id', $apartment->id)],
            'mode' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'round_to' => ['nullable', Rule::in([0, 1, 5, 10, 50])],
        ]);

        $changes = DB::transaction(function () use ($apartment, $data) {
            $changes = [];
            foreach ($apartment->duesDefinitions()->whereIn('id', $data['definition_ids'])->lockForUpdate()->get() as $definition) {
                $old = Money::cents($definition->amount);
                $new = self::increasedAmount($old, $data['mode'], (float) $data['value'], (int) ($data['round_to'] ?? 0));
                $definition->update(['amount' => Money::decimal($new)]);
                $changes[] = ['name' => $definition->name, 'old' => Money::decimal($old), 'new' => Money::decimal($new)];
            }

            return $changes;
        });
        $finance->audit($apartment, $request->user(), 'DUES_INCREASE', 'DEBT', null, [
            'mode' => $data['mode'], 'value' => $data['value'], 'changes' => $changes,
        ]);

        return back()->with('status', count($changes).' tanımın tutarı güncellendi. Yazılmış borçlar değişmedi.');
    }

    /** Kuruş cinsinden yeni tutar; $roundTo TL katına yukarı yuvarlar (0 = yuvarlama yok). */
    public static function increasedAmount(int $cents, string $mode, float $value, int $roundTo = 0): int
    {
        $new = $mode === 'percent'
            ? (int) round($cents * (100 + $value) / 100)
            : $cents + (int) round($value * 100);
        if ($roundTo > 0) {
            $step = $roundTo * 100;
            $new = (int) (ceil($new / $step) * $step);
        }

        return $new;
    }

    public function toggle(Apartment $apartment, DuesDefinition $duesDefinition)
    {
        $duesDefinition->update(['is_active' => ! $duesDefinition->is_active]);

        return back()->with('status', $duesDefinition->is_active ? 'Tanım aktifleştirildi.' : 'Tanım durduruldu.');
    }

    public function destroy(Apartment $apartment, DuesDefinition $duesDefinition)
    {
        $duesDefinition->delete();

        return back()->with('status', 'Tanım silindi (üretilmiş borçlar korunur).');
    }

    /** Aktif tanımların her gece içinde bulunulan dönem için çalıştırılmasını açar / kapatır. */
    public function settings(Request $request, Apartment $apartment)
    {
        $apartment->update(['dues_auto_run' => $request->boolean('dues_auto_run')]);

        return back()->with('status', 'Otomatik aidat ayarı kaydedildi.');
    }

    /** Seçilen dönem için borç üretir. Aynı dönem tekrar çalıştırılırsa mükerrer borç yazılmaz. */
    public function run(Request $request, Apartment $apartment, FinanceService $finance)
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);

        return $this->attempt(function () use ($apartment, $data, $finance, $request) {
            $r = $finance->generateDues($apartment, $data['period'], $request->user(), $request->boolean('restore_waived'));
            $msg = "{$data['period']}: {$r['created']} borç oluşturuldu, {$r['skipped']} zaten vardı.";
            if ($r['vacant_exempt']) {
                $msg .= " {$r['vacant_exempt']} boş daire muaf tutuldu.";
            }
            if ($r['waived']) {
                $msg .= " {$r['waived']} borç daha önce silindiği için atlandı.";
            }
            if ($r['skipped_no_area']) {
                $msg .= ' m² veya arsa payı bilgisi olmadığı için atlanan: '.implode(', ', array_unique($r['skipped_no_area'])).'.';
            }
            if ($r['failed']) {
                $msg .= ' Hatalı: '.collect($r['failed'])->map(fn ($f) => "{$f['unit']} ({$f['message']})")->implode(', ');
            }

            return $msg;
        }, '');
    }
}
