<x-layout heading="Aidat ve Borçlandırma Motoru" subheading="Tanımlar her dönem için hedef dairelere otomatik borç üretir">
    <x-dash.module-summary :summary="$moduleSummary ?? null" />

    <section class="card border-brand-100">
        <div class="card-head"><h2 class="card-title">Dönem borçlarını üret</h2><span class="text-xs text-slate-500">Aynı dönemi tekrar çalıştırmak mükerrer borç yazmaz</span></div>
        <form method="POST" action="{{ route('site.dues.run', $apartment) }}" class="card-body flex flex-wrap items-end gap-3">
            @csrf
            <div><label class="label" for="period">Dönem</label><input class="input" id="period" type="month" name="period" value="{{ old('period', now()->format('Y-m')) }}" required></div>
            <button class="btn btn-primary" @disabled($definitions->where('is_active', true)->isEmpty())>Aktif tanımları çalıştır</button>
            <p class="text-xs text-slate-500">{{ $definitions->where('is_active', true)->count() }} aktif tanım · {{ $unitCount }} daire</p>
            <label class="flex w-full items-start gap-2 text-sm">
                <input type="checkbox" name="restore_waived" value="1" class="mt-0.5 rounded border-slate-300">
                <span>Bu dönemde silinen borçları da yeniden yaz. <span class="text-slate-500">İşaretlenmezse silinen borçlar geri gelmez.</span></span>
            </label>
        </form>
        <form method="POST" action="{{ route('site.dues.settings', $apartment) }}" class="card-body flex flex-wrap items-center justify-between gap-3 border-t border-slate-50">
            @csrf @method('PUT')
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="dues_auto_run" value="1" class="mt-0.5 rounded border-slate-300" @checked($apartment->dues_auto_run)>
                <span><b>Aidatları her gece otomatik üret.</b> <span class="text-slate-500">Aktif tanımlar içinde bulunulan ay için çalışır, ay içinde eklenen daireler de borçlanır.</span></span>
            </label>
            <button class="btn btn-secondary btn-sm">Kaydet</button>
        </form>
    </section>

    <details class="panel card" @if($errors->any()) open @endif>
        <summary class="card-head"><span class="card-title">+ Yeni tanım</span></summary>
        <form method="POST" action="{{ route('site.dues.store', $apartment) }}" class="card-body space-y-4">
            @csrf
            <div class="form-grid">
                <div><label class="label" for="name">Ad *</label><input class="input" id="name" name="name" value="{{ old('name') }}" required placeholder="ör. Aylık Aidat"></div>
                <div><label class="label" for="calculation">Hesaplama</label><select class="input" id="calculation" name="calculation"><option value="fixed">Sabit tutar (daire başı)</option><option value="sqm">m² başına</option><option value="land_share" @selected(old('calculation') === 'land_share')>Arsa payına göre (toplam tutar bölünür)</option></select></div>
                <div><label class="label" for="responsible">Sorumlu</label><select class="input" id="responsible" name="responsible"><option value="">Daire geneli</option>@foreach (\App\Models\Debt::RESPONSIBLES as $value => $label)<option value="{{ $value }}" @selected(old('responsible') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div><label class="label" for="amount">Tutar (₺) *</label><input class="input" id="amount" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required></div>
                <div><label class="label" for="due_day">Son ödeme günü</label><input class="input" id="due_day" type="number" min="1" max="31" name="due_day" value="{{ old('due_day', 31) }}"><p class="text-[11px] text-slate-400 mt-0.5">31 = ayın son günü</p></div>
                <div><label class="label" for="target_type">Hedef</label>
                    <select class="input" id="target_type" name="target_type" data-show-target><option value="all">Tüm site</option><option value="block">Blok</option><option value="unit">Tek daire</option></select></div>
                <div data-target-for="block" hidden><label class="label" for="block_id">Blok</label><select class="input" id="block_id" name="block_id">@foreach ($blocks as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                <div data-target-for="unit" hidden><label class="label" for="unit_id">Daire</label><select class="input" id="unit_id" name="unit_id">@foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->label() }}</option>@endforeach</select></div>
                <div><label class="label" for="category_id">Kategori</label><select class="input" id="category_id" name="category_id"><option value="">Genel</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="label" for="vacant_percent">Boş dairede (%)</label><input class="input" id="vacant_percent" type="number" min="0" max="100" name="vacant_percent" value="{{ old('vacant_percent', 100) }}"><p class="text-[11px] text-slate-400 mt-0.5">100 tam, 50 yarım, 0 muaf</p></div>
            </div>
            <button class="btn btn-primary">Tanımı kaydet</button>
        </form>
    </details>

    @if ($definitions->isNotEmpty())
        <details class="panel card">
            <summary class="card-head"><span class="card-title">Toplu aidat artışı</span><span class="text-xs text-slate-500">Yazılmış borçlar değişmez</span></summary>
            <form method="POST" action="{{ route('site.dues.increase', $apartment) }}" class="card-body space-y-4" onsubmit="return confirm('Seçilen tanımların tutarı güncellensin mi?')">
                @csrf
                <div class="form-grid">
                    <div><label class="label" for="inc-mode">Artış türü</label><select class="input" id="inc-mode" name="mode"><option value="percent">Yüzde (%)</option><option value="fixed">Sabit tutar (₺)</option></select></div>
                    <div><label class="label" for="inc-value">Artış *</label><input class="input" id="inc-value" type="number" step="0.01" min="0.01" max="1000000" name="value" required placeholder="ör. 25"></div>
                    <div><label class="label" for="inc-round">Yuvarla</label><select class="input" id="inc-round" name="round_to"><option value="0">Yuvarlama yok</option><option value="1">1 ₺</option><option value="5">5 ₺</option><option value="10">10 ₺</option><option value="50">50 ₺</option></select></div>
                </div>
                <fieldset class="space-y-1"><legend class="label">Tanımlar</legend>
                    @foreach ($definitions as $d)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="definition_ids[]" value="{{ $d->id }}" @checked($d->is_active)> {{ $d->name }} <span class="text-slate-400">{{ tl($d->amount) }}</span></label>
                    @endforeach
                </fieldset>
                <button class="btn btn-primary">Artışı uygula</button>
            </form>
        </details>
    @endif

    <section class="card">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Ad</th><th>Hesaplama</th><th class="num">Tutar</th><th>Hedef</th><th>Vade günü</th><th>Son çalıştırma</th><th>Durum</th><th></th></tr></thead>
                <tbody>
                @forelse ($definitions as $d)
                    <tr>
                        <td class="font-medium">{{ $d->name }} <span class="text-xs text-slate-400">{{ $d->category?->name }}</span></td>
                        <td>{{ ['sqm' => 'm² başına', 'land_share' => 'Arsa payına göre'][$d->calculation] ?? 'Sabit' }}@if ($d->responsible)<span class="badge badge-gray ml-1">{{ \App\Models\Debt::RESPONSIBLES[$d->responsible] ?? '' }}</span>@endif</td>
                        <td class="num">{{ tl($d->amount) }}@if ($d->vacant_percent < 100)<span class="block text-[11px] text-slate-400">boşta %{{ $d->vacant_percent }}</span>@endif</td>
                        <td>@switch($d->target_type)
                                @case('block') {{ $blocks->firstWhere('id', $d->target_id)?->name }} Blok @break
                                @case('unit') <x-unit-link :unit="$units->firstWhere('id', $d->target_id)" fallback="" /> @break
                                @default Tüm site
                            @endswitch</td>
                        <td>{{ $d->due_day >= 31 ? 'Ay sonu' : $d->due_day }}</td>
                        <td>{{ $d->last_run_period ?? '—' }}</td>
                        <td>@if ($d->is_active)<span class="badge badge-green">Aktif</span>@else<span class="badge badge-gray">Durduruldu</span>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('site.dues.toggle', [$apartment, $d]) }}" class="inline">@csrf @method('PATCH')<button class="btn btn-secondary btn-sm">{{ $d->is_active ? 'Durdur' : 'Aktifleştir' }}</button></form>
                            <x-dash.edit-panel :action="route('site.dues.update', [$apartment, $d])" width="w-[28rem]">
                                <div><label class="label" for="du-name-{{ $d->id }}">Ad *</label><input class="input" id="du-name-{{ $d->id }}" name="name" maxlength="80" value="{{ $d->name }}" required></div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div><label class="label" for="du-amt-{{ $d->id }}">Tutar *</label><input class="input" id="du-amt-{{ $d->id }}" type="number" step="0.01" min="0.01" name="amount" value="{{ $d->amount }}" required></div>
                                    <div><label class="label" for="du-calc-{{ $d->id }}">Hesap</label><select class="input" id="du-calc-{{ $d->id }}" name="calculation"><option value="fixed" @selected($d->calculation === 'fixed')>Sabit</option><option value="sqm" @selected($d->calculation === 'sqm')>m² başına</option><option value="land_share" @selected($d->calculation === 'land_share')>Arsa payına göre</option></select></div>
                                    <div><label class="label" for="du-resp-{{ $d->id }}">Sorumlu</label><select class="input" id="du-resp-{{ $d->id }}" name="responsible"><option value="">Daire geneli</option>@foreach (\App\Models\Debt::RESPONSIBLES as $value => $label)<option value="{{ $value }}" @selected($d->responsible === $value)>{{ $label }}</option>@endforeach</select></div>
                                    <div><label class="label" for="du-day-{{ $d->id }}">Vade günü *</label><input class="input" id="du-day-{{ $d->id }}" type="number" min="1" max="31" name="due_day" value="{{ $d->due_day }}" required></div>
                                    <div><label class="label" for="du-cat-{{ $d->id }}">Kategori</label><select class="input" id="du-cat-{{ $d->id }}" name="category_id"><option value="">Genel</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($c->id === $d->category_id)>{{ $c->name }}</option>@endforeach</select></div>
                                    <div><label class="label" for="du-target-{{ $d->id }}">Hedef</label><select class="input" id="du-target-{{ $d->id }}" name="target_type">@foreach (['all' => 'Tüm daireler', 'block' => 'Blok', 'unit' => 'Daire'] as $k => $v)<option value="{{ $k }}" @selected($d->target_type === $k)>{{ $v }}</option>@endforeach</select></div>
                                    <div><label class="label" for="du-block-{{ $d->id }}">Blok (hedef bloksa)</label><select class="input" id="du-block-{{ $d->id }}" name="block_id"><option value="">—</option>@foreach ($blocks as $b)<option value="{{ $b->id }}" @selected($d->target_type === 'block' && $d->target_id === $b->id)>{{ $b->name }}</option>@endforeach</select></div>
                                    <div><label class="label" for="du-vac-{{ $d->id }}">Boş dairede (%)</label><input class="input" id="du-vac-{{ $d->id }}" type="number" min="0" max="100" name="vacant_percent" value="{{ $d->vacant_percent }}"></div>
                                    <div class="sm:col-span-2"><label class="label" for="du-unit-{{ $d->id }}">Daire (hedef daireyse)</label><select class="input" id="du-unit-{{ $d->id }}" name="unit_id"><option value="">—</option>@foreach ($units as $u)<option value="{{ $u->id }}" @selected($d->target_type === 'unit' && $d->target_id === $u->id)>{{ $u->label() }}</option>@endforeach</select></div>
                                </div>
                                <p class="text-xs text-slate-500">Yeni değerler sonraki üretimlerde geçerlidir, yazılmış borçlar değişmez.</p>
                            </x-dash.edit-panel>
                            <form method="POST" action="{{ route('site.dues.destroy', [$apartment, $d]) }}" class="inline" onsubmit="return confirm('Tanım silinsin mi?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Sil</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-slate-500">Tanım yok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
