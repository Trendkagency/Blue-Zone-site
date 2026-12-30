// BLUE ZONE Theme Manager (Ultra-Fast Instant Theme Engine — INP < 50ms)
// Default theme: Light Mode (User selectable Dark Mode)

(function () {
  const THEME_KEY = 'bluezone_theme';
  const LEGACY_KEY = 'bz_theme';

  function getSavedTheme() {
    try {
      const saved = localStorage.getItem(THEME_KEY) || localStorage.getItem(LEGACY_KEY);
      if (saved === 'dark') {
        return 'dark';
      }
      return 'light'; // Default is always light mode
    } catch (e) {
      return 'light';
    }
  }

  function updateUI(theme) {
    const isDark = theme === 'dark';

    // Update theme text labels
    document.querySelectorAll('[data-theme-label]').forEach(function (el) {
      el.textContent = isDark ? '☀️ Light Mode' : '🌙 Dark Mode';
    });

    // Update toggle buttons aria attributes and titles
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      const nextTitle = isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode';
      btn.setAttribute('aria-label', nextTitle);
      btn.setAttribute('title', nextTitle);
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    });
  }

  function applyThemeCore(theme) {
    const root = document.documentElement;
    const isDark = theme === 'dark';

    root.classList.toggle('dark', isDark);
    root.style.colorScheme = isDark ? 'dark' : 'light';
  }

  function deferPostSwitch(theme) {
    const isDark = theme === 'dark';
    const runDeferred = function () {
      updateUI(theme);

      try {
        localStorage.setItem(THEME_KEY, theme);
        localStorage.setItem(LEGACY_KEY, theme);
      } catch (e) {}

      window.dispatchEvent(
        new CustomEvent('themechanged', { detail: { theme: theme, isDark: isDark } })
      );
    };

    if (typeof window.requestAnimationFrame === 'function') {
      window.requestAnimationFrame(runDeferred);
    } else {
      setTimeout(runDeferred, 0);
    }
  }

  function switchTheme(nextTheme) {
    const normalized = nextTheme === 'dark' ? 'dark' : 'light';
    // Synchronous minimal DOM flip — zero View Transition rasterization, zero global * selector
    applyThemeCore(normalized);
    deferPostSwitch(normalized);
    return normalized;
  }

  // Initial synchronous application on page load
  const currentTheme = getSavedTheme();
  applyThemeCore(currentTheme);

  // Sync labels/ARIA attributes once DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      updateUI(getSavedTheme());
    });
  } else {
    updateUI(currentTheme);
  }

  window.BLUEZONE_THEME = {
    get: getSavedTheme,
    set: function (theme) {
      return switchTheme(theme === 'dark' ? 'dark' : 'light');
    },
    toggle: function () {
      const active = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
      const next = active === 'light' ? 'dark' : 'light';
      return switchTheme(next);
    },
  };

  // Global helper fallback
  window.toggleTheme = function () {
    return window.BLUEZONE_THEME.toggle();
  };
})();
