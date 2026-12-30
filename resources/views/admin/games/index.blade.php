@extends('admin.layout')

@section('title', 'الألعاب')
@section('subtitle', 'ألعاب الصالة: التسعير حسب المدة وأوقات اللعب')

@section('content')
  <div class="card">
    <div class="card-head">
      <h2>كل الألعاب</h2>
      <span class="spacer"></span>
      <a class="btn btn-primary" href="{{ route('admin.games.create') }}">+ لعبة جديدة</a>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>اللعبة</th><th>التقييم</th><th>أسعار</th><th>أوقات</th><th>حجوزات</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
          @forelse ($games as $game)
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px">
                  <span style="width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:linear-gradient(135deg,{{ $game->colorFrom() }},{{ $game->colorTo() }})">{{ $game->icon ?: '🎮' }}</span>
                  <div><b>{{ $game->name }}</b><div class="small muted">{{ $game->meta }}</div></div>
                </div>
              </td>
              <td class="num">⭐ {{ number_format((float) $game->rating, 1) }}</td>
              <td class="num">{{ $game->prices_count }}</td>
              <td class="num">{{ $game->play_times_count }}</td>
              <td class="num">{{ $game->bookings_count }}</td>
              <td><span class="badge {{ $game->is_active ? 'badge-green' : 'badge-gray' }}">{{ $game->is_active ? 'مفعّلة' : 'مخفية' }}</span></td>
              <td>
                <div class="actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.games.edit', $game) }}">إدارة</a>
                  <form method="POST" action="{{ route('admin.games.toggle', $game) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $game->is_active ? 'إخفاء' : 'تفعيل' }}</button>
                  </form>
                  <form method="POST" action="{{ route('admin.games.destroy', $game) }}" onsubmit="return confirm('حذف اللعبة؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7"><div class="empty"><span class="big">🎮</span>لا توجد ألعاب</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
