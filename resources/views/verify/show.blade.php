@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ __('ui.verify_title') }} {{ $booking->booking_ref }} — {{ __('ui.brand') }}</title>
<script>
  (function(){
    var t = localStorage.getItem('cp-theme');
    if (!t) { t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
    document.documentElement.dataset.theme = t;
  })();
</script>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
<style>
  body{padding:22px;display:flex;justify-content:center}
  .wrap{width:100%;max-width:540px;display:flex;flex-direction:column;gap:14px;position:relative;z-index:1}
  .top{display:flex;align-items:center;gap:11px}
  .top .brand-chip{background:#fff;border:1px solid var(--line);border-radius:12px;padding:5px 8px;box-shadow:var(--shadow-sm)}
  .top .brand-chip img{height:30px;width:auto;display:block}
  .top b{font-size:16px;font-weight:800;display:block}
  .top span.sub{font-size:11.5px;color:var(--muted);font-weight:700}
</style>
</head>
<body>
  <div class="wrap">
    <div class="top">
      <span class="brand-chip"><img src="{{ asset('logonew1.png') }}" alt="{{ __('ui.brand') }}"></span>
      <div>
        <b>{{ __('ui.brand') }}</b>
        <span class="sub">{{ __('ui.verify_title') }}</span>
      </div>
      <span class="spacer"></span>
      <div class="seg">
        <button type="button" data-theme-set="light" title="{{ __('ui.theme_day') }}">☀</button>
        <button type="button" data-theme-set="dark" title="{{ __('ui.theme_night') }}">☾</button>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="result-hero">
          <div class="qr-box">{!! $qrSvg !!}</div>
          <div class="grow">
            <div class="small muted">{{ $typeLabel }}</div>
            <div class="ref">{{ $booking->booking_ref }}</div>
            <h3 style="font-size:15px;font-weight:800;margin-top:6px">{{ $booking->full_name }}</h3>
            <div style="display:flex;gap:6px;margin-top:9px;flex-wrap:wrap">
              <span class="badge {{ $booking->payment_status === 'paid' ? 'badge-green' : 'badge-amber' }}">
                {{ $booking->payment_status === 'paid' ? __('ui.verify_paid') : __('ui.verify_unpaid') }}
              </span>
              <span class="badge {{ $booking->attendance_status === 'attended' ? 'badge-blue' : 'badge-gray' }}">
                {{ $booking->attendance_status === 'attended' ? __('ui.verify_entered') : __('ui.verify_not_entered') }}
              </span>
            </div>
          </div>
        </div>

        <div style="margin-top:16px">
          @foreach ($summary as $key => $value)
            <div class="kv"><span>{{ $key }}</span><b>{{ $value }}</b></div>
          @endforeach
          <div class="kv"><span>{{ __('ui.scan_value') }}</span><b>{{ number_format((float) $booking->price, 2) }}</b></div>
          <div class="kv"><span>{{ __('ui.scan_paid_total') }}</span><b style="color:var(--green)">{{ number_format($booking->paidTotal(), 2) }}</b></div>
          <div class="kv">
            <span>{{ __('ui.scan_due') }}</span>
            <b style="color:{{ $booking->amountDue() > 0 ? 'var(--amber)' : 'var(--green)' }}">{{ number_format($booking->amountDue(), 2) }}</b>
          </div>
        </div>

        @if ($payments->isNotEmpty())
          <div class="small muted" style="margin-top:16px;margin-bottom:6px;font-weight:800">{{ __('ui.verify_payments') }}</div>
          @foreach ($payments as $payment)
            <div class="kv">
              <span class="mono small">{{ $payment->payment_ref }} · {{ \App\Models\Payment::METHODS[$payment->method] ?? $payment->method }}</span>
              <b>{{ number_format((float) $payment->amount, 2) }}</b>
            </div>
          @endforeach
        @endif

        <div class="alert alert-info" style="margin-top:16px">{{ __('ui.verify_note') }}</div>
      </div>
    </div>

    <div class="small muted" style="text-align:center">{{ __('ui.brand') }} · {{ now()->format('Y-m-d H:i') }}</div>
  </div>
<script src="{{ asset('js/cp-shell.js') }}"></script>
<script src="{{ asset('js/cp-i18n.js') }}" defer></script>
</body>
</html>
