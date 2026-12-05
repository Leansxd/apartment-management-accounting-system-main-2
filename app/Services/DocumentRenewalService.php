<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\Document;
use App\Models\Task;

/**
 * Bitiş tarihi yaklaşan belgeler (DASK / bina sigortası poliçesi, bakım sözleşmesi) için görev listesine
 * "yenile" görevi açar. Her belge için yalnızca bir açık yenileme görevi olur.
 */
class DocumentRenewalService
{
    public const NOTICE_DAYS = 30;

    /** @return int açılan görev sayısı */
    public function createRenewalTasks(Apartment $apartment): int
    {
        $documents = $apartment->documents()->whereNotNull('expires_on')
            ->whereDate('expires_on', '<=', today()->addDays(self::NOTICE_DAYS))
            ->whereDoesntHave('renewalTasks', fn ($q) => $q->where('status', '!=', 'completed'))
            ->get();

        $created = 0;
        foreach ($documents as $document) {
            if ($this->alreadyRenewedFor($document)) {
                continue;
            }
            $apartment->tasks()->create([
                'title' => mb_substr("Belge yenile: {$document->title}", 0, 150),
                'description' => "{$document->category} belgesinin geçerliliği {$document->expires_on->format('d.m.Y')} tarihinde bitiyor. Yenilenen belgeyi arşive yükleyin.",
                'priority' => 'high', 'category' => 'other',
                'due_date' => $document->expires_on, 'document_id' => $document->id,
            ]);
            $created++;
        }

        return $created;
    }

    /** Aynı bitiş tarihi için tamamlanmış bir yenileme görevi varsa yeniden açılmaz. */
    private function alreadyRenewedFor(Document $document): bool
    {
        return Task::where('document_id', $document->id)->whereDate('due_date', $document->expires_on)->exists();
    }
}
