@php
    $u = auth()->user();
    $pendingPayments = \App\Models\Booking::where('payment_status', 'pending')->count()
        + \App\Models\GameBooking::where('payment_status', 'pending')->count()
        + \App\Models\ClubBooking::where('payment_status', 'pending')->count()
        + \App\Models\CafeBooking::where('payment_status', 'pending')->count();

    $groups = [
        'main' => [
            ['admin.dashboard', 'ui.nav_dashboard', 'M3 12h4l3 8 4-16 3 8h4'],
            ['admin.scan.index', 'ui.nav_scan', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2z'],
        ],
        'bookings' => [
            ['admin.bookings.index', 'ui.nav_movies_bookings', 'M3 7h18v10H3zM3 11h18'],
            ['admin.game-bookings.index', 'ui.nav_games_bookings', 'M6 12h4M8 10v4M15 11h.01M18 13h.01M4 8h16v8H4z'],
            ['admin.club-bookings.index', 'ui.nav_club_bookings', 'M12 3a4 4 0 1 1 0 8 4 4 0 0 1 0-8zM4 21a8 8 0 0 1 16 0'],
            ['admin.cafe-bookings.index', 'ui.nav_cafe_bookings', 'M4 8h12v6a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4zM16 9h2a2 2 0 0 1 0 4h-2'],
        ],
    ];

    if ($u->canManageTreasury()) {
        $groups['treasury'] = [
            ['admin.treasury.index', 'ui.nav_treasury_main', 'M3 7h18v12H3zM3 11h18M7 15h3'],
            ['admin.treasury.closing', 'ui.nav_treasury_closing', 'M12 6v6l4 2M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18z'],
        ];
    }

    if ($u->canManageContent()) {
        $groups['content'] = [
            ['admin.movies.index', 'ui.nav_movies', 'M3 5h18v14H3zM7 5v14M17 5v14M3 9h4M3 15h4M17 9h4M17 15h4'],
            ['admin.genres.index', 'ui.nav_genres', 'M4 6h16M4 12h16M4 18h10'],
            ['admin.packages.index', 'ui.nav_packages', 'M20 12l-8 8-8-8 8-8z'],
            ['admin.showtimes.index', 'ui.nav_showtimes', 'M12 6v6l4 2M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18z'],
            ['admin.videos.index', 'ui.nav_videos', 'M4 6h16v12H4zM10 9l5 3-5 3z'],
        ];
        $groups['entertainment'] = [
            ['admin.games.index', 'ui.nav_games', 'M6 12h4M8 10v4M15 11h.01M18 13h.01M4 8h16v8H4z'],
            ['admin.play-times.index', 'ui.nav_play_times', 'M12 6v6l4 2M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18z'],
            ['admin.tournaments.index', 'ui.nav_tournaments', 'M8 4h8v5a4 4 0 0 1-8 0zM12 13v4M8 21h8'],
            ['admin.announcements.index', 'ui.nav_announcements', 'M4 10v4h3l7 4V6l-7 4zM18 9a4 4 0 0 1 0 6'],
        ];
    }

    $systemLinks = [];
    if ($u->canManageContent()) {
        $systemLinks[] = ['admin.users.index', 'ui.nav_users', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 3a4 4 0 1 1 0 8 4 4 0 0 1 0-8zM22 21v-2a4 4 0 0 0-3-3.87'];
        $systemLinks[] = ['admin.settings.index', 'ui.nav_settings', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 12a7 7 0 0 0-.1-1l2-1.5-2-3.4-2.3 1a7 7 0 0 0-1.7-1L14.5 3h-4l-.4 2.6a7 7 0 0 0-1.7 1l-2.3-1-2 3.4L6 11a7 7 0 0 0 0 2l-2 1.5 2 3.4 2.3-1a7 7 0 0 0 1.7 1l.4 2.6h4l.4-2.6a7 7 0 0 0 1.7-1l2.3 1 2-3.4-2-1.5c.1-.3.1-.7.1-1z'];
    }
    $systemLinks[] = ['admin.guide', 'ui.nav_guide', 'M4 5h7v15H4zM13 5h7v15h-7z'];
    $groups['system'] = $systemLinks;

    $locale = app()->getLocale();
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', __('ui.dash_title')) — {{ __('ui.brand') }}</title>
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
@stack('head')
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="{{ route('admin.dashboard') }}">
      <span class="brand-chip"><img src="{{ asset('logonew1.png') }}" alt="{{ __('ui.brand') }}"></span>
      <span class="brand-text">
        <b>{{ __('ui.brand') }}</b>
        <span>{{ __('ui.brand_sub') }}</span>
      </span>
    </a>

    @foreach ($groups as $group => $links)
      <div class="nav-group">
        <div class="nav-group-title">{{ __('ui.nav_' . ($group === 'entertainment' ? 'games' : $group)) }}</div>
        @foreach ($links as $link)
          @php
            $routeName = $link[0];
            $active = request()->routeIs($routeName) || request()->routeIs(str_replace('.index', '.*', $routeName));
          @endphp
          <a class="nav-item {{ $active ? 'active' : '' }}" href="{{ route($routeName) }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $link[2] }}"/></svg>
            <span>{{ __($link[1]) }}</span>
            @if ($routeName === 'admin.scan.index' && $pendingPayments > 0)
              <span class="count">{{ $pendingPayments }}</span>
            @endif
          </a>
        @endforeach
      </div>
    @endforeach

    <div class="sidebar-foot">
      <a class="side-link" href="{{ route('tv.index') }}" target="_blank">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
        {{ __('ui.tv_screen') }}
      </a>
      <a class="side-link" href="{{ route('movies.index') }}" target="_blank">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16v12H4zM4 10h16"/></svg>
        {{ __('ui.view_site') }}
      </a>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="page-head">
        <h1>@yield('title', __('ui.dash_title'))</h1>
        <p>@yield('subtitle', __('ui.tagline'))</p>
      </div>

      <div class="topbar-tools">
        <div class="seg" role="group" aria-label="{{ __('ui.theme_toggle') }}">
          <button type="button" data-theme-set="light" title="{{ __('ui.theme_day') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
            {{ __('ui.theme_day') }}
          </button>
          <button type="button" data-theme-set="dark" title="{{ __('ui.theme_night') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            {{ __('ui.theme_night') }}
          </button>
        </div>

        <div class="seg" role="group" aria-label="{{ __('ui.lang_toggle') }}">
          <a href="{{ route('locale.switch', ['locale' => 'ar', 'to' => url()->current()]) }}" class="{{ $locale === 'ar' ? 'on' : '' }}">AR</a>
          <a href="{{ route('locale.switch', ['locale' => 'en', 'to' => url()->current()]) }}" class="{{ $locale === 'en' ? 'on' : '' }}">EN</a>
        </div>

        <div class="user-chip">
          <span class="avatar">{{ mb_substr($u->name, 0, 1) }}</span>
          <span class="meta"><b>{{ $u->name }}</b><span>{{ $u->roleLabel() }}</span></span>
        </div>

        <form method="POST" action="{{ route('admin.logout') }}">
          @csrf
          <button class="icon-btn" type="submit" title="{{ __('ui.logout') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
          </button>
        </form>
      </div>
    </header>

    <main class="content">
      @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
      @endif
      @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
      @endif
      @if ($errors->any())
        <div class="alert alert-error">
          @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
          @endforeach
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</div>

<script src="{{ asset('js/cp-shell.js') }}"></script>
<script src="{{ asset('js/cp-i18n.js') }}" defer></script>
@stack('scripts')
</body>
</html>
