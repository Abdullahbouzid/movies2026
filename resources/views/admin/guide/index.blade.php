@extends('admin.layout')

@section('title', 'دليل التشغيل')
@section('subtitle', 'سيناريو العمل خطوة بخطوة لكل وحدة في النظام')

@section('content')
  <div class="card">
    <div class="card-body guide">{!! $html !!}</div>
  </div>
@endsection
