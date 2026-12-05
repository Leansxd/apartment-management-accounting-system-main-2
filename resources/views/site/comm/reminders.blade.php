<x-layout heading="Akıllı Borç Hatırlatıcı" :subheading="$apartment->name.' · vadesi geçmiş borcu olan daireler'">
    <x-dash.module-summary :summary="$moduleSummary ?? null" />

    <form method="POST" action="{{ route('site.reminders.settings', $apartment) }}" class="card">
        @csrf @method('PUT')
        <div class="card-head"><h2 class="card-title">Otomatik hatırlatma</h2>
            <span class="text-xs text-slate-500">Son gönderim: {{ $apartment->reminder_last_run_at?->format('d.m.Y H:i') ?? 'henüz yok' }}</span></div>
        <div class="card-body flex flex-wrap items-end gap-5">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reminder_auto_run" value="1" class="rounded border-slate-300" @checked($apartment->reminder_auto_run)> Gecikmiş dairelere otomatik hatırlat</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reminder_send_email" value="1" class="rounded border-slate-300" @checked($apartment->reminder_send_email)> E-posta da gönder</label>
            <div><label class="label" for="reminder_interval_days">Kaç günde bir</label><input class="input !w-28" id="reminder_interval_days" type="number" min="1" max="60" name="reminder_interval_days" value="{{ old('reminder_interval_days', $apartment->reminder_interval_days) }}" required></div>
            <button class="btn btn-secondary">Kaydet</button>
        </div>
    </form>

    <form method="POST" action="{{ route('site.reminders.send', $apartment) }}" class="card">
        @csrf
        <div class="card-head">
            <h2 class="card-title">{{ $overdue->count() }} daire · toplam {{ tl($overdue->sum('total')) }}</h2>
            <span class="flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="send_email" value="1" class="rounded border-slate-300"> E-posta da gönder</label>
                <button class="btn btn-primary" @disabled($overdue->isEmpty())>Seçilenlere hatırlatma gönder</button>
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th><span class="sr-only">Seç</span></th><th>Daire</th><th>Sakin</th><th>Telefon</th><th class="num">Borç sayısı</th><th>En eski vade</th><th class="num">Gecikmiş tutar</th><th></th></tr></thead>
                <tbody>
                @forelse ($overdue as $row)
                    <tr>
                        <td><input type="checkbox" name="unit_ids[]" value="{{ $row['unit']->id }}" checked aria-label="{{ $row['unit']->label() }} seç" class="rounded border-slate-300"></td>
                        <td class="font-medium"><x-unit-link :unit="$row['unit']" /></td>
                        <td><x-member-links :members="$row['unit']->members" /></td>
                        <td>{{ $row['unit']->members->pluck('phone')->filter()->implode(', ') ?: '—' }}</td>
                        <td class="num">{{ $row['count'] }}</td>
                        <td>{{ $row['oldest'] }}</td>
                        <td class="num font-semibold text-rose-600">{{ tl($row['total']) }}</td>
                        <td class="text-right whitespace-nowrap">
                            @if ($promise = $openPromises->get($row['unit']->id))
                                <span class="badge badge-blue" title="{{ $promise->note }}">Söz: {{ tl($promise->amount) }} · {{ $promise->promised_on->format('d.m.Y') }}</span>
                            @else
                                <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('promise-{{ $row['unit']->id }}').showModal()">Söz al</button>
                            @endif
                            <a class="btn btn-secondary btn-sm" href="{{ route('site.collections.index', [$apartment, 'unit_id' => $row['unit']->id]) }}">Tahsil et</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-slate-500">Vadesi geçmiş borç yok. 🎉</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </form>

    @foreach ($overdue as $row)
        @continue($openPromises->has($row['unit']->id))
        <dialog id="promise-{{ $row['unit']->id }}" class="m-auto w-96 max-w-[92vw] bg-transparent p-0 backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('site.collections.promises.store', $apartment) }}" class="card card-body space-y-3">
                @csrf
                <input type="hidden" name="unit_id" value="{{ $row['unit']->id }}">
                <p class="font-semibold">{{ $row['unit']->label() }} · ödeme sözü</p>
                <div><label class="label" for="pp-member-{{ $row['unit']->id }}">Söz veren</label><select class="input" id="pp-member-{{ $row['unit']->id }}" name="member_id"><option value="">—</option>@foreach ($row['unit']->members as $m)<option value="{{ $m->id }}">{{ $m->full_name }}</option>@endforeach</select></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="pp-amount-{{ $row['unit']->id }}">Tutar (₺) *</label><input class="input" id="pp-amount-{{ $row['unit']->id }}" type="number" step="0.01" min="0.01" name="amount" value="{{ $row['total'] }}" required></div>
                    <div><label class="label" for="pp-date-{{ $row['unit']->id }}">Söz tarihi *</label><input class="input" id="pp-date-{{ $row['unit']->id }}" type="date" min="{{ today()->toDateString() }}" name="promised_on" value="{{ today()->addWeek()->toDateString() }}" required></div>
                </div>
                <div><label class="label" for="pp-note-{{ $row['unit']->id }}">Not</label><input class="input" id="pp-note-{{ $row['unit']->id }}" name="note" maxlength="255" placeholder="ör. telefonla görüşüldü"></div>
                <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" onclick="this.closest('dialog').close()">Vazgeç</button><button class="btn btn-primary">Kaydet</button></div>
            </form>
        </dialog>
    @endforeach

    <section class="card">
        <div class="card-head"><h2 class="card-title">Ödeme sözleri</h2><span class="text-xs text-slate-500">Söz tarihi geçince tahsilata göre sonuçlanır</span></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Daire</th><th>Söz veren</th><th class="num">Tutar</th><th>Tarih</th><th>Durum</th><th class="num">Ödenen</th><th></th></tr></thead>
                <tbody>
                @forelse ($promises as $p)
                    <tr>
                        <td class="font-medium"><x-unit-link :unit="$p->unit" /></td>
                        <td>{{ $p->member?->full_name ?? '—' }}<span class="block text-xs text-slate-400">{{ $p->note }}</span></td>
                        <td class="num">{{ tl($p->amount) }}</td>
                        <td>{{ $p->promised_on->format('d.m.Y') }}</td>
                        <td><span class="badge {{ ['pending' => 'badge-blue', 'kept' => 'badge-green', 'broken' => 'badge-red', 'cancelled' => 'badge-gray'][$p->status] }}">{{ \App\Models\PaymentPromise::STATUSES[$p->status] }}</span></td>
                        <td class="num">{{ $p->status === 'pending' ? '—' : tl($p->paid_amount) }}</td>
                        <td class="text-right">@if ($p->isOpen())<form method="POST" action="{{ route('site.collections.promises.cancel', [$apartment, $p]) }}" class="inline">@csrf @method('PATCH')<button class="btn btn-secondary btn-sm">İptal</button></form>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-slate-500">Henüz ödeme sözü yok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
