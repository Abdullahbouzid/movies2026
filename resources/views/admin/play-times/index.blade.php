@extends('admin.layout')

@section('title', 'أوقات اللعب')
@section('subtitle', 'جدول توفر الألعاب خلال الأسبوع')

@section('content')
  <div class="grid grid-2">
    <div class="card">
      <div class="card-head"><h2>إضافة وقت</h2></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.play-times.store') }}">
          @csrf
          <div class="field">
            <label>اللعبة <span class="req">*</span></label>
            <select name="game_id" required>
              @foreach ($games as $game)
                <option value="{{ $game->id }}" @selected((string) old('game_id', $selectedGame) === (string) $game->id)>{{ $game->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>اليوم <span class="req">*</span></label>
            <select name="day_of_week" required>
              @foreach ($days as $index => $name)
                <option value="{{ $index }}">{{ $name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field-row">
            <div class="field"><label>من <span class="req">*</span></label><input type="time" name="start_time" required></div>
            <div class="field"><label>إلى <span class="req">*</span></label><input type="time" name="end_time" required></div>
          </div>
          <label class="check" style="margin-bottom:14px"><input type="checkbox" name="is_active" value="1" checked> مفعّل</label>
          <button class="btn btn-primary" type="submit" style="width:100%">إضافة</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <h2>الجدول</h2>
        <span class="spacer"></span>
        <form class="filters" method="GET">
          <div class="field">
            <select name="game">
              <option value="">كل الألعاب</option>
              @foreach ($games as $game)
                <option value="{{ $game->id }}" @selected((string) $selectedGame === (string) $game->id)>{{ $game->name }}</option>
              @endforeach
            </select>
          </div>
          <button class="btn btn-ghost" type="submit">تصفية</button>
        </form>
      </div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>اللعبة</th><th>اليوم</th><th>من</th><th>إلى</th><th>الحالة</th><th></th></tr></thead>
          <tbody>
            @forelse ($playTimes as $playTime)
              <tr>
                <td class="small"><b>{{ $playTime->game?->name }}</b></td>
                <td class="small">{{ $days[$playTime->day_of_week] ?? $playTime->day_of_week }}</td>
                <td class="mono">{{ substr((string) $playTime->start_time, 0, 5) }}</td>
                <td class="mono">{{ substr((string) $playTime->end_time, 0, 5) }}</td>
                <td><span class="badge {{ $playTime->is_active ? 'badge-green' : 'badge-gray' }}">{{ $playTime->is_active ? 'مفعّل' : 'موقوف' }}</span></td>
                <td>
                  <form method="POST" action="{{ route('admin.play-times.destroy', $playTime) }}" onsubmit="return confirm('حذف الوقت؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6"><div class="empty">لا توجد أوقات</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pagination">{{ $playTimes->links('pagination.cinema') }}</div>
    </div>
  </div>
@endsection
