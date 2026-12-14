@extends('layouts.app', ['title' => 'Kurs Mata Uang'])

@php
    // Nilai kecil (mis. 1 IDR dalam USD) butuh lebih banyak angka desimal.
    $format = fn (float $value) => number_format($value, $value != 0 && abs($value) < 1 ? 8 : 2, ',', '.');
    $canConvert = auth()->user()->canUseFeature('currency', 'convert');
    $canViewRates = auth()->user()->canUseFeature('currency', 'rates');
@endphp

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('.currency-select').select2({
                width: '100%',
                language: { noResults: function () { return 'Mata uang tidak ditemukan'; } }
            });
            // Langsung fokus ke kotak pencarian saat daftar dibuka.
            jQuery(document).on('select2:open', function () {
                document.querySelector('.select2-container--open .select2-search__field').focus();
            });
        }
    </script>
@endpush

@section('content')
<div class="page-heading"><div><a class="back-link" href="{{ route('dashboard') }}">← Kembali ke portal</a><div class="eyebrow">Nilai tukar</div><h1>Kurs Mata Uang</h1><p class="muted">Konversi mata uang dengan kurs terbaru.</p></div><span class="app-icon app-icon-currency large-icon">⇄</span></div>
@if(! $canConvert && ! $canViewRates)
    <div class="empty-state"><h3>Fitur belum diberikan</h3><p>Hubungi Superadmin untuk meminta izin menggunakan aplikasi ini.</p></div>
@elseif(! $exchange)
    <div class="empty-state"><h3>Kurs belum tersedia</h3><p>Layanan kurs tidak dapat dihubungi. Periksa koneksi internet lalu muat ulang halaman.</p></div>
@else
    @if($exchange['stale'])<div class="notice notice-error" role="alert">Gagal mengambil kurs terbaru. Menampilkan kurs terakhir yang tersimpan.</div>@endif
    <section class="currency-layout">
        @if($canConvert)<div class="panel tool-panel"><div class="panel-heading"><div><h2>Konversi</h2><p>Masukkan jumlah lalu pilih mata uang asal dan tujuan.</p></div></div>
            <form method="POST" action="{{ route('apps.currency.convert') }}" class="stack-form">@csrf<div class="form-grid convert-row">
                <label>Jumlah<input type="number" name="amount" step="any" min="0" value="{{ old('amount', 1) }}" required></label>
                @foreach(['from' => ['Dari', 'USD'], 'to' => ['Ke', 'IDR']] as $field => [$label, $default])
                    <div class="field"><label for="currency-{{ $field }}">{{ $label }}</label><select class="currency-select" id="currency-{{ $field }}" name="{{ $field }}" required>@foreach($currencies as $code => $currency)<option value="{{ $code }}" @selected(old($field, $default) === $code)>{{ $code }} — {{ $currency['country'] }} ({{ $currency['name'] }})</option>@endforeach</select></div>
                @endforeach
            </div><button class="button button-primary" type="submit">Konversi <span aria-hidden="true">→</span></button></form>
            @if($result = session('result'))<div class="result-card"><span class="result-label">{{ $format($result['amount']) }} {{ $result['from'] }} setara dengan</span><strong>{{ $result['to'] }} {{ $format($result['converted']) }}</strong><div class="result-meta">1 {{ $result['from'] }} = {{ $format($result['rate']) }} {{ $result['to'] }}</div></div>@endif
        </div>@endif
        @if($canViewRates)<div class="panel tool-panel"><div class="panel-heading"><div><h2>Daftar kurs</h2><p>Nilai 1 unit mata uang asing dalam {{ $base }}.</p></div></div>
            <form method="GET" action="{{ route('apps.currency') }}" class="stack-form"><div class="form-grid">
                <div class="field"><label for="currency-base">Tampilkan dalam</label><select class="currency-select" id="currency-base" name="base" onchange="this.form.submit()">@foreach($currencies as $code => $currency)<option value="{{ $code }}" @selected($base === $code)>{{ $code }} — {{ $currency['country'] }} ({{ $currency['name'] }})</option>@endforeach</select></div>
            </div><noscript><button class="button button-primary" type="submit">Tampilkan</button></noscript></form>
            <div class="table-wrap"><table class="rate-table">
                <thead><tr><th>Mata uang</th><th>{{ $base }}</th></tr></thead>
                <tbody>@foreach($popular as $code)@if($code !== $base)<tr><td><strong>{{ $code }}</strong> <small>{{ $currencies[$code]['country'] }} ({{ $currencies[$code]['name'] }})</small></td><td>{{ $format($exchange['rates'][$base] / $exchange['rates'][$code]) }}</td></tr>@endif @endforeach</tbody>
            </table></div>
        </div>@endif
    </section>
    <p class="formula-note">Kurs diperbarui {{ \Illuminate\Support\Carbon::createFromTimestamp($exchange['updated_at'])->timezone(config('app.timezone'))->translatedFormat('d F Y, H:i') }} · sumber <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">Rates By Exchange Rate API</a>. Kurs tengah sebagai acuan, bukan kurs jual/beli bank atau money changer.</p>
@endif
@endsection
