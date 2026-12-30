@php
    $locale = app()->getLocale();
    $dir = $locale === 'ar' ? 'rtl' : 'ltr';
    $dayName = $days[$day] ?? '';
    $nowTime = $now->format('H:i');
    $minLabel = $locale === 'en' ? 'min' : 'دقيقة';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ __('ui.brand') }} — {{ __('ui.site_tv_program') }}</title>
<script>
  (function(){var t=localStorage.getItem('cp-theme')||'dark';document.documentElement.dataset.theme=t;})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
<style>
  /* Soft Glass — design 05 tokens, cinematic lobby layout */
  :root{
    --bg:#06060a;--bg-2:#10101a;
    --glass:rgba(255,255,255,.05);--glass-2:rgba(255,255,255,.08);
    --line:rgba(255,255,255,.09);
    --text:#ffffff;--muted:#8a8a9a;
    --accent:#e50914;--accent-soft:rgba(229,9,20,.16);
    --gold:#f5c518;--gold-soft:rgba(245,197,24,.10);
    --brand-grad:linear-gradient(180deg,#ffffff,#f5c518);
    color-scheme:dark;
  }
  [data-theme="light"]{
    --bg:#eef1f7;--bg-2:#ffffff;
    --glass:rgba(255,255,255,.75);--glass-2:rgba(255,255,255,.92);
    --line:rgba(20,24,36,.08);
    --text:#141824;--muted:#6d7488;
    --accent:#e30613;--accent-soft:rgba(227,6,19,.08);
    --gold:#b8860b;--gold-soft:rgba(184,134,11,.12);
    --brand-grad:linear-gradient(180deg,#141824,#e30613);
    color-scheme:light;
  }
  *{margin:0;padding:0;box-sizing:border-box}
  html,body{height:100%;overflow:hidden}
  body{background:var(--bg);color:var(--text);font-family:'Tajawal','Segoe UI',Tahoma,sans-serif}

  .cinema-screen{
    width:100vw;height:100vh;display:flex;flex-direction:column;gap:1.4vh;
    padding:2vh 2vw;position:relative;overflow:hidden;
    background:
      radial-gradient(ellipse at top,rgba(229,9,20,.18),transparent 60%),
      radial-gradient(ellipse at bottom,rgba(245,197,24,.10),transparent 60%),
      linear-gradient(180deg,var(--bg-2) 0%,var(--bg) 100%);
  }
  [data-theme="light"] .cinema-screen{
    background:
      radial-gradient(ellipse at 88% 0%,rgba(255,208,214,.9),transparent 60%),
      radial-gradient(ellipse at 4% 30%,rgba(215,230,255,.9),transparent 62%),
      radial-gradient(ellipse at 55% 104%,rgba(228,220,255,.9),transparent 60%),
      linear-gradient(180deg,#f4f6fb 0%,var(--bg) 100%);
  }
  .cinema-screen::after{
    content:'';position:absolute;inset:0;pointer-events:none;z-index:5;
    background:radial-gradient(ellipse at center,transparent 58%,rgba(0,0,0,.45) 100%);
  }
  [data-theme="light"] .cinema-screen::after{display:none}

  /* top bar */
  .top-bar{display:flex;align-items:center;justify-content:space-between;gap:1.2vw;padding:0 1vw;flex-shrink:0;z-index:10}
  .brand{display:flex;align-items:center;gap:.9vw}
  .brand .chip{background:#fff;border-radius:12px;padding:6px 9px;box-shadow:0 14px 30px -22px rgba(0,0,0,.8);flex:none}
  .brand .chip img{height:clamp(28px,4vh,44px);width:auto;display:block}
  .brand h1{
    font-size:clamp(20px,3.2vh,42px);font-weight:900;letter-spacing:.5px;line-height:1.1;
    background:var(--brand-grad);
    -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  }
  .brand p{font-size:clamp(8px,1.2vh,14px);color:var(--muted);letter-spacing:4px;text-transform:uppercase;margin-top:2px}

  .now-showing{
    display:flex;align-items:center;gap:.7vw;font-size:clamp(13px,2.1vh,26px);font-weight:800;
    color:var(--gold);padding:.7vh 1.4vw;border-radius:999px;
    border:1px solid var(--gold);background:var(--gold-soft);backdrop-filter:blur(8px);
    white-space:nowrap;max-width:26vw;overflow:hidden;text-overflow:ellipsis;
  }
  .now-showing .dot{
    width:.8vw;height:.8vw;min-width:9px;min-height:9px;border-radius:50%;
    background:var(--accent);box-shadow:0 0 12px var(--accent);animation:pulse 1.6s infinite;flex:none;
  }
  @keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.35;transform:scale(.75)}}

  .clock-box{text-align:end;flex:none}
  .clock{font-size:clamp(20px,3.8vh,46px);font-weight:900;font-variant-numeric:tabular-nums;letter-spacing:2px;line-height:1;text-shadow:0 0 22px var(--gold-soft)}
  .clock-date{font-size:clamp(9px,1.3vh,15px);color:var(--muted);margin-top:.4vh;letter-spacing:1px}

  .tools{display:flex;align-items:center;gap:6px;flex:none}
  .tools button,.tools a{
    display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:999px;
    border:1px solid var(--line);background:var(--glass-2);color:var(--muted);
    font-family:inherit;font-size:11px;font-weight:800;cursor:pointer;text-decoration:none;
  }
  .tools button:hover,.tools a:hover{color:var(--text)}
  .tools .on{background:var(--accent);border-color:var(--accent);color:#fff}

  .scan-chip{
    display:flex;align-items:center;gap:.6vw;padding:6px 10px;border-radius:14px;
    background:var(--glass-2);border:1px solid var(--line);flex:none;
  }
  .scan-chip .qr{background:#fff;padding:4px;border-radius:8px;width:clamp(42px,6vh,64px);height:clamp(42px,6vh,64px);display:grid;place-items:center}
  .scan-chip .qr svg{width:100%;height:100%}
  .scan-chip span{font-size:clamp(8px,1.2vh,13px);font-weight:800;color:var(--muted);max-width:9vw;line-height:1.3}

  /* movies grid */
  .movies-grid{
    flex:1;display:grid;grid-template-columns:repeat(3,1fr);
    grid-auto-rows:clamp(160px,34vh,380px);align-content:center;
    gap:1.6vh 1.4vw;min-height:0;position:relative;z-index:10;transition:opacity .4s ease;
  }
  .movies-grid.fade-out{opacity:0}
  @media (max-width:1100px){
    .movies-grid{grid-template-columns:repeat(2,1fr)}
    .brand p{display:none}
  }
  @media (max-width:700px){
    .movies-grid{grid-template-columns:1fr;grid-auto-rows:clamp(150px,24vh,240px);overflow-y:auto}
  }

  .movie-card{
    display:flex;gap:1vw;min-height:0;overflow:hidden;padding:1.2vh;
    background:var(--glass);border:1px solid var(--line);border-radius:20px;
    backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);
    transition:transform .35s ease,border-color .35s ease,box-shadow .35s ease;
  }
  .movie-card:hover{transform:translateY(-4px);border-color:var(--accent);box-shadow:0 16px 40px -20px rgba(229,9,20,.55)}

  .poster{
    position:relative;flex-shrink:0;width:38%;border-radius:14px;overflow:hidden;
    background:linear-gradient(135deg,var(--g1),var(--g2));box-shadow:0 6px 22px rgba(0,0,0,.45);
    filter:hue-rotate(var(--hue,0deg));
  }
  .poster::before{
    content:'';position:absolute;inset:0;
    background:radial-gradient(circle at 72% 22%,rgba(255,255,255,.26),transparent 55%),
               repeating-linear-gradient(45deg,rgba(0,0,0,.10) 0 2px,transparent 2px 9px);
    mix-blend-mode:overlay;
  }
  .poster::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,transparent 40%,rgba(0,0,0,.9) 100%)}
  .poster .badge{
    position:absolute;top:.8vh;inset-inline-start:.8vh;z-index:2;background:var(--accent);color:#fff;
    font-size:clamp(8px,1.1vh,13px);font-weight:800;padding:.35vh .7vw;border-radius:999px;letter-spacing:1px;
  }
  .poster .poster-rating{
    position:absolute;top:.8vh;inset-inline-end:.8vh;z-index:2;display:flex;align-items:center;gap:.25vw;
    font-size:clamp(9px,1.2vh,15px);font-weight:800;color:var(--gold);
    background:rgba(0,0,0,.55);padding:.3vh .5vw;border-radius:999px;backdrop-filter:blur(4px);
  }
  .poster .poster-title{
    position:absolute;bottom:1vh;inset-inline:.5vw;z-index:2;text-align:center;
    font-size:clamp(11px,1.7vh,21px);font-weight:900;line-height:1.15;letter-spacing:.5px;
    color:#fff;text-shadow:0 2px 12px rgba(0,0,0,.9);
  }

  .movie-info{flex:1;display:flex;flex-direction:column;justify-content:center;gap:1.8vh;min-width:0;padding:.4vh 0}
  .movie-info h2{
    font-size:clamp(13px,2vh,25px);font-weight:800;line-height:1.2;overflow:hidden;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;
  }
  .movie-info h2 .en{
    display:block;font-size:clamp(9px,1.2vh,14px);font-weight:600;color:var(--muted);
    letter-spacing:.5px;margin-top:.3vh;
  }
  .genres{display:flex;flex-wrap:wrap;gap:.35vw;margin:.6vh 0}
  .genres span{
    font-size:clamp(8px,1.1vh,13px);color:var(--text);background:var(--glass-2);
    border:1px solid var(--line);padding:.25vh .6vw;border-radius:999px;white-space:nowrap;
  }
  .showtimes{display:flex;flex-wrap:wrap;gap:.4vw}
  .time{
    font-size:clamp(9px,1.35vh,16px);font-weight:800;color:var(--accent);
    background:var(--accent-soft);border:1px solid var(--accent);
    padding:.35vh .65vw;border-radius:999px;font-variant-numeric:tabular-nums;white-space:nowrap;
  }
  .time.past{opacity:.4}
  .time.now{background:var(--accent);color:#fff}

  /* pagination */
  .pagination-bar{flex-shrink:0;display:flex;flex-direction:column;gap:.8vh;padding:0 1vw;z-index:10}
  .progress-track{height:3px;background:var(--line);border-radius:999px;overflow:hidden}
  .progress-fill{height:100%;width:0;background:linear-gradient(90deg,var(--accent),var(--gold));border-radius:999px}
  .pagination-info{display:flex;align-items:center;justify-content:center;position:relative}
  .range{position:absolute;inset-inline-end:0;font-size:clamp(10px,1.3vh,15px);color:var(--muted);font-weight:700;letter-spacing:1px;direction:ltr;unicode-bidi:isolate}
  .dots{display:flex;gap:.6vw}
  .dots .dot{width:.7vw;height:.7vw;min-width:8px;min-height:8px;border-radius:50%;background:var(--line);transition:background .3s,transform .3s,box-shadow .3s}
  .dots .dot.active{background:var(--gold);transform:scale(1.4);box-shadow:0 0 10px var(--gold)}

  /* ticker */
  .ticker{
    flex-shrink:0;height:5.5vh;min-height:44px;display:flex;align-items:center;overflow:hidden;
    position:relative;z-index:10;border-radius:14px;
    background:var(--glass);border:1px solid var(--line);backdrop-filter:blur(16px);
  }
  .ticker-label{
    flex-shrink:0;height:100%;display:flex;align-items:center;padding:0 2.4vw 0 1.6vw;
    background:linear-gradient(90deg,var(--accent),#a0060e);color:#fff;font-weight:900;
    font-size:clamp(11px,1.7vh,20px);letter-spacing:1px;
    clip-path:polygon(0 0,100% 0,94% 100%,0 100%);
  }
  .ticker-track{flex:1;overflow:hidden;white-space:nowrap;direction:ltr;position:relative}
  .ticker-content{
    display:inline-block;padding-left:100%;font-size:clamp(12px,1.6vh,19px);color:var(--text);
    font-weight:600;animation:ticker-scroll 32s linear infinite;letter-spacing:.5px;
  }
  .ticker-content b{color:var(--gold);font-weight:800}
  .ticker-content span{margin:0 1.6vw;color:var(--accent)}
  @keyframes ticker-scroll{0%{transform:translateX(0)}100%{transform:translateX(-100%)}}

  .empty{grid-column:1/-1;display:grid;place-items:center;color:var(--muted);font-size:clamp(14px,2vh,22px);font-weight:800}
</style>
</head>
<body>

<div class="cinema-screen">

  <header class="top-bar">
    <div class="brand">
      <span class="chip"><img src="{{ asset('logonew1.png') }}" alt="{{ __('ui.brand') }}"></span>
      <div>
        <h1>{{ __('ui.brand') }}</h1>
        <p>{{ __('ui.site_tv_program') }}</p>
      </div>
    </div>

    <div class="now-showing">
      <span class="dot"></span>
      {{ $current ? $current->name : __('ui.site_tv_now') }}
    </div>

    <div class="scan-chip">
      <div class="qr">{!! app(\App\Services\QrCodeService::class)->svg(route('movies.index'), 200, 1) !!}</div>
      <span>{{ __('ui.site_tv_scan') }}</span>
    </div>

    <div class="tools">
      <button type="button" data-theme-set="light" title="{{ __('ui.theme_day') }}" aria-label="{{ __('ui.theme_day') }}">☀ {{ __('ui.theme_day') }}</button>
      <button type="button" data-theme-set="dark" title="{{ __('ui.theme_night') }}" aria-label="{{ __('ui.theme_night') }}">☾ {{ __('ui.theme_night') }}</button>
      <a class="{{ $locale === 'ar' ? 'on' : '' }}" href="{{ route('locale.switch', ['locale' => 'ar', 'to' => url()->current()]) }}">AR</a>
      <a class="{{ $locale === 'en' ? 'on' : '' }}" href="{{ route('locale.switch', ['locale' => 'en', 'to' => url()->current()]) }}">EN</a>
    </div>

    <div class="clock-box">
      <div class="clock" id="clock">{{ $nowTime }}</div>
      <div class="clock-date" id="date">{{ __('ui.site_tv_clock') }} · {{ $dayName }} • {{ $now->translatedFormat('d F Y') }}</div>
    </div>
  </header>

  <main class="movies-grid" id="moviesGrid">
    @forelse ($movies as $movie)
      <article class="movie-card">
        <div class="poster" style="--g1:{{ $movie->posterFrom() }};--g2:{{ $movie->posterTo() }};--hue:{{ ($loop->index % 4) * 11 }}deg">
          @if ($movie->badge)<span class="badge">{{ $movie->badge }}</span>@endif
          <div class="poster-rating">★ {{ number_format((float) $movie->rating, 1) }}</div>
          <div class="poster-title">{{ $movie->name }}</div>
        </div>
        <div class="movie-info">
          <h2>{{ $movie->name }}<span class="en">{{ $movie->genre?->name }} • {{ $movie->duration }} {{ $minLabel }}</span></h2>
          <div class="genres">
            <span>{{ $movie->age_rating ?: 'ALL' }}</span>
            @if ($movie->genre)<span>{{ $movie->genre->name }}</span>@endif
            <span>{{ $movie->duration }} {{ $minLabel }}</span>
          </div>
          <div class="showtimes">
            @foreach ($movie->todayShowtimes as $showtime)
              @php
                $isPast = $showtime->end_time < $now->format('H:i:s');
                $isNow = $showtime->start_time <= $now->format('H:i:s') && $showtime->end_time >= $now->format('H:i:s');
              @endphp
              <span class="time {{ $isNow ? 'now' : ($isPast ? 'past' : '') }}">{{ $showtime->start_time_short }}</span>
            @endforeach
          </div>
        </div>
      </article>
    @empty
      <div class="empty">{{ __('ui.site_tv_empty') }}</div>
    @endforelse
  </main>

  <div class="pagination-bar">
    <div class="progress-track"><div class="progress-fill" id="progressFill"></div></div>
    <div class="pagination-info">
      <span class="range" id="range">—</span>
      <div class="dots" id="dots"></div>
    </div>
  </div>

  <footer class="ticker">
    <div class="ticker-label">{{ __('ui.site_tv_soon_label') }} 🎟️</div>
    <div class="ticker-track">
      <div class="ticker-content">
        @foreach ($comingSoon as $movie)
          <b>{{ $movie->name }}</b> — {{ __('ui.site_tv_soon_from') }} {{ $movie->release_date?->translatedFormat('d F') ?? '—' }} <span>★</span>
        @endforeach
        {{ __('ui.site_tv_footer') }}
      </div>
    </div>
  </footer>

</div>

<script>
  const PER_PAGE  = 6;
  const ROTATE_MS = {{ max(4, (int) $rotateSeconds) * 1000 }};

  const gridEl     = document.getElementById('moviesGrid');
  const dotsEl     = document.getElementById('dots');
  const rangeEl    = document.getElementById('range');
  const progressEl = document.getElementById('progressFill');

  const cards = Array.prototype.slice.call(gridEl.querySelectorAll('.movie-card'))
    .map(el => el.outerHTML);

  const totalPages = () => Math.max(1, Math.ceil(cards.length / PER_PAGE));
  let currentPage = 0;

  function buildDots() {
    dotsEl.innerHTML = '';
    for (let i = 0; i < totalPages(); i++) {
      const d = document.createElement('span');
      d.className = 'dot';
      dotsEl.appendChild(d);
    }
  }

  function renderPage(page) {
    const start = page * PER_PAGE;
    gridEl.innerHTML = cards.slice(start, start + PER_PAGE).join('');
    dotsEl.querySelectorAll('.dot').forEach((d, i) => d.classList.toggle('active', i === page));
    const end = Math.min(start + PER_PAGE, cards.length);
    rangeEl.textContent = cards.length ? (start + 1) + '–' + end + ' / ' + cards.length : '—';
  }

  function resetProgress() {
    progressEl.style.transition = 'none';
    progressEl.style.width = '0%';
    void progressEl.offsetWidth;
    progressEl.style.transition = 'width ' + ROTATE_MS + 'ms linear';
    progressEl.style.width = '100%';
  }

  function nextPage() {
    currentPage = (currentPage + 1) % totalPages();
    gridEl.classList.add('fade-out');
    setTimeout(function () {
      renderPage(currentPage);
      gridEl.classList.remove('fade-out');
      resetProgress();
    }, 400);
  }

  if (cards.length) {
    buildDots();
    renderPage(0);
    resetProgress();
    if (totalPages() > 1) setInterval(nextPage, ROTATE_MS);
  }

  (function () {
    const el = document.getElementById('clock');
    const pad = n => (n < 10 ? '0' + n : '' + n);
    const tick = () => {
      const d = new Date();
      el.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes());
    };
    tick();
    setInterval(tick, 5000);
  })();

  setTimeout(function () { location.reload(); }, {{ max(30, (int) $refreshSeconds) * 1000 }});
</script>
<script src="{{ asset('js/cp-shell.js') }}"></script>
</body>
</html>
