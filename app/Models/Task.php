<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    public const STATUSES = ['pending' => 'Bekliyor', 'in_progress' => 'Devam Ediyor', 'completed' => 'Tamamlandı'];

    public const PRIORITIES = ['low' => 'Düşük', 'medium' => 'Orta', 'high' => 'Yüksek'];

    public const CATEGORIES = ['maintenance' => 'Bakım', 'cleaning' => 'Temizlik', 'security' => 'Güvenlik', 'other' => 'Diğer'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime', 'repeat_months' => 'integer'];
    }

    /** Tekrar aralığı: ay sayısı => etiket */
    public const REPEATS = [1 => 'Her ay', 3 => '3 ayda bir', 6 => '6 ayda bir', 12 => 'Yılda bir'];

    /**
     * Tekrarlayan görev tamamlanınca aynı içerikle bir sonraki dönemin görevini açar (zaten açılmışsa açmaz).
     * Yeni görevin tarihi eski son tarihten (yoksa bugünden) aralık kadar sonradır.
     */
    public function scheduleNext(): ?self
    {
        if (! $this->repeat_months || self::where('previous_task_id', $this->id)->exists()) {
            return null;
        }
        $base = $this->due_date ?? today();

        return self::create([
            'apartment_id' => $this->apartment_id, 'title' => $this->title, 'description' => $this->description,
            'staff_id' => $this->staff_id, 'priority' => $this->priority, 'category' => $this->category,
            'due_date' => $base->copy()->addMonthsNoOverflow($this->repeat_months), 'repeat_months' => $this->repeat_months,
            'previous_task_id' => $this->id,
        ]);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function apartment(): BelongsTo
    {
        return $this->belongsTo(Apartment::class);
    }
}
