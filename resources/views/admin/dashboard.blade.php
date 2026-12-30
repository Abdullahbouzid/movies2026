@extends('admin.layout')

@section('title', 'لوحة التحكم')
@section('subtitle', 'نظرة شاملة على اليوم: الإيرادات، الحجوزات، وحالة الخزينة')

@section('content')
  <div class="grid grid-4">
    <div class="card stat green">
      <div class="label">إيرادات اليوم</div>
      <div class="value">{{ number_format($revenueToday, 2) }}</div>
      <div class="hint">صافي الحركة النقدية اليوم {{ number_format($expensesToday, 2) }} مصروفات</div>
    </div>
    <div class="card stat">
      <div class="label">رصيد الخزينة الرئيسية</div>
      <div class="value">{{ number_format($balance, 2) }}</div>
      <div class="hint">رصيد تراكمي منذ بداية التشغيل</div>
    </div>
    <div class="card stat amber">
      <div class="label">دفعات بانتظار التأكيد</div>
      <div class="value">{{ $pending }}</div>
      <div class="hint"><a href="{{ route('admin.scan.index') }}" style="color:#ffc95c">افتح شاشة الفحص لتحصيلها ←</a></div>
    </div>
    <div class="card stat blue">
      <div class="label">حجوزات اليوم</div>
      <div class="value">{{ $bookingsToday }}</div>
      <div class="hint">{{ $attendedToday }} حضور مؤكد</div>
    </div>
  </div>

  <div class="grid grid-2">
    <div class="card hero-panel">
      <div class="card-body">
        <h2>مركز العمليات اليومي</h2>
        <p>
          استخدم شاشة <b>فحص QR</b> لقراءة رمز الحجز، تأكيد الدفع، وتسجيل الحضور. كل عملية دفع تُسجَّل تلقائيًا
          في الخزينة الرئيسية تحت بند نوع الحجز، ويظهر أثرها في رصيد الخزينة فورًا.
        </p>
        <div style="display:flex;gap:9px;margin-top:16px;flex-wrap:wrap">
          <a class="btn btn-primary" href="{{ route('admin.scan.index') }}">فتح شاشة الفحص</a>
          <a class="btn btn-ghost" href="{{ route('admin.treasury.index') }}">الخزينة</a>
          <a class="btn btn-ghost" href="{{ route('admin.bookings.index') }}">كل التذاكر</a>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <h2>إشغال اليوم</h2>
        <span class="spacer"></span>
        <span class="badge badge-blue">{{ $seatsToday }} / {{ $capacityToday }} مقعد</span>
      </div>
      <div class="card-body">
        @php $pct = $capacityToday > 0 ? min(100, round($seatsToday / $capacityToday * 100)) : 0; @endphp
        <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:800;margin-bottom:8px">
          <span class="muted">نسبة الإشغال</span><span>{{ $pct }}%</span>
        </div>
        <div class="progress"><span style="width:{{ $pct }}%"></span></div>

        <div style="margin-top:18px;display:flex;flex-direction:column;gap:8px">
          @forelse ($todayShowtimes->groupBy('movie_id')->take(6) as $rows)
            <div class="kv">
              <span>{{ $rows->first()->movie?->name ?? '—' }}</span>
              <b class="mono" style="font-size:11.5px">{{ $rows->pluck('start_time_short')->implode(' · ') }}</b>
            </div>
          @empty
            <div class="empty">لا توجد عروض مجدولة اليوم</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  <div class="grid grid-3">
    <div class="card" style="grid-column:span 2">
      <div class="card-head">
        <h2>أحدث الحجوزات</h2>
        <span class="spacer"></span>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.bookings.index') }}">عرض الكل</a>
      </div>
      <div class="table-wrap">
        <table class="data">
          <thead>
            <tr><th>المرجع</th><th>الفيلم</th><th>التاريخ</th><th>المبلغ</th><th>الدفع</th><th>الحضور</th></tr>
          </thead>
          <tbody>
            @forelse ($recentBookings as $booking)
              <tr>
                <td class="mono">{{ $booking->booking_ref }}</td>
                <td>{{ $booking->movie?->name }}</td>
                <td class="nowrap small">{{ $booking->show_date?->format('Y-m-d') }}</td>
                <td class="num">{{ number_format((float) $booking->price, 2) }}</td>
                <td>
                  <span class="badge {{ $booking->payment_status === 'paid' ? 'badge-green' : 'badge-amber' }}">
                    {{ $booking->payment_status === 'paid' ? 'مدفوع' : 'بانتظار الدفع' }}
                  </span>
                </td>
                <td>
                  <span class="badge {{ $booking->attendance_status === 'attended' ? 'badge-blue' : 'badge-gray' }}">
                    {{ $booking->attendance_status === 'attended' ? 'حضر' : 'لم يحضر' }}
                  </span>
                </td>
              </tr>
            @empty
              <tr><td colspan="6"><div class="empty">لا توجد حجوزات بعد</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <h2>دخل اليوم حسب المصدر</h2>
        <span class="spacer"></span>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.treasury.index') }}">الخزينة</a>
      </div>
      <div class="card-body">
        @php
          $sourceTotal = collect($incomeSources)->sum('today');
        @endphp
        @foreach ($incomeSources as $row)
          <div class="kv">
            <span>{{ $row['label'] }}</span>
            <b class="num">{{ number_format($row['today'], 2) }}</b>
          </div>
          <div class="progress" style="margin:2px 0 10px">
            <span style="width:{{ $sourceTotal > 0 ? round($row['today'] / $sourceTotal * 100) : 0 }}%"></span>
          </div>
        @endforeach
        <div class="kv" style="border-top:1px solid var(--line);margin-top:4px">
          <span>إجمالي دخل اليوم</span>
          <b class="num">{{ number_format($sourceTotal, 2) }}</b>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>إيرادات الأسبوع</h2></div>
      <div class="card-body">
        @php $max = max(1, $weekly->max('in')); @endphp
        <div style="display:flex;align-items:flex-end;gap:8px;height:150px">
          @foreach ($weekly as $day)
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:7px;height:100%;justify-content:flex-end">
              <div title="{{ number_format($day['in'], 2) }}" style="width:100%;border-radius:8px 8px 0 0;background:linear-gradient(180deg,#ff5a5f,#8b1115);height:{{ max(4, round($day['in'] / $max * 100)) }}%"></div>
              <span style="font-size:10.5px;color:#7d7d8c;font-weight:800">{{ $day['label'] }}</span>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <h2>آخر حركات الخزينة</h2>
      <span class="spacer"></span>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.treasury.index') }}">دفتر الخزينة</a>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>الاتجاه</th><th>البند</th><th>المرجع</th><th>المبلغ</th><th>المستخدم</th><th>التاريخ</th></tr></thead>
        <tbody>
          @forelse ($recentTransactions as $tx)
            <tr>
              <td>
                <span class="badge {{ $tx->direction === 'in' ? 'badge-green' : 'badge-red' }}">
                  {{ $tx->direction === 'in' ? 'داخل' : 'خارج' }}
                </span>
              </td>
              <td>{{ $tx->categoryLabel() }}</td>
              <td class="mono small">{{ $tx->reference ?: '—' }}</td>
              <td class="num" style="color:{{ $tx->direction === 'in' ? '#5ee2a0' : '#ff8b8f' }}">
                {{ $tx->direction === 'in' ? '+' : '−' }}{{ number_format((float) $tx->amount, 2) }}
              </td>
              <td class="small">{{ $tx->user?->name ?? 'النظام' }}</td>
              <td class="small nowrap">{{ $tx->occurred_on?->format('Y-m-d') }}</td>
            </tr>
          @empty
            <tr><td colspan="6"><div class="empty">لا توجد حركات بعد</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
