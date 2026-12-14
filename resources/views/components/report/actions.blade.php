{{--
    Rapor sayfalarının sağ üst düğmeleri: biçimli Excel (.xlsx) çıktısı ve yazdırma.
    printAll: sayfa sayfa gösterilen listelerde yazdırma, tüm kayıtları içeren sayfayı (print=1) yeni sekmede açar
    ve yazdırma penceresini kendisi başlatır.
--}}
@props(['csv' => true, 'printAll' => false])
@php $isPrintView = $printAll && request()->boolean('print'); @endphp
<div class="no-print flex flex-wrap items-center gap-2">
    @if ($csv)
        <a class="btn btn-secondary" href="{{ request()->fullUrlWithQuery(['format' => 'xlsx', 'page' => null, 'print' => null]) }}"><x-icon name="download" :size="15" />Excel'e aktar</a>
    @endif
    @if ($printAll && ! $isPrintView)
        <a class="btn btn-primary" href="{{ request()->fullUrlWithQuery(['print' => 1, 'page' => null]) }}" target="_blank" rel="noopener"><x-icon name="printer" :size="15" />Yazdır / PDF</a>
    @else
        <button type="button" class="btn btn-primary" onclick="window.print()"><x-icon name="printer" :size="15" />Yazdır / PDF</button>
    @endif
</div>
@if ($isPrintView)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
