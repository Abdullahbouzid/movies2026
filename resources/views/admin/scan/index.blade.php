@extends('admin.layout')

@section('title', 'فحص QR وتأكيد الدفع')
@section('subtitle', 'امسح رمز التذكرة أو أدخل رقم الحجز — تظهر بيانات الحجز وحالة الدفع فورًا')

@section('content')
  <div class="grid grid-2">
    <div class="card">
      <div class="card-head"><h2>الماسح الضوئي</h2><span class="spacer"></span><span class="badge badge-gray">كاميرا الجهاز</span></div>
      <div class="card-body">
        <div class="scan-stage" id="stage">
          <video id="camera" playsinline muted></video>
          <div class="scan-frame" id="frame" style="display:none"></div>
          <div class="scan-hint" id="hint">اضغط «تشغيل الكاميرا» ثم وجّه رمز QR داخل الإطار</div>
        </div>

        <div style="display:flex;gap:9px;margin-top:12px;flex-wrap:wrap">
          <button class="btn btn-primary" type="button" id="startCam">تشغيل الكاميرا</button>
          <button class="btn btn-ghost" type="button" id="stopCam">إيقاف</button>
        </div>

        <form method="POST" action="{{ route('admin.scan.lookup') }}" id="scanForm" style="margin-top:18px">
          @csrf
          <div class="field">
            <label>رقم الحجز أو محتوى رمز QR</label>
            <input type="text" name="ref" id="refInput" value="{{ old('ref', $ref) }}" placeholder="CP-XXXXXX / GM-XXXXXX / CL-XXXXXX / CF-XXXXXX" required dir="ltr">
            <span class="hint">يمكنك لصق رابط التحقق الكامل — سيتم استخراج الرقم تلقائيًا.</span>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%">بحث وعرض حالة الحجز</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>نتيجة الفحص</h2></div>
      <div class="card-body">
        @if (! $booking)
          <div class="empty"><span class="big" style="display:inline-grid;place-items:center;width:56px;height:56px;margin:0 auto 12px;border-radius:16px;background:rgba(255,255,255,.05);border:1px solid var(--line)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" style="width:26px;height:26px"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></span>لم يتم فحص أي رمز بعد<br><span class="small">ستظهر هنا بيانات الحجز، حالة الدفع، وزر التأكيد.</span></div>
        @else
          <div class="result-hero">
            <div class="qr qr-box" style="width:132px">{!! $qrSvg !!}</div>
            <div class="grow">
              <div class="small muted">{{ $typeLabel }}</div>
              <h3>{{ $booking->full_name }}</h3>
              <div class="ref">{{ $booking->booking_ref }}</div>
              <div style="display:flex;gap:6px;margin-top:9px;flex-wrap:wrap">
                <span class="badge {{ $booking->payment_status === 'paid' ? 'badge-green' : 'badge-amber' }}">
                  الدفع: {{ $booking->payment_status === 'paid' ? 'مدفوع' : 'غير مدفوع' }}
                </span>
                <span class="badge {{ $booking->attendance_status === 'attended' ? 'badge-blue' : 'badge-gray' }}">
                  {{ $booking->attendance_status === 'attended' ? 'تم الحضور' : 'لم يسجّل حضور' }}
                </span>
              </div>
            </div>
          </div>

          <div style="margin-top:16px">
            @foreach ($summary as $key => $value)
              <div class="kv"><span>{{ $key }}</span><b>{{ $value }}</b></div>
            @endforeach
            <div class="kv"><span>قيمة الحجز</span><b>{{ number_format((float) $booking->price, 2) }}</b></div>
            <div class="kv"><span>المحصَّل</span><b style="color:#5ee2a0">{{ number_format($booking->paidTotal(), 2) }}</b></div>
            <div class="kv"><span>المتبقي</span><b style="color:{{ $booking->amountDue() > 0 ? '#ffc95c' : '#5ee2a0' }}">{{ number_format($booking->amountDue(), 2) }}</b></div>
          </div>

          <div style="display:flex;gap:9px;margin-top:18px;flex-wrap:wrap">
            @if ($booking->amountDue() > 0)
              <form method="POST" action="{{ route('admin.bookings.pay', [$bookingType, $booking->id]) }}" style="flex:1;min-width:240px">
                @csrf
                <div class="field-row">
                  <div class="field">
                    <label>المبلغ</label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ $booking->amountDue() }}" required>
                  </div>
                  <div class="field">
                    <label>الطريقة</label>
                    <select name="method">
                      @foreach (\App\Models\Payment::METHODS as $value => $text)
                        <option value="{{ $value }}">{{ $text }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <button class="btn btn-success" type="submit" style="width:100%">تأكيد الدفع الآن</button>
              </form>
            @elseif ($booking->attendance_status !== 'attended')
              <form method="POST" action="{{ route('admin.bookings.attend', [$bookingType, $booking->id]) }}" style="flex:1">
                @csrf
                <button class="btn btn-success" type="submit" style="width:100%">تأكيد الدخول (تسجيل حضور)</button>
              </form>
            @else
              <div class="alert alert-success" style="flex:1">الحجز مكتمل: مدفوع وحاضر ✅</div>
            @endif
            <a class="btn btn-ghost" href="{{ route('admin.bookings.show', [$bookingType, $booking->id]) }}">تفاصيل كاملة</a>
          </div>

          @if ($payments->isNotEmpty())
            <div class="card-head" style="padding:16px 0 8px;border:none"><h2 style="font-size:13px">الدفعات المسجلة</h2></div>
            @foreach ($payments as $payment)
              <div class="kv">
                <span class="mono small">{{ $payment->payment_ref }} · {{ \App\Models\Payment::METHODS[$payment->method] ?? $payment->method }}</span>
                <b>{{ number_format((float) $payment->amount, 2) }}</b>
              </div>
            @endforeach
          @endif
        @endif
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
(() => {
  const video = document.getElementById('camera');
  const stage = document.getElementById('stage');
  const frame = document.getElementById('frame');
  const hint = document.getElementById('hint');
  const startBtn = document.getElementById('startCam');
  const stopBtn = document.getElementById('stopCam');
  const form = document.getElementById('scanForm');
  const refInput = document.getElementById('refInput');

  let stream = null;
  let detector = null;
  let raf = null;
  let stopped = false;

  function stop() {
    stopped = true;
    if (raf) cancelAnimationFrame(raf);
    if (stream) stream.getTracks().forEach(t => t.stop());
    stream = null;
    video.srcObject = null;
    frame.style.display = 'none';
    hint.textContent = 'تم إيقاف الكاميرا — يمكنك إدخال الرقم يدويًا';
    startBtn.disabled = false;
  }

  async function start() {
    if (!navigator.mediaDevices?.getUserMedia) {
      hint.textContent = 'المتصفح لا يدعم الكاميرا — استخدم الإدخال اليدوي';
      return;
    }

    if (!('BarcodeDetector' in window)) {
      hint.textContent = 'هذا المتصفح لا يدعم قراءة QR بالكاميرا — استخدم الإدخال اليدوي أو كاميرا الهاتف';
      return;
    }

    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
      video.srcObject = stream;
      await video.play();
      detector = new BarcodeDetector({ formats: ['qr_code'] });
      frame.style.display = 'block';
      hint.textContent = 'وجّه الرمز داخل الإطار';
      startBtn.disabled = true;
      stopped = false;
      tick();
    } catch (e) {
      hint.textContent = 'تعذّر الوصول إلى الكاميرا: ' + (e.message || e.name);
    }
  }

  async function tick() {
    if (stopped || !detector) return;
    try {
      const codes = await detector.detect(video);
      if (codes.length) {
        const raw = codes[0].rawValue || '';
        refInput.value = raw;
        stop();
        form.submit();
        return;
      }
    } catch (e) { /* keep scanning */ }
    raf = requestAnimationFrame(tick);
  }

  startBtn.addEventListener('click', start);
  stopBtn.addEventListener('click', stop);
  window.addEventListener('pagehide', stop);
})();
</script>
@endpush
