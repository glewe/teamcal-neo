/*!
 * Page layout (sidebar) for TeamCal Neo
 * Copyright 2014-2026 George Lewe
 *
 * All sidebar states are classes on the <html> element:
 *   sidebar-hidden  hidden with the navbar toggle (remembered)
 *   sidebar-narrow  icons only (remembered; automatic on medium screens until chosen)
 *   sidebar-open    overlay on phones (not remembered)
 * The remembered states are applied by an inline script in layout.twig before the first paint.
 */

(() => {
  'use strict';

  const root = document.documentElement;
  const phone = window.matchMedia('(max-width: 768.98px)');
  const medium = window.matchMedia('(min-width: 769px) and (max-width: 1199.98px)');

  const read = key => {
    try {
      return localStorage.getItem(key);
    } catch (e) {
      return null;
    }
  };

  const store = (key, on) => {
    try {
      localStorage.setItem(key, on ? '1' : '0');
    } catch (e) {
      // Storage is blocked: the choice only lasts for this page
    }
  };

  const hideToggle = document.querySelector('#sidebarToggle');

  const showExpandedState = () => {
    const expanded = phone.matches ? root.classList.contains('sidebar-open') : !root.classList.contains('sidebar-hidden');
    hideToggle?.setAttribute('aria-expanded', String(expanded));
  };

  const closeOverlay = () => {
    root.classList.remove('sidebar-open');
    showExpandedState();
  };

  hideToggle?.addEventListener('click', () => {
    if (phone.matches) {
      root.classList.toggle('sidebar-open');
    } else {
      store('tcnSidebarHidden', root.classList.toggle('sidebar-hidden'));
    }
    showExpandedState();
  });

  document.querySelector('#sidebarNarrowToggle')?.addEventListener('click', () => {
    store('tcnSidebarNarrow', root.classList.toggle('sidebar-narrow'));
  });

  document.querySelector('#sidebarClose')?.addEventListener('click', closeOverlay);
  document.querySelector('#sidebarBackdrop')?.addEventListener('click', closeOverlay);
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && root.classList.contains('sidebar-open')) {
      closeOverlay();
    }
  });

  document.querySelectorAll('.sidebar-group-toggle').forEach(toggle => {
    toggle.addEventListener('click', () => {
      toggle.setAttribute('aria-expanded', String(toggle.parentElement.classList.toggle('show')));
    });
  });

  medium.addEventListener('change', () => {
    if (read('tcnSidebarNarrow') === null) {
      root.classList.toggle('sidebar-narrow', medium.matches);
    }
  });

  phone.addEventListener('change', closeOverlay);

  showExpandedState();
})();
