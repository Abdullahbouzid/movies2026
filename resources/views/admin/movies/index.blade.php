@extends('admin.layout')

@section('title', 'الأفلام')
@section('subtitle', 'كتالوج الأفلام: البيانات، الباقات والأسعار، أوقات العرض، والفيديوهات')

@section('content')
  <div class="card">
    <div class="card-head">
      <h2>كل الأفلام</h2>
      <span class="spacer"></span>
      <form class="filters" method="GET">
        <div class="field"><input type="text" name="q" value="{{ request('q') }}" placeholder="بحث بالاسم"></div>
        <div class="field">
          <select name="status">
            <option value="">كل الحالات</option>
            @foreach ($statuses as $key => $text)
              <option value="{{ $key }}" @selected(request('status') === $key)>{{ $text }}</option>
            @endforeach
          </select>
        </div>
        <button class="btn btn-ghost" type="submit">بحث</button>
      </form>
      <a class="btn btn-primary" href="{{ route('admin.movies.create') }}">+ فيلم جديد</a>
    </div>

    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>الفيلم</th><th>التصنيف</th><th>المدة</th><th>التقييم</th><th>الحالة</th><th>عروض</th><th>فيديو</th><th>حجوزات</th><th></th></tr></thead>
        <tbody>
          @forelse ($movies as $movie)
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px">
                  <span style="width:34px;height:46px;border-radius:8px;flex:none;background:linear-gradient(160deg,{{ $movie->posterFrom() }},{{ $movie->posterTo() }});display:grid;place-items:center">{{ $movie->accent_icon }}</span>
                  <div><b>{{ $movie->name }}</b><div class="small muted">{{ $movie->age_rating }} · {{ $movie->release_date?->format('Y') ?? '—' }}</div></div>
                </div>
              </td>
              <td class="small">{{ $movie->genre?->name }}</td>
              <td class="num">{{ $movie->duration }} د</td>
              <td class="num">⭐ {{ number_format((float) $movie->rating, 1) }}</td>
              <td>
                <span class="badge {{ $movie->status === 'available' ? 'badge-green' : 'badge-amber' }}">
                  {{ $statuses[$movie->status] ?? $movie->status }}
                </span>
              </td>
              <td class="num">{{ $movie->showtimes_count }}</td>
              <td class="num">{{ $movie->videos_count }}</td>
              <td class="num">{{ $movie->bookings_count }}</td>
              <td>
                <div class="actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.movies.edit', $movie) }}">إدارة</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('movies.show', $movie) }}" target="_blank">معاينة</a>
                  <form method="POST" action="{{ route('admin.movies.destroy', $movie) }}" onsubmit="return confirm('حذف الفيلم وكل أوقات عرضه؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9"><div class="empty"><span class="big">🎬</span>لا توجد أفلام — ابدأ بإضافة فيلم جديد</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="pagination">{{ $movies->links('pagination.cinema') }}</div>
  </div>
@endsection
