<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\Block;
use App\Models\Member;
use App\Models\Unit;
use App\Models\User;
use App\Support\CsvReader;
use Illuminate\Support\Facades\DB;

/**
 * Daire ve sakin listesini CSV'den içe aktarır. Önce bütün satırlar doğrulanır; tek hata varsa hiçbir şey
 * yazılmaz. Olmayan blok ve daireler açılır, var olan dairenin dolu girilen alanları güncellenir; sakin adı
 * girilmişse ve dairede aynı türde sakin yoksa sakin eklenir ve davet kodu üretilir.
 */
class UnitImportService
{
    public const MAX_ROWS = 2000;

    private const USAGES = ['konut' => 'Konut', 'isyeri' => 'İşyeri', 'depo' => 'Depo', 'otopark' => 'Otopark'];

    public function __construct(private FinanceService $finance) {}

    /**
     * @return list<array{row: int, block: string, unit_no: string, floor: ?string, gross_area: ?float, land_share: ?float,
     *     usage_type: ?string, status: ?string, member: ?array{full_name: string, type: string, phone: ?string, email: ?string}}>
     */
    public function parse(string $content): array
    {
        $csv = CsvReader::read($content);
        $header = $csv['header'];
        $col = fn (array $names, array $except = []) => CsvReader::column($header, $names, $except);
        $block = $col(['blok', 'block']);
        $unitNo = $col(['daire', 'no', 'kapi'], [$block]);
        if ($block === false || $unitNo === false) {
            throw new FinanceException('Başlıkta en az "Blok" ve "Daire No" sütunları bulunmalıdır.');
        }
        if ($csv['rows'] === []) {
            throw new FinanceException('Dosyada içe aktarılacak satır yok.');
        }
        if (count($csv['rows']) > self::MAX_ROWS) {
            throw new FinanceException('Tek seferde en fazla '.self::MAX_ROWS.' satır içe aktarılabilir.');
        }
        $used = [$block, $unitNo];
        $columns = [
            'floor' => $col(['kat'], $used), 'area' => $col(['m2', 'm²', 'alan', 'brut'], $used), 'share' => $col(['arsa'], $used),
            'usage' => $col(['kullanim'], $used), 'status' => $col(['durum'], $used), 'name' => $col(['ad soyad', 'sakin', 'isim', 'ad'], $used),
            'type' => $col(['tur', 'tip'], $used), 'phone' => $col(['telefon', 'tel', 'gsm'], $used), 'email' => $col(['posta', 'mail'], $used),
        ];
        $cell = fn (array $cells, int|false $index) => $index === false ? '' : trim((string) ($cells[$index] ?? ''));

        $rows = [];
        $errors = [];
        foreach ($csv['rows'] as $n => $cells) {
            $line = $n + 2;
            $blockName = $cell($cells, $block);
            $no = $cell($cells, $unitNo);
            if ($blockName === '' && $no === '') {
                continue;
            }
            if ($blockName === '' || $no === '' || mb_strlen($blockName) > 30 || mb_strlen($no) > 20) {
                $errors[] = "Satır {$line}: blok ve daire no zorunludur (en çok 30 / 20 karakter).";

                continue;
            }
            $area = $this->number($cell($cells, $columns['area']));
            $share = $this->number($cell($cells, $columns['share']));
            if ($area === false || $share === false) {
                $errors[] = "Satır {$line}: m² veya arsa payı sayı değil.";

                continue;
            }
            $email = $cell($cells, $columns['email']) ?: null;
            if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Satır {$line}: e-posta geçersiz ({$email}).";

                continue;
            }
            $name = $cell($cells, $columns['name']);
            $usage = CsvReader::normalize($cell($cells, $columns['usage']));
            $status = CsvReader::normalize($cell($cells, $columns['status']));

            $rows[] = [
                'row' => $line, 'block' => $blockName, 'unit_no' => $no,
                'floor' => $cell($cells, $columns['floor']) ?: null, 'gross_area' => $area, 'land_share' => $share,
                'usage_type' => self::USAGES[$usage] ?? null,
                'status' => $status === '' ? null : (str_starts_with($status, 'bos') ? 'Boş' : 'Dolu'),
                'member' => $name === '' ? null : [
                    'full_name' => mb_substr($name, 0, 120),
                    'type' => str_starts_with(CsvReader::normalize($cell($cells, $columns['type'])), 'kira') ? 'tenant' : 'owner',
                    'phone' => mb_substr($cell($cells, $columns['phone']), 0, 30) ?: null,
                    'email' => $email,
                ],
            ];
        }
        if ($errors) {
            throw new FinanceException(implode(' ', array_slice($errors, 0, 5)).(count($errors) > 5 ? ' (+'.(count($errors) - 5).' hata daha)' : ''));
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows  parse() çıktısı
     * @return array{blocks: int, units_created: int, units_updated: int, members: int, members_skipped: int}
     */
    public function import(Apartment $apartment, array $rows, ?User $by = null): array
    {
        $report = ['blocks' => 0, 'units_created' => 0, 'units_updated' => 0, 'members' => 0, 'members_skipped' => 0];

        DB::transaction(function () use ($apartment, $rows, &$report) {
            $blocks = $apartment->blocks()->get()->keyBy(fn (Block $b) => CsvReader::normalize($b->name));
            foreach ($rows as $row) {
                $key = CsvReader::normalize($row['block']);
                if (! $blocks->has($key)) {
                    $blocks[$key] = $apartment->blocks()->create(['name' => $row['block']]);
                    $report['blocks']++;
                }
                $unit = $this->upsertUnit($apartment, $blocks[$key], $row, $report);
                if ($row['member']) {
                    $this->addMember($apartment, $unit, $row['member'], $report);
                }
            }
        });
        $this->finance->audit($apartment, $by, 'IMPORT_UNITS', 'UNITS', null, $report);

        return $report;
    }

    /** @param array<string, mixed> $row @param array<string, int> $report */
    private function upsertUnit(Apartment $apartment, Block $block, array $row, array &$report): Unit
    {
        $fields = array_filter([
            'floor' => $row['floor'], 'gross_area' => $row['gross_area'], 'land_share' => $row['land_share'],
            'usage_type' => $row['usage_type'], 'status' => $row['status'],
        ], fn ($value) => $value !== null);
        $unit = $apartment->units()->where('block_id', $block->id)->where('unit_no', $row['unit_no'])->first();
        if (! $unit) {
            $report['units_created']++;

            return $apartment->units()->create(['block_id' => $block->id, 'unit_no' => $row['unit_no']] + $fields)->setRelation('block', $block);
        }
        $unit->fill($fields);
        if ($unit->isDirty()) {
            $unit->save();
            $report['units_updated']++;
        }

        return $unit->setRelation('block', $block);
    }

    /** @param array{full_name: string, type: string, phone: ?string, email: ?string} $member @param array<string, int> $report */
    private function addMember(Apartment $apartment, Unit $unit, array $member, array &$report): void
    {
        if ($apartment->members()->where('unit_id', $unit->id)->where('type', $member['type'])->exists()) {
            $report['members_skipped']++;

            return;
        }
        $apartment->members()->create($member + [
            'unit_id' => $unit->id, 'invite_code' => Member::generateInviteCode($apartment->code, $unit->label()),
        ]);
        $report['members']++;
    }

    /** Boşsa null, "12,5" / "12.5" sayıysa float, değilse false */
    private function number(string $value): float|null|false
    {
        if ($value === '') {
            return null;
        }
        $value = str_replace(',', '.', str_replace(' ', '', $value));

        return is_numeric($value) && (float) $value >= 0 ? (float) $value : false;
    }
}
