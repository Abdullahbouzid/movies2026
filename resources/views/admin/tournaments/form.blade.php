@extends('admin.layout')

@section('title', $tournament->exists ? 'إدارة: ' . $tournament->name : 'بطولة جديدة')

@section('content')
  <div class="grid grid-2">
    <form class="card" method="POST" action="{{ $tournament->exists ? route('admin.tournaments.update', $tournament) : route('admin.tournaments.store') }}">
      @csrf
      @if ($tournament->exists) @method('PUT') @endif
      <div class="card-head"><h2>بيانات البطولة</h2></div>
      <div class="card-body">
        <div class="field"><label>الاسم <span class="req">*</span></label><input type="text" name="name" value="{{ old('name', $tournament->name) }}" required maxlength="120"></div>
        <div class="field">
          <label>اللعبة <span class="req">*</span></label>
          <select name="game_id" required>
            @foreach ($games as $game)
              <option value="{{ $game->id }}" @selected((int) old('game_id', $tournament->game_id) === $game->id)>{{ $game->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-row">
          <div class="field">
            <label>الشكل</label>
            <select name="format">
              @foreach ($formats as $key => $text)
                <option value="{{ $key }}" @selected(old('format', $tournament->format) === $key)>{{ $text }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>الحالة</label>
            <select name="status">
              @foreach ($statuses as $key => $text)
                <option value="{{ $key }}" @selected(old('status', $tournament->status) === $key)>{{ $text }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="field-row">
          <div class="field"><label>تاريخ البداية</label><input type="date" name="starts_on" value="{{ old('starts_on', $tournament->starts_on?->format('Y-m-d')) }}"></div>
          <div class="field"><label>وقت البداية</label><input type="time" name="starts_at" value="{{ old('starts_at', $tournament->starts_at ? substr((string) $tournament->starts_at, 0, 5) : '') }}"></div>
        </div>
        <div class="field-row">
          <div class="field"><label>رسم الاشتراك</label><input type="number" step="0.01" min="0" name="entry_fee" value="{{ old('entry_fee', $tournament->entry_fee) }}"></div>
          <div class="field"><label>الجائزة</label><input type="number" step="0.01" min="0" name="prize" value="{{ old('prize', $tournament->prize) }}"></div>
        </div>
        <div class="field"><label>الوصف</label><textarea name="description" maxlength="1000">{{ old('description', $tournament->description) }}</textarea></div>
        <button class="btn btn-primary" type="submit">{{ $tournament->exists ? 'حفظ' : 'إنشاء البطولة' }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.tournaments.index') }}">رجوع</a>
      </div>
    </form>

    @if ($tournament->exists)
      <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card">
          <div class="card-head">
            <h2>المشاركون</h2>
            <span class="spacer"></span>
            <span class="badge badge-gray">{{ $tournament->participants->count() }}</span>
            <form method="POST" action="{{ route('admin.tournaments.draw', $tournament) }}" onsubmit="return confirm('إجراء القرعة؟ سيُعاد بناء جدول المباريات')">
              @csrf
              <button class="btn btn-primary btn-sm" type="submit">إجراء القرعة</button>
            </form>
          </div>
          <div class="card-body">
            <form class="inline-form" method="POST" action="{{ route('admin.tournaments.participants.store', $tournament) }}">
              @csrf
              <div class="field" style="flex:1"><label>اسم المشارك</label><input type="text" name="name" required maxlength="100"></div>
              <div class="field"><label>الهاتف</label><input type="text" name="phone" maxlength="30" dir="ltr"></div>
              <button class="btn btn-ghost" type="submit">إضافة</button>
            </form>
            <div style="margin-top:14px">
              @forelse ($tournament->participants as $participant)
                <div class="kv">
                  <span>{{ $participant->seed ? '#' . $participant->seed . ' · ' : '' }}{{ $participant->name }}</span>
                  <span style="display:flex;gap:8px;align-items:center">
                    <span class="mono small muted">{{ $participant->phone }}</span>
                    <form method="POST" action="{{ route('admin.tournaments.participants.destroy', [$tournament, $participant]) }}">
                      @csrf @method('DELETE')
                      <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                    </form>
                  </span>
                </div>
              @empty
                <div class="empty">لم يُسجَّل أي مشارك بعد</div>
              @endforelse
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-head"><h2>المباريات</h2><span class="spacer"></span><span class="badge badge-gray">{{ $tournament->matches->count() }}</span></div>
          <div class="card-body">
            @forelse ($tournament->matches->groupBy('round') as $round => $matches)
              <div class="small muted" style="margin:12px 0 8px;font-weight:800">{{ $matches->first()->round_label }}</div>
              @foreach ($matches as $match)
                <div class="match">
                  <div class="side {{ $match->winner_id === $match->player_one_id ? 'win' : '' }}">{{ $match->playerOne?->name ?? '—' }}</div>
                  <div class="score">{{ $match->score_one ?? '-' }} : {{ $match->score_two ?? '-' }}</div>
                  <div class="side {{ $match->winner_id === $match->player_two_id ? 'win' : '' }}">{{ $match->playerTwo?->name ?? '—' }}</div>
                </div>
                <form class="inline-form" method="POST" action="{{ route('admin.tournaments.score', [$tournament, $match]) }}" style="margin-bottom:14px">
                  @csrf
                  <div class="field"><label>نتيجة 1</label><input type="number" name="score_one" min="0" value="{{ $match->score_one }}" style="width:80px"></div>
                  <div class="field"><label>نتيجة 2</label><input type="number" name="score_two" min="0" value="{{ $match->score_two }}" style="width:80px"></div>
                  <div class="field">
                    <label>الفائز</label>
                    <select name="winner_id">
                      <option value="">تلقائي حسب النتيجة</option>
                      @if ($match->playerOne)<option value="{{ $match->playerOne->id }}" @selected($match->winner_id === $match->playerOne->id)>{{ $match->playerOne->name }}</option>@endif
                      @if ($match->playerTwo)<option value="{{ $match->playerTwo->id }}" @selected($match->winner_id === $match->playerTwo->id)>{{ $match->playerTwo->name }}</option>@endif
                    </select>
                  </div>
                  <button class="btn btn-ghost" type="submit">حفظ</button>
                </form>
              @endforeach
            @empty
              <div class="empty">لم تُجرَ القرعة بعد — أضف المشاركين ثم اضغط «إجراء القرعة»</div>
            @endforelse
          </div>
        </div>
      </div>
    @else
      <div class="card"><div class="card-body"><div class="empty">بعد إنشاء البطولة ستظهر هنا إدارة المشاركين والقرعة والنتائج.</div></div></div>
    @endif
  </div>
@endsection
