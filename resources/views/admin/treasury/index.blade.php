@extends('admin.layout')

@section('title', 'الخزينة الرئيسية')
@section('subtitle', 'دفتر حركة النقد: كل دفعة حجز تُقيَّد هنا، وكل مصروف أو سحب يخصم من الرصيد')

@section('content')
  <div class="grid grid-4">
    <div class="card stat green">
      <div class="label">الرصيد الحالي</div>
      <div class="value">{{ number_format($balance, 2) }}</div>
      <div class="hint">يشمل رصيد الافتتاح {{ number_format($opening, 2) }}</div>
    </div>
    <div class="card stat">
      <div class="label">حركة اليوم — داخل</div>
      <div class="value">{{ number_format($todayIn, 2) }}</div>
      <div class="hint">تحصيلات اليوم</div>
    </div>
    <div class="card stat amber">
      <div class="label">حركة اليوم — خارج</div>
      <div class="value">{{ number_format($todayOut, 2) }}</div>
      <div class="hint">مصروفات وسحوبات</div>
    </div>
    <div class="card stat blue">
      <div class="label">صافي الفترة</div>
      <div class="value">{{ number_format($rangeIn - $rangeOut, 2) }}</div>
      <div class="hint">{{ $from }} ← {{ $to }}</div>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <h2>دخل الخزينة حسب المصدر</h2>
      <span class="badge badge-gray">{{ $from }} ← {{ $to }}</span>
      <span class="spacer"></span>
      <span class="small muted">إجمالي الفترة: <b class="num">{{ number_format(collect($sources)->sum('period'), 2) }}</b></span>
    </div>
    <div class="card-body">
      <div class="grid grid-4">
        @foreach ($sources as $row)
          <div class="card stat {{ ['green','blue','violet','amber'][$loop->index % 4] }}" style="box-shadow:none">
            <span class="label">{{ $row['label'] }}</span>
            <span class="value num">{{ number_format($row['period'], 2) }}</span>
            <span class="hint">اليوم: <b class="num">{{ number_format($row['today'], 2) }}</b> · {{ $row['count'] }} دفعة</span>
            <div class="progress" style="margin-top:8px"><span style="width:{{ $row['share'] }}%"></span></div>
            <span class="hint">{{ $row['share'] }}% من الدخل</span>
          </div>
        @endforeach
      </div>
      <div class="alert alert-info" style="margin-top:14px">
        كل دفعة تُقبل من شاشة الفحص تُقيَّد تلقائيًا تحت مصدرها (تذكرة أفلام / لعبة / نادي / مقهى)،
        فهذا الجدول هو تفصيل دخل الخزينة حسب النشاط.
      </div>
    </div>
  </div>

  <div class="grid grid-3">
    <div class="card" style="grid-column:span 2">
      <div class="card-head">
        <h2>دفتر الحركات</h2>
        <span class="spacer"></span>
        <form class="filters" method="GET">
          <div class="field"><input type="date" name="from" value="{{ $from }}"></div>
          <div class="field"><input type="date" name="to" value="{{ $to }}"></div>
          <div class="field">
            <select name="direction">
              <option value="">الكل</option>
              <option value="in" @selected(request('direction') === 'in')>داخل</option>
              <option value="out" @selected(request('direction') === 'out')>خارج</option>
            </select>
          </div>
          <div class="field">
            <select name="category">
              <option value="">كل البنود</option>
              @foreach ($categories as $key => $text)
                <option value="{{ $key }}" @selected(request('category') === $key)>{{ $text }}</option>
              @endforeach
            </select>
          </div>
          <button class="btn btn-ghost" type="submit">تطبيق</button>
        </form>
      </div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>التاريخ</th><th>الاتجاه</th><th>البند</th><th>البيان</th><th>المرجع</th><th>المبلغ</th><th>بواسطة</th></tr></thead>
          <tbody>
            @forelse ($transactions as $tx)
              <tr>
                <td class="small nowrap">{{ $tx->occurred_on?->format('Y-m-d') }}</td>
                <td><span class="badge {{ $tx->direction === 'in' ? 'badge-green' : 'badge-red' }}">{{ $tx->direction === 'in' ? 'داخل' : 'خارج' }}</span></td>
                <td class="small">{{ $tx->categoryLabel() }}</td>
                <td class="small">{{ $tx->description ?: '—' }}</td>
                <td class="mono small">{{ $tx->reference ?: '—' }}</td>
                <td class="num" style="color:{{ $tx->direction === 'in' ? '#5ee2a0' : '#ff8b8f' }}">
                  {{ $tx->direction === 'in' ? '+' : '−' }}{{ number_format((float) $tx->amount, 2) }}
                </td>
                <td class="small">{{ $tx->user?->name ?? 'النظام' }}</td>
              </tr>
            @empty
              <tr><td colspan="7"><div class="empty"><span class="big">🧾</span>لا توجد حركات في هذه الفترة</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pagination">{{ $transactions->links('pagination.cinema') }}</div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px">
      <div class="card">
        <div class="card-head"><h2>تسجيل مصروف / سحب</h2></div>
        <div class="card-body">
          <form method="POST" action="{{ route('admin.treasury.out') }}">
            @csrf
            <div class="field">
              <label>المبلغ <span class="req">*</span></label>
              <input type="number" step="0.01" min="0.01" name="amount" required>
            </div>
            <div class="field">
              <label>البند <span class="req">*</span></label>
              <select name="category" required>
                <option value="expense">مصروف تشغيلي</option>
                <option value="withdrawal">سحب / توريد للبنك</option>
                <option value="adjustment">تسوية</option>
              </select>
            </div>
            <div class="field">
              <label>البيان <span class="req">*</span></label>
              <input type="text" name="description" maxlength="255" required placeholder="مثال: صيانة جهاز عرض">
            </div>
            <div class="field">
              <label>التاريخ</label>
              <input type="date" name="occurred_on" value="{{ now()->toDateString() }}">
            </div>
            <button class="btn btn-primary" type="submit" style="width:100%">خصم من الخزينة</button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h2>الإيرادات حسب البند</h2></div>
        <div class="card-body">
          @forelse ($byCategory as $category => $total)
            @php $max = max(1, $byCategory->max()); @endphp
            <div style="margin-bottom:12px">
              <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:800;margin-bottom:5px">
                <span>{{ $categories[$category] ?? $category }}</span><span>{{ number_format($total, 2) }}</span>
              </div>
              <div class="progress"><span style="width:{{ round($total / $max * 100) }}%"></span></div>
            </div>
          @empty
            <div class="empty">لا إيرادات في الفترة المحددة</div>
          @endforelse
          <a class="btn btn-ghost" href="{{ route('admin.treasury.closing') }}" style="width:100%;margin-top:6px">الانتقال إلى الإغلاق اليومي</a>
        </div>
      </div>
    </div>
  </div>
@endsection
