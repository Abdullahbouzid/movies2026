@extends('admin.layout')

@section('title', 'الإعلانات')
@section('subtitle', 'إعلانات تظهر في صفحة الألعاب وعلى الشاشات')

@section('content')
  <div class="grid grid-3">
    <div class="card" style="grid-column:span 2">
      <div class="card-head"><h2>كل الإعلانات</h2></div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>العنوان</th><th>البطولة</th><th>الشارة</th><th>الحالة</th><th>النشر</th><th></th></tr></thead>
          <tbody>
            @forelse ($announcements as $announcement)
              <tr>
                <td><b>{{ $announcement->title }}</b><div class="small muted">{{ \Illuminate\Support\Str::limit($announcement->body, 70) }}</div></td>
                <td class="small">{{ $announcement->tournament?->name ?? 'عام' }}</td>
                <td class="small">{{ $announcement->badge ?: '—' }}</td>
                <td><span class="badge {{ $announcement->is_published ? 'badge-green' : 'badge-gray' }}">{{ $announcement->is_published ? 'منشور' : 'مسودة' }}</span></td>
                <td class="small nowrap">{{ $announcement->published_at?->format('Y-m-d') ?? '—' }}</td>
                <td>
                  <div class="actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.announcements.index', ['edit' => $announcement->id]) }}">تعديل</a>
                    <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" onsubmit="return confirm('حذف الإعلان؟')">
                      @csrf @method('DELETE')
                      <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="6"><div class="empty">لا توجد إعلانات</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pagination">{{ $announcements->links('pagination.cinema') }}</div>
    </div>

    <div class="card">
      <div class="card-head"><h2>{{ $editing ? 'تعديل إعلان' : 'إعلان جديد' }}</h2></div>
      <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.announcements.update', $editing) : route('admin.announcements.store') }}">
          @csrf
          @if ($editing) @method('PUT') @endif
          <div class="field">
            <label>البطولة (اختياري)</label>
            <select name="tournament_id">
              <option value="">عام</option>
              @foreach ($tournaments as $tournament)
                <option value="{{ $tournament->id }}" @selected((int) old('tournament_id', $editing?->tournament_id) === $tournament->id)>{{ $tournament->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field"><label>العنوان <span class="req">*</span></label><input type="text" name="title" value="{{ old('title', $editing?->title) }}" required maxlength="120"></div>
          <div class="field"><label>النص</label><textarea name="body" maxlength="2000">{{ old('body', $editing?->body) }}</textarea></div>
          <div class="field"><label>الشارة</label><input type="text" name="badge" value="{{ old('badge', $editing?->badge) }}" maxlength="40" placeholder="بطولة الأسبوع"></div>
          <label class="check" style="margin-bottom:14px"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $editing?->is_published ?? true))> منشور</label>
          <button class="btn btn-primary" type="submit" style="width:100%">{{ $editing ? 'حفظ' : 'نشر الإعلان' }}</button>
          @if ($editing)<a class="btn btn-ghost" href="{{ route('admin.announcements.index') }}" style="width:100%;margin-top:8px">إلغاء</a>@endif
        </form>
      </div>
    </div>
  </div>
@endsection
