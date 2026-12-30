@extends('admin.layout')

@section('title', $game->exists ? 'إدارة: ' . $game->name : 'لعبة جديدة')

@section('content')
  <form class="card" method="POST" action="{{ $game->exists ? route('admin.games.update', $game) : route('admin.games.store') }}">
    @csrf
    @if ($game->exists) @method('PUT') @endif
    <div class="card-head"><h2>بيانات اللعبة</h2></div>
    <div class="card-body">
      <div class="field-row">
        <div class="field"><label>الاسم <span class="req">*</span></label><input type="text" name="name" value="{{ old('name', $game->name) }}" required maxlength="80"></div>
        <div class="field"><label>وصف قصير</label><input type="text" name="meta" value="{{ old('meta', $game->meta) }}" maxlength="120" placeholder="بلايستيشن 5 · 4 أذرع"></div>
      </div>
      <div class="field-row">
        <div class="field"><label>أيقونة</label><input type="text" name="icon" value="{{ old('icon', $game->icon) }}" maxlength="16" placeholder="🎮"></div>
        <div class="field"><label>شارة</label><input type="text" name="badge" value="{{ old('badge', $game->badge) }}" maxlength="20" placeholder="جديد"></div>
      </div>
      <div class="field-row">
        <div class="field"><label>لون (من)</label><input type="text" name="color_from" value="{{ old('color_from', $game->color_from) }}" maxlength="9" dir="ltr" placeholder="#1e3a8a"></div>
        <div class="field"><label>لون (إلى)</label><input type="text" name="color_to" value="{{ old('color_to', $game->color_to) }}" maxlength="9" dir="ltr" placeholder="#0f172a"></div>
      </div>
      <div class="field-row">
        <div class="field"><label>التقييم</label><input type="number" step="0.1" min="0" max="10" name="rating" value="{{ old('rating', $game->rating) }}"></div>
        <div class="field"><label>عدد المقيّمين</label><input type="number" min="0" name="ratings_count" value="{{ old('ratings_count', $game->ratings_count) }}"></div>
      </div>
      <div class="field"><label>الوصف</label><textarea name="description" maxlength="1000">{{ old('description', $game->description) }}</textarea></div>
      <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $game->is_active))> اللعبة مفعّلة على الموقع</label>
    </div>

    <div class="card-head"><h2>التسعير حسب المدة</h2></div>
    <div class="card-body">
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>الوصف</th><th>الدقائق</th><th>السعر</th><th>افتراضي</th></tr></thead>
          <tbody>
            @php $prices = old('prices', $game->prices?->map(fn ($p) => ['label' => $p->label, 'minutes' => $p->minutes, 'price' => $p->price, 'is_default' => $p->is_default])->all() ?? []); @endphp
            @for ($i = 0; $i < max(4, count($prices)); $i++)
              <tr>
                <td><input type="text" name="prices[{{ $i }}][label]" value="{{ $prices[$i]['label'] ?? '' }}" placeholder="30 دقيقة" maxlength="40"></td>
                <td><input type="number" name="prices[{{ $i }}][minutes]" value="{{ $prices[$i]['minutes'] ?? '' }}" min="1" max="600"></td>
                <td><input type="number" step="0.01" name="prices[{{ $i }}][price]" value="{{ $prices[$i]['price'] ?? '' }}" min="0"></td>
                <td style="text-align:center"><input type="radio" name="prices[{{ $i }}][is_default]" value="1" @checked(!empty($prices[$i]['is_default']))></td>
              </tr>
            @endfor
          </tbody>
        </table>
      </div>
      <div class="small muted" style="margin-top:8px">اترك الصفوف الفارغة — تُحفظ الصفوف المكتملة فقط. أول صف يصبح افتراضيًا تلقائيًا.</div>
    </div>

    <div class="card-head"><h2>أوقات اللعب</h2></div>
    <div class="card-body">
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>اليوم</th><th>من</th><th>إلى</th><th>مفعّل</th></tr></thead>
          <tbody>
            @php $times = old('play_times', $game->playTimes?->map(fn ($t) => ['day_of_week' => $t->day_of_week, 'start_time' => substr((string) $t->start_time, 0, 5), 'end_time' => substr((string) $t->end_time, 0, 5), 'is_active' => $t->is_active])->all() ?? []); @endphp
            @for ($i = 0; $i < max(4, count($times)); $i++)
              <tr>
                <td>
                  <select name="play_times[{{ $i }}][day_of_week]">
                    @foreach ($days as $index => $name)
                      <option value="{{ $index }}" @selected((string) ($times[$i]['day_of_week'] ?? 0) === (string) $index)>{{ $name }}</option>
                    @endforeach
                  </select>
                </td>
                <td><input type="time" name="play_times[{{ $i }}][start_time]" value="{{ $times[$i]['start_time'] ?? '' }}"></td>
                <td><input type="time" name="play_times[{{ $i }}][end_time]" value="{{ $times[$i]['end_time'] ?? '' }}"></td>
                <td style="text-align:center"><input type="checkbox" name="play_times[{{ $i }}][is_active]" value="1" @checked($times[$i]['is_active'] ?? true)></td>
              </tr>
            @endfor
          </tbody>
        </table>
      </div>
    </div>

    <div class="card-body" style="border-top:1px solid var(--line)">
      <button class="btn btn-primary" type="submit">{{ $game->exists ? 'حفظ التعديلات' : 'إنشاء اللعبة' }}</button>
      <a class="btn btn-ghost" href="{{ route('admin.games.index') }}">رجوع</a>
    </div>
  </form>
@endsection
