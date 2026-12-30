@extends('admin.layout')

@section('title', 'مكتبة الفيديو')
@section('subtitle', 'كل ملفات الفيديو المرفوعة على القرص العام')

@section('content')
  <div class="grid grid-3">
    <div class="card stat"><div class="label">عدد الفيديوهات</div><div class="value">{{ $videos->total() }}</div></div>
    <div class="card stat blue"><div class="label">الحجم الإجمالي</div><div class="value">{{ number_format($totalSize / 1048576, 1) }} MB</div></div>
    <div class="card stat amber"><div class="label">التخزين</div><div class="value" style="font-size:18px">storage/app/public/movies</div><div class="hint">شغّل storage:link لنشر الملفات</div></div>
  </div>

  <div class="card">
    <div class="card-head">
      <h2>الفيديوهات</h2>
      <span class="spacer"></span>
      <form class="filters" method="GET">
        <div class="field">
          <select name="movie">
            <option value="">كل الأفلام</option>
            @foreach ($movies as $movie)
              <option value="{{ $movie->id }}" @selected((string) request('movie') === (string) $movie->id)>{{ $movie->name }}</option>
            @endforeach
          </select>
        </div>
        <button class="btn btn-ghost" type="submit">تصفية</button>
      </form>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>العنوان</th><th>الفيلم</th><th>النوع</th><th>الحجم</th><th>الحالة</th><th>الرابط</th><th></th></tr></thead>
        <tbody>
          @forelse ($videos as $video)
            <tr>
              <td><b>{{ $video->title }}</b></td>
              <td class="small">{{ $video->movie?->name ?? '—' }}</td>
              <td class="small">{{ $video->typeLabel() }}</td>
              <td class="num small">{{ $video->humanSize() }}</td>
              <td><span class="badge {{ $video->is_published ? 'badge-green' : 'badge-gray' }}">{{ $video->is_published ? 'منشور' : 'مخفي' }}</span></td>
              <td class="mono small" style="max-width:220px;overflow:hidden;text-overflow:ellipsis">{{ $video->path }}</td>
              <td>
                <div class="actions">
                  <a class="btn btn-ghost btn-sm" href="{{ $video->streamUrl() }}" target="_blank">تشغيل</a>
                  <form method="POST" action="{{ route('admin.videos.toggle', $video) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $video->is_published ? 'إخفاء' : 'نشر' }}</button>
                  </form>
                  <form method="POST" action="{{ route('admin.videos.destroy', $video) }}" onsubmit="return confirm('حذف الملف من القرص؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7"><div class="empty"><span class="big">🎞️</span>لا توجد فيديوهات — ارفعها من صفحة الفيلم</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="pagination">{{ $videos->links('pagination.cinema') }}</div>
  </div>
@endsection
