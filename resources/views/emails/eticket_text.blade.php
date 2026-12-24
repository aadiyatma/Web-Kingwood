{{ __('Reservasi Anda telah dikonfirmasi') }}
{{ __('Halo :name, terima kasih telah memesan di Kingwood. Berikut e-ticket Anda.', ['name' => $t['name']]) }}

@foreach ($t['rooms'] as $room)
{{ __('Kode booking') }}: {{ $room['code'] }}
{{ $room['room'] }} · {{ __('Kamar :no', ['no' => $room['room_no']]) }}
{{ tgl($room['check_in']) }} -> {{ tgl($room['check_out']) }} · {{ nights_label($room['nights']) }} · {{ guests_label((int) $room['guests']) }}

@endforeach
{{ __('Check-in') }}: {{ __('Mulai 14.00') }}
{{ __('Check-out') }}: {{ __('Sebelum 12.00') }}
{{ __('Metode pembayaran') }}: {{ $t['method'] ? ucwords(str_replace('_', ' ', $t['method'])) : ($t['order_id'] ? __('Pembayaran online') : __('Dibayar di hotel')) }}
{{ __('Total dibayar') }}: {{ money($t['total']) }}@if ($t['idr']) ({{ idr($t['idr']) }})@endif

{{ __('Tunjukkan e-ticket ini beserta KTP/Paspor saat check-in.') }}
@if ($t['status_url'])
{{ __('Lihat reservasi Anda secara online') }}: {{ $t['status_url'] }}
@endif

Kingwood Hotel and Resort · Yogyakarta, Indonesia · {{ config('kingwood.hotel_phone') }}
