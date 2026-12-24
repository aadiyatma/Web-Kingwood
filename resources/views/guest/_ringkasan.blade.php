{{-- Butuh: $items, $totals (sen ringgit); opsional: $vcode, $ringkasan_judul, $idrTotal, $kurs --}}
<aside class="card summary">
  <h3 style="font-family:var(--sans);font-weight:600;font-size:17px;color:var(--ink)">{{ $ringkasan_judul ?? __('Reservasi Anda') }}</h3>
  @foreach ($items as $it)
  <div style="margin-top:14px"><b>{{ $it['name'] }}</b>{{ $it['qty'] > 1 ? ' × ' . __(':n kamar', ['n' => $it['qty']]) : '' }}
    <div class="small muted">{{ guests_label((int) $it['guests']) }} · {{ nights_label((int) $it['nights']) }} · {{ __('Termasuk sarapan') }}</div></div>
  <div class="dates">
    <div><small>{{ __('Check-in') }}</small><b>{{ tgl($it['check_in']) }}</b><div class="small muted">{{ __('Mulai 14.00') }}</div></div>
    <div><small>{{ __('Check-out') }}</small><b>{{ tgl($it['check_out']) }}</b><div class="small muted">{{ __('Sebelum 12.00') }}</div></div>
  </div>
  <div class="line"><span>{{ money($it['price']) }} × {{ nights_label((int) $it['nights']) }}{{ $it['qty'] > 1 ? ' × ' . $it['qty'] : '' }}</span><span>{{ money($it['sub']) }}</span></div>
  @endforeach
  <div class="line" style="margin-top:14px"><span>{{ __('Subtotal') }}</span><span>{{ money($totals['subtotal']) }}</span></div>
  @if ($totals['discount'] > 0)
  <div class="line disc" style="margin-top:8px"><span>{{ __('Diskon :code', ['code' => $vcode ?? '']) }}</span><span>− {{ money($totals['discount']) }}</span></div>
  @endif
  <div class="line" style="margin-top:8px"><span>{{ __('Pajak & layanan (:rate%)', ['rate' => (int) round(config('kingwood.tax_rate') * 100)]) }}</span><span>{{ money($totals['tax']) }}</span></div>
  <div class="total"><span>{{ __('Total pembayaran') }}</span><b>{{ money($totals['total']) }}</b></div>
  @isset($idrTotal)
  <p class="hint">{{ __('Harga dalam Ringgit Malaysia (RM). Pembayaran diproses dalam rupiah: sekitar :idr (RM 1 = Rp :rate).', ['idr' => idr($idrTotal), 'rate' => number_format((float) ($kurs ?? config('kingwood.myr_to_idr')), 0, '.', ',')]) }}</p>
  @else
  <p class="hint">{{ __('Harga dalam Ringgit Malaysia (RM). Tidak ada biaya tersembunyi.') }}</p>
  @endisset
</aside>
