@extends('admin.layout')

@section('title', 'البطولات')
@section('subtitle', 'إنشاء البطولات، تسجيل المشاركين، إجراء القرعة، وإدخال النتائج')

@section('content')
  <div class="card">
    <div class="card-head">
      <h2>كل البطولات</h2>
      <span class="spacer"></span>
      <a class="btn btn-primary" href="{{ route('admin.tournaments.create') }}">+ بطولة جديدة</a>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>البطولة</th><th>اللعبة</th><th>الشكل</th><th>المشاركون</th><th>المباريات</th><th>البداية</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
          @forelse ($tournaments as $tournament)
            <tr>
              <td><b>{{ $tournament->name }}</b></td>
              <td class="small">{{ $tournament->game?->name }}</td>
              <td class="small">{{ \App\Models\Tournament::FORMATS[$tournament->format] ?? $tournament->format }}</td>
              <td class="num">{{ $tournament->participants_count }}</td>
              <td class="num">{{ $tournament->matches_count }}</td>
              <td class="small nowrap">{{ $tournament->starts_on?->format('Y-m-d') ?? '—' }}</td>
              <td><span class="badge {{ $tournament->status === 'finished' ? 'badge-gray' : ($tournament->status === 'running' ? 'badge-green' : 'badge-blue') }}">{{ $statuses[$tournament->status] ?? $tournament->status }}</span></td>
              <td>
                <div class="actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.tournaments.edit', $tournament) }}">إدارة</a>
                  <form method="POST" action="{{ route('admin.tournaments.destroy', $tournament) }}" onsubmit="return confirm('حذف البطولة وكل بياناتها؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="8"><div class="empty"><span class="big">🏆</span>لا توجد بطولات</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
