@extends('admin.layout')

@section('title', 'الإغلاق اليومي للخزينة')
@section('subtitle', 'جرد نهاية اليوم: رصيد الافتتاح + التحصيلات − المصروفات = الرصيد المتوقع')

@section('content')
  <div class="grid grid-2">
    <div class="card">
      <div class="card-head">
        <h2>ملخص يوم {{ $date }}</h2>
        <span class="spacer"></span>
        <form class="filters" method="GET">
          <div class="field"><input type="date" name="date" value="{{ $date }}"></div>
          <button class="btn btn-ghost" type="submit">عرض</button>
        </form>
      </div>
      <div class="card-body">
        <div class="kv"><span>رصيد الافتتاح</span><b>{{ number_format($summary['opening'], 2) }} {{ $currency }}</b></div>
        <div class="kv"><span>إجمالي الداخل</span><b style="color:#5ee2a0">+{{ number_format($summary['in'], 2) }}</b></div>
        <div class="kv"><span>إجمالي الخارج</span><b style="color:#ff8b8f">−{{ number_format($summary['out'], 2) }}</b></div>
        <div class="kv"><span>الرصيد المتوقع</span><b style="font-size:17px">{{ number_format($summary['closing'], 2) }} {{ $currency }}</b></div>
        <div class="kv"><span>عدد الحركات</span><b>{{ $summary['count'] }}</b></div>

        <form method="POST" action="{{ route('admin.treasury.close') }}" style="margin-top:18px">
          @csrf
          <input type="hidden" name="closing_date" value="{{ $date }}">
          <div class="field">
            <label>النقد المعدود فعليًا (اختياري)</label>
            <input type="number" step="0.01" min="0" name="counted_cash" placeholder="اتركه فارغًا إن لم يتم الجرد">
          </div>
          <div class="field">
            <label>ملاحظات</label>
            <input type="text" name="notes" maxlength="255" placeholder="أي فرق أو ملاحظة على اليوم">
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%">إغلاق اليوم واعتماده</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>حركات اليوم</h2></div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>البند</th><th>البيان</th><th>المبلغ</th><th>بواسطة</th></tr></thead>
          <tbody>
            @forelse ($dayTransactions as $tx)
              <tr>
                <td class="small">{{ $tx->categoryLabel() }}</td>
                <td class="small">{{ $tx->description ?: $tx->reference }}</td>
                <td class="num" style="color:{{ $tx->direction === 'in' ? '#5ee2a0' : '#ff8b8f' }}">
                  {{ $tx->direction === 'in' ? '+' : '−' }}{{ number_format((float) $tx->amount, 2) }}
                </td>
                <td class="small">{{ $tx->user?->name ?? 'النظام' }}</td>
              </tr>
            @empty
              <tr><td colspan="4"><div class="empty">لا حركات في هذا اليوم</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>سجل الإغلاقات السابقة</h2></div>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>التاريخ</th><th>الافتتاح</th><th>داخل</th><th>خارج</th><th>الرصيد</th><th>النقد المعدود</th><th>الفرق</th><th>بواسطة</th><th>ملاحظات</th></tr></thead>
        <tbody>
          @forelse ($closings as $closing)
            <tr>
              <td class="small nowrap">{{ $closing->closing_date?->format('Y-m-d') }}</td>
              <td class="num">{{ number_format((float) $closing->opening_balance, 2) }}</td>
              <td class="num" style="color:#5ee2a0">{{ number_format((float) $closing->total_in, 2) }}</td>
              <td class="num" style="color:#ff8b8f">{{ number_format((float) $closing->total_out, 2) }}</td>
              <td class="num">{{ number_format((float) $closing->closing_balance, 2) }}</td>
              <td class="num">{{ $closing->counted_cash !== null ? number_format((float) $closing->counted_cash, 2) : '—' }}</td>
              <td>
                <span class="badge {{ (float) $closing->difference === 0.0 ? 'badge-green' : 'badge-red' }}">
                  {{ number_format((float) $closing->difference, 2) }}
                </span>
              </td>
              <td class="small">{{ $closing->closedBy?->name ?? '—' }}</td>
              <td class="small">{{ $closing->notes ?: '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="9"><div class="empty">لم يتم إغلاق أي يوم بعد</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
