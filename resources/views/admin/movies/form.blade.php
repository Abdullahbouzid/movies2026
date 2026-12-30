@extends('admin.layout')

@section('title', $movie->exists ? 'إدارة: ' . $movie->name : 'فيلم جديد')
@section('subtitle', 'البيانات الأساسية + أسعار الباقات + الفيديوهات')

@section('content')
  <div class="grid grid-3">
    <form class="card" style="grid-column:span 2" method="POST" action="{{ $movie->exists ? route('admin.movies.update', $movie) : route('admin.movies.store') }}">
      @csrf
      @if ($movie->exists) @method('PUT') @endif

      <div class="card-head"><h2>بيانات الفيلم</h2></div>
      <div class="card-body">
        <div class="field-row">
          <div class="field">
            <label>اسم الفيلم <span class="req">*</span></label>
            <input type="text" name="name" value="{{ old('name', $movie->name) }}" required maxlength="120">
          </div>
          <div class="field">
            <label>التصنيف <span class="req">*</span></label>
            <select name="genre_id" required>
              @foreach ($genres as $genre)
                <option value="{{ $genre->id }}" @selected((int) old('genre_id', $movie->genre_id) === $genre->id)>{{ $genre->name }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label>المدة (دقيقة) <span class="req">*</span></label>
            <input type="number" name="duration" min="1" max="600" value="{{ old('duration', $movie->duration) }}" required>
          </div>
          <div class="field">
            <label>التصنيف العمري</label>
            <input type="text" name="age_rating" maxlength="10" value="{{ old('age_rating', $movie->age_rating) }}" placeholder="+12">
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label>التقييم (0-10)</label>
            <input type="number" step="0.1" min="0" max="10" name="rating" value="{{ old('rating', $movie->rating) }}">
          </div>
          <div class="field">
            <label>عدد المقيّمين</label>
            <input type="number" min="0" name="ratings_count" value="{{ old('ratings_count', $movie->ratings_count) }}">
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label>الحالة <span class="req">*</span></label>
            <select name="status" required>
              <option value="available" @selected(old('status', $movie->status) === 'available')>معروض الآن</option>
              <option value="coming_soon" @selected(old('status', $movie->status) === 'coming_soon')>قريبًا</option>
            </select>
          </div>
          <div class="field">
            <label>شارة (اختياري)</label>
            <input type="text" name="badge" maxlength="30" value="{{ old('badge', $movie->badge) }}" placeholder="جديد / الأكثر مبيعًا">
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label>تاريخ الإصدار</label>
            <input type="date" name="release_date" value="{{ old('release_date', $movie->release_date?->format('Y-m-d')) }}">
          </div>
          <div class="field">
            <label>أيقونة البوستر</label>
            <input type="text" name="accent_icon" maxlength="16" value="{{ old('accent_icon', $movie->accent_icon) }}" placeholder="🎬">
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label>لون البوستر (من)</label>
            <input type="text" name="poster_from" maxlength="9" value="{{ old('poster_from', $movie->poster_from) }}" placeholder="#1e3a8a" dir="ltr">
          </div>
          <div class="field">
            <label>لون البوستر (إلى)</label>
            <input type="text" name="poster_to" maxlength="9" value="{{ old('poster_to', $movie->poster_to) }}" placeholder="#0f172a" dir="ltr">
          </div>
        </div>

        <div class="field">
          <label>رابط صورة البوستر (اختياري)</label>
          <input type="text" name="image" maxlength="255" value="{{ old('image', $movie->image) }}" dir="ltr" placeholder="movies/poster.jpg">
        </div>

        <div class="field">
          <label>القصة</label>
          <textarea name="description" maxlength="2000">{{ old('description', $movie->description) }}</textarea>
        </div>


        <div class="card-head" style="border-top:1px solid var(--line);border-bottom:none;margin-top:8px"><h2>أسعار الباقات</h2></div>
        <div class="card-body" style="padding-top:0">
          @foreach ($packages as $package)
            <div class="kv">
              <span>{{ $package->name }} ({{ $package->seats_count }} مقعد)</span>
              <input type="number" step="0.01" min="0" name="prices[{{ $package->id }}]" value="{{ $prices[$package->id] ?? '' }}" placeholder="غير متاح" class="price-input" dir="ltr">
            </div>
          @endforeach
          <div class="small muted" style="margin-top:10px">اترك الحقل فارغًا لجعل الباقة غير متاحة لهذا الفيلم.</div>
        </div>

        <button class="btn btn-primary" type="submit">{{ $movie->exists ? 'حفظ التعديلات' : 'إنشاء الفيلم' }}</button>
      </div>
    </form>

    <div style="display:flex;flex-direction:column;gap:16px">
      <div class="card">
        <div class="card-head"><h2>أوقات العرض</h2></div>
        <div class="card-body">
          @if ($movie->exists)
            <div class="small muted" style="margin-bottom:10px">{{ $movie->showtimes->count() }} عرض مجدول</div>
            <a class="btn btn-ghost" style="width:100%" href="{{ route('admin.showtimes.index', ['movie' => $movie->id]) }}">إدارة أوقات العرض</a>
          @else
            <div class="empty">أنشئ الفيلم أولًا ثم أضف أوقات العرض</div>
          @endif
        </div>
      </div>
    </div>
  </div>

  @if ($movie->exists)
    <div class="card">
      <div class="card-head"><h2>فيديوهات الفيلم</h2><span class="spacer"></span><span class="badge badge-gray">{{ $movie->videos->count() }} ملف</span></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.movies.videos.store', $movie) }}" enctype="multipart/form-data">
          @csrf
          <div class="field-row">
            <div class="field">
              <label>عنوان الفيديو <span class="req">*</span></label>
              <input type="text" name="title" required maxlength="120" placeholder="الإعلان الرسمي">
            </div>
            <div class="field">
              <label>النوع <span class="req">*</span></label>
              <select name="type" required>
                <option value="trailer">إعلان (Trailer)</option>
                <option value="teaser">تشويق (Teaser)</option>
                <option value="feature">الفيلم الكامل</option>
              </select>
            </div>
          </div>
          <div class="field-row">
            <div class="field">
              <label>ملف الفيديو <span class="req">*</span></label>
              <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" required>
              <span class="hint">MP4 / WebM / MOV — الحد الأقصى 1 جيجابايت.</span>
            </div>
            <div class="field">
              <label>المدة بالثواني (اختياري)</label>
              <input type="number" name="duration_seconds" min="1" max="86400" placeholder="120">
            </div>
          </div>
          <label class="check" style="margin-bottom:12px"><input type="checkbox" name="is_published" value="1" checked> منشور على الموقع</label>
          <button class="btn btn-primary" type="submit">رفع الفيديو</button>
        </form>

        <div class="table-wrap" style="margin-top:16px">
          <table class="data">
            <thead><tr><th>العنوان</th><th>النوع</th><th>الحجم</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
              @forelse ($movie->videos as $video)
                <tr>
                  <td><b>{{ $video->title }}</b></td>
                  <td class="small">{{ $video->typeLabel() }}</td>
                  <td class="num small">{{ $video->humanSize() }}</td>
                  <td>
                    <span class="badge {{ $video->is_published ? 'badge-green' : 'badge-gray' }}">{{ $video->is_published ? 'منشور' : 'مخفي' }}</span>
                  </td>
                  <td>
                    <div class="actions">
                      <a class="btn btn-ghost btn-sm" href="{{ $video->streamUrl() }}" target="_blank">تشغيل</a>
                      <form method="POST" action="{{ route('admin.movies.videos.destroy', [$movie, $video]) }}" onsubmit="return confirm('حذف الفيديو من القرص؟')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5"><div class="empty">لا توجد فيديوهات — ارفع إعلان الفيلم</div></td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif
@endsection
