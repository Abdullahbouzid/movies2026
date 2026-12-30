@extends('admin.layout')

@section('title', 'الإعدادات')
@section('subtitle', 'العملة، رصيد افتتاح الخزينة، وإعدادات شاشة التلفاز')

@section('content')
  <div class="grid grid-3">
    <form class="card" style="grid-column:span 2" method="POST" action="{{ route('admin.settings.update') }}">
      @csrf @method('PUT')
      <div class="card-head"><h2>الإعدادات العامة</h2></div>
      <div class="card-body">
        <div class="field-row">
          <div class="field">
            <label>العملة <span class="req">*</span></label>
            <input type="text" name="currency" value="{{ old('currency', $currency) }}" required maxlength="10">
          </div>
          <div class="field">
            <label>رصيد افتتاح الخزينة <span class="req">*</span></label>
            <input type="number" step="0.01" min="0" name="treasury_opening_balance" value="{{ old('treasury_opening_balance', $openingBalance) }}" required>
            <span class="hint">الرصيد الافتراضي عند بداية التشغيل. الرصيد الحالي: {{ number_format($balance, 2) }}</span>
          </div>
        </div>
        <div class="field-row">
          <div class="field">
            <label>مدة عرض كل شريحة على التلفاز (ثانية)</label>
            <input type="number" name="tv_rotate_seconds" min="5" max="120" value="{{ old('tv_rotate_seconds', $tvRotate) }}" required>
          </div>
          <div class="field">
            <label>تحديث شاشة التلفاز (ثانية)</label>
            <input type="number" name="tv_refresh_seconds" min="15" max="600" value="{{ old('tv_refresh_seconds', $tvRefresh) }}" required>
          </div>
        </div>
        <button class="btn btn-primary" type="submit">حفظ الإعدادات</button>
      </div>
    </form>

    <div class="card">
      <div class="card-head"><h2>روابط سريعة</h2></div>
      <div class="card-body" style="display:flex;flex-direction:column;gap:9px">
        <a class="btn btn-ghost" href="{{ route('tv.index') }}" target="_blank">شاشة التلفاز (اليوم)</a>
        <a class="btn btn-ghost" href="{{ route('tv.index', ['day' => 1]) }}" target="_blank">شاشة التلفاز (الاثنين)</a>
        <a class="btn btn-ghost" href="{{ route('admin.guide') }}">دليل التشغيل الكامل</a>
        <a class="btn btn-ghost" href="{{ route('movies.index') }}" target="_blank">الموقع العام</a>
      </div>
    </div>
  </div>
@endsection
