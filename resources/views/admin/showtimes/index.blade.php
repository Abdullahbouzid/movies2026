@extends('admin.layout')

@section('title', 'أوقات العرض')
@section('subtitle', 'جدول أسبوعي لكل فيلم — مع منع التعارض بين العروض')

@section('content')
  <div class="grid grid-2">
    <div class="card">
      <div class="card-head"><h2>إضافة عرض</h2></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.showtimes.store') }}">
          @csrf
          <div class="field">
            <label>الفيلم <span class="req">*</span></label>
            <select name="movie_id" required>
              @foreach ($movies as $movie)
                <option value="{{ $movie->id }}" @selected((string) old('movie_id', $selectedMovie) === (string) $movie->id)>{{ $movie->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field-row">
            <div class="field">
              <label>اليوم <span class="req">*</span></label>
              <select name="day_of_week" required>
                @foreach ($days as $index => $name)
                  <option value="{{ $index }}" @selected((string) old('day_of_week') === (string) $index)>{{ $name }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label>السعة <span class="req">*</span></label>
              <input type="number" name="capacity" min="1" max="1000" value="{{ old('capacity', 120) }}" required>
            </div>
          </div>
          <div class="field-row">
            <div class="field"><label>من <span class="req">*</span></label><input type="time" name="start_time" value="{{ old('start_time') }}" required></div>
            <div class="field"><label>إلى <span class="req">*</span></label><input type="time" name="end_time" value="{{ old('end_time') }}" required></div>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%">إضافة العرض</button>
        </form>

        <div class="card-head" style="padding:18px 0 10px;border:none"><h2 style="font-size:13px">نسخ جدول يوم إلى بقية الأيام</h2></div>
        <form class="inline-form" method="POST" action="{{ route('admin.showtimes.duplicate') }}">
          @csrf
          <div class="field">
            <label>اليوم المصدر</label>
            <select name="day_of_week" required>
              @foreach ($days as $index => $name)
                <option value="{{ $index }}">{{ $name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>الفيلم (اختياري)</label>
            <select name="movie_id">
              <option value="">كل الأفلام</option>
              @foreach ($movies as $movie)
                <option value="{{ $movie->id }}">{{ $movie->name }}</option>
              @endforeach
            </select>
          </div>
          <button class="btn btn-ghost" type="submit">نسخ</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <h2>الجدول</h2>
        <span class="spacer"></span>
        <form class="filters" method="GET">
          <div class="field">
            <select name="movie">
              <option value="">كل الأفلام</option>
              @foreach ($movies as $movie)
                <option value="{{ $movie->id }}" @selected((string) $selectedMovie === (string) $movie->id)>{{ $movie->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <select name="day">
              <option value="">كل الأيام</option>
              @foreach ($days as $index => $name)
                <option value="{{ $index }}" @selected((string) $selectedDay === (string) $index)>{{ $name }}</option>
              @endforeach
            </select>
          </div>
          <button class="btn btn-ghost" type="submit">تصفية</button>
        </form>
      </div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>اليوم</th><th>الفيلم</th><th>من</th><th>إلى</th><th>السعة</th><th></th></tr></thead>
          <tbody>
            @forelse ($showtimes as $showtime)
              <tr>
                <td class="small">{{ $days[$showtime->day_of_week] ?? $showtime->day_of_week }}</td>
                <td><b class="small">{{ $showtime->movie?->name }}</b></td>
                <td class="mono">{{ $showtime->start_time_short }}</td>
                <td class="mono">{{ $showtime->end_time_short }}</td>
                <td class="num">{{ $showtime->capacity }}</td>
                <td>
                  <form method="POST" action="{{ route('admin.showtimes.destroy', $showtime) }}" onsubmit="return confirm('حذف العرض؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6"><div class="empty">لا توجد أوقات عرض</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pagination">{{ $showtimes->links('pagination.cinema') }}</div>
    </div>
  </div>
@endsection
