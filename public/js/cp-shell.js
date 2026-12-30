/* Cinema Plus — theme + locale shell behaviour */
(function () {
  var root = document.documentElement;
  var KEY = 'cp-theme';

  function apply(theme) {
    root.dataset.theme = theme;
    try { localStorage.setItem(KEY, theme); } catch (e) {}
    document.querySelectorAll('[data-theme-set]').forEach(function (btn) {
      btn.classList.toggle('on', btn.dataset.themeSet === theme);
    });
  }

  function applyLocale() {
    var m = document.cookie.match(/(?:^|;\s*)cp_locale=([^;]+)/);
    var locale = m ? decodeURIComponent(m[1]) : (document.documentElement.lang || 'ar');
    if (locale === 'en' || locale === 'ar') {
      document.documentElement.lang = locale;
      document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
    }
  }

  function init() {
    applyLocale();
    var theme = root.dataset.theme || localStorage.getItem(KEY) || 'light';
    apply(theme);

    document.querySelectorAll('[data-theme-set]').forEach(function (btn) {
      btn.addEventListener('click', function () { apply(btn.dataset.themeSet); });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.cpSetTheme = apply;
})();
