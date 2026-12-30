@extends('admin.layout')

@section('title', 'تفاصيل الحجز ' . $booking->booking_ref)
@section('subtitle', $label . ' — خزينة الحجز وسجل الدفعات')

@section('content')
  <div class="grid grid-2">
    <div class="card">
      <div class="card-head">
        <h2>{{ $booking->booking_ref }}</h2>
        <span class="spacer"></span>
        <span class="badge {{ $booking->payment_status === 'paid' ? 'badge-green' : 'badge-amber' }}">
          {{ $booking->payment_status === 'paid' ? 'مدفوع' : 'بانتظار الدفع' }}
        </span>
        <span class="badge {{ $booking->attendance_status === 'attended' ? 'badge-blue' : 'badge-gray' }}">
          {{ $booking->attendance_status === 'attended' ? 'حضر' : 'لم يحضر' }}
        </span>
      </div>
      <div class="card-body">
        <div class="result-hero">
          <div class="qr qr-box" style="width:150px">{!! $qrSvg !!}</div>
          <div class="grow">
            <h3>{{ $booking->full_name }}</h3>
            <div class="small muted mono">{{ $booking->country_code }} {{ $booking->phone }} · واتساب {{ $booking->whatsapp_country_code }} {{ $booking->whatsapp }}</div>
            <div class="small muted" style="margin-top:8px;word-break:break-all">{{ $booking->verificationUrl() }}</div>
          </div>
        </div>

        <div style="margin-top:18px">
          @foreach ($summary as $key => $value)
            <div class="kv"><span>{{ $key }}</span><b>{{ $value }}</b></div>
          @endforeach
          <div class="kv"><span>تاريخ الحجز</span><b>{{ $booking->created_at?->format('Y-m-d H:i') }}</b></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>خزينة الحجز</h2></div>
      <div class="card-body">
        <div class="grid grid-3" style="margin-bottom:16px">
          <div><div class="small muted">قيمة الحجز</div><div class="num" style="font-size:20px">{{ number_format((float) $booking->price, 2) }}</div></div>
          <div><div class="small muted">المحصَّل</div><div class="num" style="font-size:20px;color:#5ee2a0">{{ number_format($booking->paidTotal(), 2) }}</div></div>
          <div><div class="small muted">المتبقي</div><div class="num" style="font-size:20px;color:{{ $booking->amountDue() > 0 ? '#ffc95c' : '#5ee2a0' }}">{{ number_format($booking->amountDue(), 2) }}</div></div>
        </div>

        @if ($booking->amountDue() > 0)
          <form method="POST" action="{{ route('admin.bookings.pay', [$type, $booking->id]) }}">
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
            <button class="btn btn-primary" type="submit" style="width:100%">تحصيل المبلغ</button>
          </form>
        @elseif ($booking->attendance_status !== 'attended')
          <form method="POST" action="{{ route('admin.bookings.attend', [$type, $booking->id]) }}">
            @csrf
            <button class="btn btn-success" type="submit" style="width:100%">تسجيل الحضور</button>
          </form>
        @else
          <div class="alert alert-success">تم الدفع والحضور لهذا الحجز</div>
        @endif

        <div class="card-head" style="padding:16px 0 10px;border:none"><h2 style="font-size:13px">سجل الدفعات</h2></div>
        <div class="table-wrap">
          <table class="data">
            <thead><tr><th>المرجع</th><th>المبلغ</th><th>الطريقة</th><th>الحالة</th><th>بواسطة</th><th></th></tr></thead>
            <tbody>
              @forelse ($payments as $payment)
                <tr>
                  <td class="mono small">{{ $payment->payment_ref }}</td>
                  <td class="num">{{ number_format((float) $payment->amount, 2) }}</td>
                  <td class="small">{{ \App\Models\Payment::METHODS[$payment->method] ?? $payment->method }}</td>
                  <td>
                    <span class="badge {{ $payment->status === 'paid' ? 'badge-green' : 'badge-gray' }}">
                      {{ \App\Models\Payment::STATUSES[$payment->status] ?? $payment->status }}
                    </span>
                  </td>
                  <td class="small">{{ $payment->receivedBy?->name ?? '—' }}</td>
                  <td>
                    @if ($payment->status === 'paid' && auth()->user()->canManageTreasury())
                      <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" onsubmit="return confirm('استرجاع المبلغ؟ سيُخصم من الخزينة')">
                        @csrf
                        <button class="btn btn-danger btn-sm" type="submit">استرجاع</button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="6"><div class="empty">لا توجد دفعات مسجلة</div></td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <a class="btn btn-ghost" href="{{ route('admin.bookings.index', $type) }}">← رجوع إلى القائمة</a>
@endsection
