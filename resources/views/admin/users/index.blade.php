@extends('admin.layout')

@section('title', 'المستخدمون')
@section('subtitle', 'حسابات الدخول إلى لوحة التحكم وأدوارها')

@section('content')
  <div class="grid grid-3">
    <div class="card" style="grid-column:span 2">
      <div class="card-head"><h2>الحسابات</h2></div>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>الاسم</th><th>البريد</th><th>الدور</th><th>الحالة</th><th></th></tr></thead>
          <tbody>
            @foreach ($users as $user)
              <tr>
                <td><b>{{ $user->name }}</b>@if ($user->id === auth()->id()) <span class="badge badge-blue">أنت</span>@endif</td>
                <td class="mono small">{{ $user->email }}</td>
                <td><span class="badge badge-violet">{{ $user->roleLabel() }}</span></td>
                <td><span class="badge {{ $user->is_active ? 'badge-green' : 'badge-red' }}">{{ $user->is_active ? 'مفعّل' : 'موقوف' }}</span></td>
                <td>
                  <div class="actions">
                    <button class="btn btn-ghost btn-sm" type="button" onclick="editUser({{ $user->id }})">تعديل</button>
                    @if ($user->id !== auth()->id())
                      <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('حذف الحساب؟')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                      </form>
                    @endif
                  </div>
                  <template id="user-data-{{ $user->id }}">
                    {!! json_encode(['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'is_active' => (bool) $user->is_active]) !!}
                  </template>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="pagination">{{ $users->links('pagination.cinema') }}</div>
    </div>

    <div class="card">
      <div class="card-head"><h2>إضافة مستخدم</h2></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.users.store') }}" id="createUserForm">
          @csrf
          <div class="field"><label>الاسم <span class="req">*</span></label><input type="text" name="name" required maxlength="80"></div>
          <div class="field"><label>البريد <span class="req">*</span></label><input type="email" name="email" required dir="ltr"></div>
          <div class="field"><label>كلمة المرور <span class="req">*</span></label><input type="password" name="password" required minlength="6" dir="ltr"></div>
          <div class="field">
            <label>الدور <span class="req">*</span></label>
            <select name="role" required>
              @foreach ($roles as $key => $text)
                <option value="{{ $key }}">{{ $text }}</option>
              @endforeach
            </select>
          </div>
          <label class="check" style="margin-bottom:14px"><input type="checkbox" name="is_active" value="1" checked> مفعّل</label>
          <button class="btn btn-primary" type="submit" style="width:100%">إنشاء الحساب</button>
        </form>
      </div>
    </div>
  </div>

  <div id="editUserModal" style="display:none;position:fixed;inset:0;z-index:80;background:rgba(0,0,0,.72);backdrop-filter:blur(4px);place-items:center;padding:20px">
    <form class="card" method="POST" id="editUserForm" style="width:100%;max-width:430px">
      @csrf @method('PUT')
      <div class="card-head"><h2>تعديل مستخدم</h2><span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" onclick="closeEditUser()">إغلاق</button></div>
      <div class="card-body">
        <div class="field"><label>الاسم</label><input type="text" name="name" id="eu-name" required maxlength="80"></div>
        <div class="field"><label>البريد</label><input type="email" name="email" id="eu-email" required dir="ltr"></div>
        <div class="field"><label>كلمة مرور جديدة (اتركها فارغة للإبقاء)</label><input type="password" name="password" minlength="6" dir="ltr"></div>
        <div class="field">
          <label>الدور</label>
          <select name="role" id="eu-role">
            @foreach ($roles as $key => $text)
              <option value="{{ $key }}">{{ $text }}</option>
            @endforeach
          </select>
        </div>
        <label class="check" style="margin-bottom:14px"><input type="checkbox" name="is_active" value="1" id="eu-active"> مفعّل</label>
        <button class="btn btn-primary" type="submit" style="width:100%">حفظ التعديلات</button>
      </div>
    </form>
  </div>
@endsection

@push('scripts')
<script>
  const editModal = document.getElementById('editUserModal');
  const editForm = document.getElementById('editUserForm');

  function editUser(id) {
    const data = JSON.parse(document.getElementById('user-data-' + id).textContent);
    editForm.action = '{{ url('admin/users') }}/' + id;
    document.getElementById('eu-name').value = data.name;
    document.getElementById('eu-email').value = data.email;
    document.getElementById('eu-role').value = data.role;
    document.getElementById('eu-active').checked = data.is_active;
    editModal.style.display = 'grid';
  }

  function closeEditUser() {
    editModal.style.display = 'none';
  }

  editModal.addEventListener('click', e => {
    if (e.target === editModal) closeEditUser();
  });
</script>
@endpush
