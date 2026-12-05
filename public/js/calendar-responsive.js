(function () {
  'use strict';

  function mapWidthToBreakpoint(px) {
    if (px > 1024) return 'full';
    if (px >  800) return '1024';
    if (px >  640) return '800';
    if (px >  480) return '640';
    if (px >  400) return '480';
    if (px >  320) return '400';
    if (px >  240) return '320';
    return '240';
  }

  // Not '.container': in wide mode width-modes.js has already turned it into '.container-fluid'
  var container = document.querySelector('.content[data-cal-width]');
  if (!container) return;

  var currentBreakpoint = container.getAttribute('data-cal-width');
  var REDIRECT_FLAG = 'tcnWidthRedirected';
  var timer;

  var observer = new ResizeObserver(function (entries) {
    clearTimeout(timer);
    timer = setTimeout(function () {
      var px = entries[0].contentRect.width;
      var next = mapWidthToBreakpoint(px);

      if (next === currentBreakpoint) {
        sessionStorage.removeItem(REDIRECT_FLAG);
        return;
      }

      // Already auto-redirected once without the breakpoint settling —
      // stop here instead of reloading forever.
      if (sessionStorage.getItem(REDIRECT_FLAG)) return;

      sessionStorage.setItem(REDIRECT_FLAG, '1');
      var overlay = document.getElementById('tcn-loading-overlay');
      if (overlay) overlay.style.display = 'flex';
      var url = new URL(window.location.href);
      url.searchParams.set('width', next);
      window.location.replace(url.toString()); // no history entry: one Back leaves the calendar
    }, 300);
  });

  observer.observe(container);
}());
