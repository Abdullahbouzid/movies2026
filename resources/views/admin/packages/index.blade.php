@extends('admin.layout')

@section('title', 'الباقات والأسعار')
@section('subtitle', 'باقات التذاكر (عدد المقاعد + المميزات) ويُحدَّد سعر كل باقة لكل فيلم على حدة')

@section('content')
  <div class="grid grid-3">
    <div class="card" style="grid-column:span 2">
      <div class="card-head"><h2>الباقات</h2><span class="spacer"></span><span class="badge badge-gray">{{ $packages->count() }} باقة</span></div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>الباقة</th><th>المقاعد</th><th>المميزات</th><th>أفلام مرتبطة</th><th></th></tr></thead>
          <tbody>
            @forelse ($packages as $package)
              <tr>
                <td><b>{{ $package->name }}</b></td>
                <td><span class="badge badge-violet">{{ $package->seats_count }}</span></td>
                <td class="small muted">{{ $package->includes ?: '—' }}</td>
                <td class="num">{{ $package->movies_count }}</td>
                <td>
                  <div class="actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.packages.index', ['edit' => $package->id]) }}">تعديل</a>
                    <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('حذف الباقة؟')">
                      @csrf @method('DELETE')
                      <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="5"><div class="empty">لا توجد باقات</div></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>{{ $editing ? 'تعديل باقة' : 'باقة جديدة' }}</h2></div>
      <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.packages.update', $editing) : route('admin.packages.store') }}">
          @csrf
          @if ($editing) @method('PUT') @endif
          <div class="field">
            <label>اسم الباقة <span class="req">*</span></label>
            <input type="text" name="name" value="{{ old('name', $editing?->name) }}" required maxlength="80" placeholder="تذكرة عادية / VIP">
          </div>
          <div class="field">
            <label>عدد المقاعد <span class="req">*</span></label>
            <input type="number" name="seats_count" min="1" max="20" value="{{ old('seats_count', $editing?->seats_count ?? 1) }}" required>
          </div>
          <div class="field">
            <label>المميزات</label>
            <textarea name="includes" maxlength="500" placeholder="مقعد مريح، فشار، مشروب">{{ old('includes', $editing?->includes) }}</textarea>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%">{{ $editing ? 'حفظ التعديل' : 'إضافة الباقة' }}</button>
          @if ($editing)
            <a class="btn btn-ghost" href="{{ route('admin.packages.index') }}" style="width:100%;margin-top:8px">إلغاء</a>
          @endif
        </form>
        <div class="alert alert-info" style="margin-top:14px">سعر كل باقة يُحدَّد من صفحة الفيلم (تبويب الباقات والأسعار).</div>
      </div>
    </div>
  </div>
@endsection
