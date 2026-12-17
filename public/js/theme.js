// BLUE ZONE Theme Manager (Zero-Lag GPU-Composited View Transitions Engine)
// Default theme: Light Mode (User selectable Dark Mode)

(function () {
  const THEME_KEY = 'bluezone_theme';
  const LEGACY_KEY = 'bz_theme';
  const SWITCHING_CLASS = 'bz-theme-switching';

  let activeTransition = null;
  let cleanupTimer = null;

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

  function applyThemeDOM(theme) {
    const root = document.documentElement;
    const isDark = theme === 'dark';

    root.classList.toggle('dark', isDark);
    root.style.colorScheme = isDark ? 'dark' : 'light';
    updateUI(theme);
  }

  function persistAndNotify(theme) {
    const isDark = theme === 'dark';
    const notify = function () {
      try {
        localStorage.setItem(THEME_KEY, theme);
        localStorage.setItem(LEGACY_KEY, theme);
      } catch (e) {}

      window.dispatchEvent(new CustomEvent('themechanged', { detail: { theme: theme, isDark: isDark } }));
    };

    if (typeof window.requestAnimationFrame === 'function') {
      window.requestAnimationFrame(notify);
    } else {
      setTimeout(notify, 0);
    }
  }

  function clearSwitchingState() {
    if (cleanupTimer !== null) {
      clearTimeout(cleanupTimer);
      cleanupTimer = null;
    }
    document.documentElement.classList.remove(SWITCHING_CLASS);
  }

  function getOriginPoint(evt) {
    const e = evt || (typeof window !== 'undefined' ? window.event : null);

    if (
      e &&
      typeof e.clientX === 'number' &&
      typeof e.clientY === 'number' &&
      (e.clientX !== 0 || e.clientY !== 0)
    ) {
      return { x: e.clientX, y: e.clientY };
    }

    const el =
      e &&
      (e.currentTarget ||
        (e.target && typeof e.target.closest === 'function'
          ? e.target.closest('[data-theme-toggle], button')
          : null));

    if (el && typeof el.getBoundingClientRect === 'function') {
      const rect = el.getBoundingClientRect();
      if (rect.width > 0 || rect.height > 0) {
        return {
          x: rect.left + rect.width / 2,
          y: rect.top + rect.height / 2,
        };
      }
    }

    return {
      x: Math.round(window.innerWidth / 2),
      y: 0,
    };
  }

  function switchThemeAnimated(nextTheme, evt) {
    const root = document.documentElement;
    const normalized = nextTheme === 'dark' ? 'dark' : 'light';
    const prefersReducedMotion =
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (typeof document.startViewTransition === 'function' && !prefersReducedMotion) {
      if (activeTransition && typeof activeTransition.skipTransition === 'function') {
        try {
          activeTransition.skipTransition();
        } catch (_) {}
      }
      clearSwitchingState();

      const origin = getOriginPoint(evt);
      const x = origin.x;
      const y = origin.y;
      const endRadius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y)
      );

      root.classList.add(SWITCHING_CLASS);
      cleanupTimer = setTimeout(clearSwitchingState, 750);

      let transition;
      try {
        transition = document.startViewTransition(function () {
          applyThemeDOM(normalized);
        });
      } catch (_) {
        applyThemeDOM(normalized);
        clearSwitchingState();
        persistAndNotify(normalized);
        return normalized;
      }

      activeTransition = transition;

      if (transition.ready && typeof transition.ready.then === 'function') {
        transition.ready
          .then(function () {
            document.documentElement.animate(
              {
                clipPath: [
                  'circle(0px at ' + x + 'px ' + y + 'px)',
                  'circle(' + endRadius + 'px at ' + x + 'px ' + y + 'px)',
                ],
              },
              {
                duration: 420,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                pseudoElement: '::view-transition-new(root)',
              }
            );
          })
          .catch(function () {});
      }

      if (transition.finished && typeof transition.finished.finally === 'function') {
        transition.finished.finally(function () {
          if (activeTransition === transition) {
            activeTransition = null;
          }
          clearSwitchingState();
        });
      } else {
        setTimeout(clearSwitchingState, 460);
      }

      persistAndNotify(normalized);
      return normalized;
    }

    // Fallback for browsers without View Transitions API or with prefers-reduced-motion
    clearSwitchingState();
    root.classList.add(SWITCHING_CLASS);
    applyThemeDOM(normalized);
    void root.offsetHeight;

    cleanupTimer = setTimeout(clearSwitchingState, 120);
    if (typeof window.requestAnimationFrame === 'function') {
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(clearSwitchingState);
      });
    } else {
      clearSwitchingState();
    }

    persistAndNotify(normalized);
    return normalized;
  }

  // Initial synchronous application (no animation on page load)
  const currentTheme = getSavedTheme();
  applyThemeDOM(currentTheme);

  // Re-sync UI after DOM is fully ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      updateUI(getSavedTheme());
    });
  } else {
    updateUI(currentTheme);
  }

  window.BLUEZONE_THEME = {
    get: getSavedTheme,
    set: function (theme, evt) {
      return switchThemeAnimated(theme === 'dark' ? 'dark' : 'light', evt);
    },
    toggle: function (evt) {
      const active = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
      const next = active === 'light' ? 'dark' : 'light';
      return switchThemeAnimated(next, evt);
    },
  };

  // Global helper fallback
  window.toggleTheme = function (evt) {
    return window.BLUEZONE_THEME.toggle(evt);
  };
})();
