<x-layout :heading="$vendor->name.' · Cari Ekstre'" :subheading="$apartment->name.($vendor->tax_number ? ' · VKN '.$vendor->tax_number : '')">
    <x-slot:actions><x-report.actions /></x-slot:actions>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-body"><p class="text-xs text-slate-500">Toplam fatura (KDV dahil)</p><p class="text-xl font-semibold">{{ tl($statement['invoiced']) }}</p></div>
        <div class="card card-body"><p class="text-xs text-slate-500">Ödenen</p><p class="text-xl font-semibold text-emerald-700">{{ tl($statement['paid']) }}</p></div>
        <div class="card card-body"><p class="text-xs text-slate-500">Firmaya borcumuz</p><p class="text-xl font-semibold {{ $statement['balance'] > 0 ? 'text-rose-600' : '' }}">{{ tl($statement['balance']) }}</p></div>
    </div>

    <section class="card">
        <x-report.print-header :apartment="$apartment" :title="$vendor->name.' cari ekstresi'" />
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Tarih</th><th>İşlem</th><th>Açıklama</th><th class="num">Borç (fatura)</th><th class="num">Alacak (ödeme)</th><th class="num">Bakiye</th><th class="no-print"></th></tr></thead>
                <tbody>
                @forelse ($statement['rows'] as $row)
                    <tr>
                        <td class="whitespace-nowrap">{{ $row['date']->format('d.m.Y') }}</td>
                        <td>{{ $row['type'] }}</td>
                        <td>{{ $row['description'] }}</td>
                        <td class="num">{{ $row['debit'] ? tl($row['debit']) : '' }}</td>
                        <td class="num">{{ $row['credit'] ? tl($row['credit']) : '' }}</td>
                        <td class="num font-medium">{{ tl($row['balance']) }}</td>
                        <td class="no-print text-right">@if ($row['transaction_id'])<a class="text-xs text-brand-600 hover:underline" href="{{ route('site.transactions.receipt', [$apartment, $row['transaction_id']]) }}">Makbuz</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-slate-500">Bu firmaya ait fatura yok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
