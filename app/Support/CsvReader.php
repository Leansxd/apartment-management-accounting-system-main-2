<?php

namespace App\Support;

/**
 * Excel'den kaydedilmiş CSV metnini okur: Windows-1254 / UTF-8 BOM düzeltilir, ayraç (; , sekme) başlık
 * satırından bulunur. Başlıklar karşılaştırma için sadeleştirilir (küçük harf, Türkçe karakter yok).
 */
final class CsvReader
{
    /**
     * @return array{header: list<string>, rows: list<list<string>>}
     */
    public static function read(string $content): array
    {
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1254');
        }
        $content = ltrim($content, "\xEF\xBB\xBF");
        $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $content), fn ($line) => trim($line) !== ''));
        if ($lines === []) {
            return ['header' => [], 'rows' => []];
        }

        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn ($d) => substr_count($lines[0], $d))->first();

        return [
            'header' => array_map(fn ($title) => self::normalize($title), str_getcsv($lines[0], $delimiter)),
            'rows' => array_map(fn ($line) => array_map('trim', str_getcsv($line, $delimiter)), array_slice($lines, 1)),
        ];
    }

    /** Küçük harf, Türkçe karakterleri sadeleştir, fazla boşlukları tek boşluk yap. */
    public static function normalize(?string $text): string
    {
        $text = strtr((string) $text, ['İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g',
            'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c']);

        return trim(preg_replace('/\s+/', ' ', mb_strtolower($text)));
    }

    /**
     * Başlıkta adlardan birini içeren ilk sütunun sırası. Adlar öncelik sırasıyla aranır.
     *
     * @param  list<string>  $header  normalize edilmiş başlık
     * @param  list<string>  $names
     * @param  list<int|false>  $except  zaten kullanılan sütunlar
     */
    public static function column(array $header, array $names, array $except = []): int|false
    {
        foreach ($names as $name) {
            foreach ($header as $index => $title) {
                if (! in_array($index, $except, true) && str_contains($title, $name)) {
                    return $index;
                }
            }
        }

        return false;
    }
}
