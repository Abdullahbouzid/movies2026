@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ __('ui.login_heading') }} — {{ __('ui.brand') }}</title>
<script>
  (function(){
    var t = localStorage.getItem('cp-theme');
    if (!t) { t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
    document.documentElement.dataset.theme = t;
  })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="auth">
  <div class="auth-visual">
    <div class="logo-card"><img src="{{ asset('logonew1.png') }}" alt="{{ __('ui.brand') }}"></div>
    <div>
      <h2>{{ __('ui.brand') }}</h2>
      <p>{{ __('ui.login_hint') }}</p>
    </div>
    <div style="position:relative;z-index:1;font-size:11.5px;font-weight:700;color:rgba(255,255,255,.55)">
      {{ __('ui.tagline') }} · {{ now()->translatedFormat('Y') }}
    </div>
  </div>

  <div class="auth-form-wrap">
    <div class="auth-card">
      <div class="auth-tools">
        <div class="seg">
          <button type="button" data-theme-set="light" title="{{ __('ui.theme_day') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
            {{ __('ui.theme_day') }}
          </button>
          <button type="button" data-theme-set="dark" title="{{ __('ui.theme_night') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            {{ __('ui.theme_night') }}
          </button>
        </div>
        <div class="seg">
          <a href="{{ route('locale.switch', ['locale' => 'ar', 'to' => url()->current()]) }}" class="{{ $locale === 'ar' ? 'on' : '' }}">AR</a>
          <a href="{{ route('locale.switch', ['locale' => 'en', 'to' => url()->current()]) }}" class="{{ $locale === 'en' ? 'on' : '' }}">EN</a>
        </div>
      </div>

      <div class="head">
        <h1>{{ __('ui.login_heading') }}</h1>
        <p>{{ __('ui.login_title') }} · {{ __('ui.brand') }}</p>
      </div>

      @if ($errors->any())
        <div class="alert alert-error" style="margin-bottom:14px">{{ $errors->first() }}</div>
      @endif

      <form method="POST" action="{{ route('admin.login.attempt') }}">
        @csrf
        <div class="field">
          <label for="email">{{ __('ui.login_email') }}</label>
          <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="admin@cinema.test" required autofocus>
        </div>
        <div class="field">
          <label for="password">{{ __('ui.login_password') }}</label>
          <input id="password" type="password" name="password" placeholder="••••••••" required>
        </div>
        <label class="check" style="margin:4px 0 16px">
          <input type="checkbox" name="remember" value="1"> {{ __('ui.login_remember') }}
        </label>
        <button class="btn btn-primary" type="submit" style="width:100%">{{ __('ui.login_submit') }}</button>
      </form>

      <div style="margin-top:16px;text-align:center">
        <a href="{{ route('movies.index') }}" style="font-size:12px;font-weight:700;color:var(--muted)">{{ __('ui.login_back') }}</a>
      </div>
    </div>
  </div>
</div>
<script src="{{ asset('js/cp-shell.js') }}"></script>
</body>
</html>
