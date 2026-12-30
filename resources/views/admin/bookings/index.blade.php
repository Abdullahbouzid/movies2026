@extends('admin.layout')

@section('title', $label)
@section('subtitle', 'متابعة الحجوزات وتحصيل الدفعات — كل دفعة تُقيَّد في خزينة الحجز ثم في الخزينة الرئيسية')

@section('content')
  <div class="grid grid-4">
    <div class="card stat"><div class="label">إجمالي الحجوزات</div><div class="value">{{ $stats['total'] }}</div></div>
    <div class="card stat green"><div class="label">مدفوعة</div><div class="value">{{ $stats['paid'] }}</div></div>
    <div class="card stat amber"><div class="label">بانتظار الدفع</div><div class="value">{{ $stats['pending'] }}</div></div>
    <div class="card stat blue"><div class="label">قيمة المحصَّل</div><div class="value">{{ number_format($stats['revenue'], 2) }}</div></div>
  </div>

  <div class="card">
    <div class="card-head">
      <h2>{{ $label }}</h2>
      <span class="spacer"></span>
      <form class="filters" method="GET">
        <div class="field">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="رقم الحجز / الاسم / الهاتف">
        </div>
        <div class="field">
          <select name="status">
            <option value="">كل حالات الدفع</option>
            <option value="paid" @selected(request('status') === 'paid')>مدفوع</option>
            <option value="pending" @selected(request('status') === 'pending')>بانتظار الدفع</option>
          </select>
        </div>
        <div class="field">
          <select name="attendance">
            <option value="">كل حالات الحضور</option>
            <option value="attended" @selected(request('attendance') === 'attended')>حضر</option>
            <option value="pending" @selected(request('attendance') === 'pending')>لم يحضر</option>
          </select>
        </div>
        <button class="btn btn-ghost" type="submit">تصفية</button>
      </form>
    </div>

    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>المرجع</th>
            <th>التفاصيل</th>
            <th>العميل</th>
            <th>المبلغ</th>
            <th>الدفع</th>
            <th>الحضور</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($items as $item)
            <tr>
              <td class="mono">{{ $item->booking_ref }}</td>
              <td>
                @if ($type === 'movie')
                  <b>{{ $item->movie?->name }}</b>
                  <div class="small muted">{{ $item->package?->name }} · {{ $item->show_date?->format('Y-m-d') }} · {{ $item->showtime?->start_time_short }}</div>
                @elseif ($type === 'game')
                  <b>{{ $item->game?->name }}</b>
                  <div class="small muted">{{ $item->duration_label }} · {{ $item->play_date?->format('Y-m-d') }}@if($item->start_time) · {{ substr((string) $item->start_time, 0, 5) }}@endif</div>
                @elseif ($type === 'club')
                  <b>{{ $item->activity }}</b>
                  <div class="small muted">{{ $item->membership ?: 'بدون عضوية' }}</div>
                @else
                  <b>{{ $item->package_name }}</b>
                  <div class="small muted">{{ $item->occasion }} · {{ $item->event_date?->format('Y-m-d') }} · {{ $item->guests }} ضيف</div>
                @endif
              </td>
              <td>
                {{ $item->full_name }}
                <div class="small muted mono">{{ $item->country_code }} {{ $item->phone }}</div>
              </td>
              <td class="num">{{ number_format((float) $item->price, 2) }}</td>
              <td>
                <span class="badge {{ $item->payment_status === 'paid' ? 'badge-green' : 'badge-amber' }}">
                  {{ $item->payment_status === 'paid' ? 'مدفوع' : 'بانتظار الدفع' }}
                </span>
              </td>
              <td>
                <span class="badge {{ $item->attendance_status === 'attended' ? 'badge-blue' : 'badge-gray' }}">
                  {{ $item->attendance_status === 'attended' ? 'حضر' : '—' }}
                </span>
              </td>
              <td>
                <div class="actions">
                  @if ($item->payment_status !== 'paid')
                    <button
                      class="btn btn-success btn-sm js-pay"
                      data-action="{{ route('admin.bookings.pay', [$type, $item->id]) }}"
                      data-ref="{{ $item->booking_ref }}"
                      data-amount="{{ (float) $item->price }}"
                    >تحصيل</button>
                  @elseif ($item->attendance_status !== 'attended')
                    <form method="POST" action="{{ route('admin.bookings.attend', [$type, $item->id]) }}">
                      @csrf
                      <button class="btn btn-ghost btn-sm" type="submit">تسجيل حضور</button>
                    </form>
                  @endif
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.bookings.show', [$type, $item->id]) }}">تفاصيل</a>
                  <form method="POST" action="{{ route('admin.bookings.destroy', [$type, $item->id]) }}" onsubmit="return confirm('حذف الحجز؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7"><div class="empty"><span class="big">🎟️</span>لا توجد حجوزات مطابقة</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pagination">{{ $items->links('pagination.cinema') }}</div>
  </div>

  {{-- نافذة التحصيل --}}
  <div id="payModal" style="display:none;position:fixed;inset:0;z-index:80;background:rgba(0,0,0,.72);backdrop-filter:blur(4px);place-items:center;padding:20px">
    <form class="card" method="POST" id="payForm" style="width:100%;max-width:430px">
      @csrf
      <div class="card-head"><h2>تأكيد دفع</h2><span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" onclick="closePay()">إغلاق</button></div>
      <div class="card-body">
        <div class="kv"><span>رقم الحجز</span><b class="mono" id="payRef">—</b></div>
        <div class="field" style="margin-top:14px">
          <label>المبلغ المحصَّل <span class="req">*</span></label>
          <input type="number" step="0.01" min="0.01" name="amount" id="payAmount" required>
        </div>
        <div class="field">
          <label>طريقة الدفع <span class="req">*</span></label>
          <select name="method" required>
            @foreach ($paymentMethods as $value => $text)
              <option value="{{ $value }}">{{ $text }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>ملاحظات</label>
          <input type="text" name="notes" maxlength="255" placeholder="اختياري">
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%">تأكيد الدفع وقيّد في الخزينة</button>
      </div>
    </form>
  </div>
@endsection

@push('scripts')
<script>
  const modal = document.getElementById('payModal');
  const form = document.getElementById('payForm');

  document.querySelectorAll('.js-pay').forEach(btn => {
    btn.addEventListener('click', () => {
      form.action = btn.dataset.action;
      document.getElementById('payRef').textContent = btn.dataset.ref;
      document.getElementById('payAmount').value = btn.dataset.amount;
      modal.style.display = 'grid';
      document.getElementById('payAmount').focus();
    });
  });

  function closePay() {
    modal.style.display = 'none';
  }

  modal.addEventListener('click', e => {
    if (e.target === modal) closePay();
  });
</script>
@endpush
