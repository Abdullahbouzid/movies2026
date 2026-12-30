@extends('admin.layout')

@section('title', 'التصنيفات')
@section('subtitle', 'تصنيفات الأفلام المستخدمة في الفلترة على الموقع')

@section('content')
  <div class="grid grid-3">
    <div class="card" style="grid-column:span 2">
      <div class="card-head"><h2>كل التصنيفات</h2><span class="spacer"></span><span class="badge badge-gray">{{ $genres->count() }} تصنيف</span></div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>الاسم</th><th>عدد الأفلام</th><th></th></tr></thead>
          <tbody>
            @forelse ($genres as $genre)
              <tr>
                <td><b>{{ $genre->name }}</b></td>
                <td><span class="badge badge-blue">{{ $genre->movies_count }}</span></td>
                <td>
                  <div class="actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.genres.index', ['edit' => $genre->id]) }}">تعديل</a>
                    <form method="POST" action="{{ route('admin.genres.destroy', $genre) }}" onsubmit="return confirm('حذف التصنيف؟')">
                      @csrf @method('DELETE')
                      <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="3"><div class="empty">لا توجد تصنيفات — أضف أول تصنيف</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>{{ $editing ? 'تعديل تصنيف' : 'تصنيف جديد' }}</h2></div>
      <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.genres.update', $editing) : route('admin.genres.store') }}">
          @csrf
          @if ($editing) @method('PUT') @endif
          <div class="field">
            <label>اسم التصنيف <span class="req">*</span></label>
            <input type="text" name="name" value="{{ old('name', $editing?->name) }}" required maxlength="60" placeholder="أكشن، دراما، رعب...">
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%">{{ $editing ? 'حفظ التعديل' : 'إضافة التصنيف' }}</button>
          @if ($editing)
            <a class="btn btn-ghost" href="{{ route('admin.genres.index') }}" style="width:100%;margin-top:8px">إلغاء</a>
          @endif
        </form>
      </div>
    </div>
  </div>
@endsection
