<x-layout heading="Defter Uzlaştırma" :subheading="$apartment->name.' · yevmiye ile kasa, daire borcu ve avans bakiyelerinin karşılaştırması'">
    <section class="card">
        <div class="card-body">
            @if ($issues->isEmpty())
                <p class="text-lg font-semibold text-emerald-700">Defter tutarlı ✓</p>
                <p class="mt-1 text-sm text-slate-500">Yevmiye dengede; her kasa bakiyesi, her dairenin açık borcu ve avansı yevmiyedeki karşılığıyla aynı. Bu kontrol her gece 04:00'te de çalışır.</p>
            @else
                <p class="text-lg font-semibold text-rose-700">{{ $issues->count() }} sapma bulundu</p>
                <p class="mt-1 text-sm text-slate-500">Tutulan bakiye yevmiyeden farklı. Bu genellikle veritabanına elle müdahale veya yarım kalmış bir işlem demektir; düzeltmeden önce teknik destek alın. Yıl sonu kapanışı sapma giderilene kadar yapılamaz.</p>
            @endif
        </div>
        @if ($issues->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Kontrol</th><th>Konu</th><th class="num">Yevmiye</th><th class="num">Tutulan bakiye</th><th class="num">Fark</th></tr></thead>
                    <tbody>
                    @foreach ($issues as $issue)
                        <tr>
                            <td>{{ $issue['check'] }}</td>
                            <td class="font-medium">{{ $issue['subject'] }}</td>
                            <td class="num">{{ tl($issue['expected'] / 100) }}</td>
                            <td class="num">{{ tl($issue['actual'] / 100) }}</td>
                            <td class="num font-semibold text-rose-600">{{ tl(($issue['actual'] - $issue['expected']) / 100) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layout>
