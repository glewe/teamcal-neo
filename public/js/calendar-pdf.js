/**
 * TeamCal Neo - PDF export of the Year and Month calendar pages.
 *
 * Every PDF page is an A4 landscape page that consists of a header (title and
 * filter information), the calendar table scaled to fit, and a footer ("Created by ..." and page number).
 *   - Year page:  one PDF page with the year table.
 *   - Month page: one PDF page per month currently displayed on the screen.
 *
 * Each page is assembled as an off-screen HTML element, rasterised with html2canvas-pro and placed into the PDF with
 * jsPDF. Rendering the header and footer as HTML (instead of using PDF text) keeps all characters of all languages
 * intact. The two libraries are only loaded when the button is clicked.
 *
 * The button (#btnPrintPdf) carries its configuration in data attributes (see year.twig and calendarviewpagemenu.twig):
 *   data-pdf-mode      "year" | "months"
 *   data-pdf-title     Page title (year mode only; month pages take it from .cal-month-block[data-pdf-title])
 *   data-pdf-subtitle  Header information line
 *   data-pdf-filename  File name of the PDF
 *   data-pdf-footer    Footer text with %s for the timestamp
 *   data-pdf-pagelabel Page label with two %s (page, pages)
 *   data-pdf-creating  Overlay message while the PDF is created
 *   data-pdf-error     Message in case of failure
 *   data-pdf-libs      Comma separated list of library URLs
 */
(function () {
  'use strict';

  // A4 landscape at 96 dpi
  var PAGE_W = 1123;
  var PAGE_H = 794;
  var PAGE_MARGIN = 28;
  var CAPTURE_SCALE = 3;
  var MAX_CONTENT_SCALE = 1.6;
  var PDF_W_MM = 297;
  var PDF_H_MM = 210;

  var busy = false;

  function pad(n) {
    return (n < 10 ? '0' : '') + n;
  }

  /**
   * Timestamp for the footer, e.g. "2026-12-01 20:57" (browser time).
   */
  function timestamp() {
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }

  /**
   * Replaces the first "%s" with each given value in turn.
   */
  function sprintf(text, values) {
    values.forEach(function (v) {
      text = text.replace('%s', function () { return v; });
    });
    return text;
  }

  function loadScript(src) {
    return new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = src;
      s.onload = resolve;
      s.onerror = function () { reject(new Error('Could not load ' + src)); };
      document.head.appendChild(s);
    });
  }

  function ensureLibraries(urls) {
    var jobs = [];
    if (!window.html2canvas && urls[0]) {
      jobs.push(loadScript(urls[0]));
    }
    if (!(window.jspdf && window.jspdf.jsPDF) && urls[1]) {
      jobs.push(loadScript(urls[1]));
    }
    return Promise.all(jobs);
  }

  function el(tag, css, text) {
    var e = document.createElement(tag);
    if (css) e.style.cssText = css;
    if (text !== undefined) e.textContent = text;
    return e;
  }

  /**
   * Shows or hides the application's loading overlay.
   */
  function overlay(show, message) {
    var o = document.getElementById('tcn-loading-overlay');
    if (!o) return;
    var p = o.querySelector('p');
    if (show) {
      if (p) {
        o.dataset.origText = p.textContent;
        if (message) p.textContent = message;
      }
      o.style.display = 'flex';
    } else {
      if (p && o.dataset.origText !== undefined) p.textContent = o.dataset.origText;
      o.style.display = 'none';
    }
  }

  /**
   * Resolves as soon as no lazy-loaded month placeholder is left on the page (or after the timeout).
   */
  function waitForMonths(timeoutMs) {
    return new Promise(function (resolve) {
      var started = Date.now();
      (function check() {
        if (!document.querySelector('.cal-month-placeholder') || Date.now() - started > timeoutMs) {
          resolve();
        } else {
          setTimeout(check, 250);
        }
      }());
    });
  }

  /**
   * Natural pixel width of a source element, including tables that are wider than their scroll container.
   */
  function naturalWidth(src) {
    var w = src.getBoundingClientRect().width;
    src.querySelectorAll('table').forEach(function (t) {
      w = Math.max(w, t.offsetWidth);
    });
    return Math.ceil(w);
  }

  /**
   * Clones a calendar element for the PDF page and strips screen-only decoration.
   */
  function cloneForPdf(src, width) {
    var clone = src.cloneNode(true);
    clone.querySelectorAll('script, .tooltip').forEach(function (n) { n.remove(); });
    var wrappers = [clone].concat(Array.prototype.slice.call(clone.querySelectorAll('div.table, div[class^="table"], .year-wrapper')));
    wrappers.forEach(function (w) {
      w.style.boxShadow = 'none';
      w.style.overflow = 'visible';
      w.style.maxWidth = 'none';
    });
    clone.style.width = width + 'px';
    return clone;
  }

  /**
   * Builds one off-screen PDF page. Returns the page element (to be rasterised).
   */
  function buildPage(stage, cfg) {
    var page = el('div',
      'width:' + PAGE_W + 'px;height:' + PAGE_H + 'px;box-sizing:border-box;padding:' + PAGE_MARGIN + 'px;background:#fff;color:#212529;' +
      'display:flex;flex-direction:column;overflow:hidden;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;');
    page.className = 'tcn-pdf-page';
    page.setAttribute('data-bs-theme', 'light');

    // Header
    var header = el('div', 'display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #343a40;padding-bottom:8px;margin-bottom:14px;flex:0 0 auto;');
    var left = el('div');
    left.appendChild(el('div', 'font-size:26px;font-weight:700;line-height:1.2;', cfg.title));
    if (cfg.subtitle) {
      left.appendChild(el('div', 'font-size:14px;color:#495057;margin-top:3px;', cfg.subtitle));
    }
    header.appendChild(left);
    header.appendChild(el('div', 'font-size:15px;font-weight:600;color:#6c757d;', 'TeamCal Neo'));
    page.appendChild(header);

    // Body (content is scaled to fit below)
    var body = el('div', 'flex:1 1 auto;min-height:0;position:relative;');
    var fit = el('div', 'position:absolute;left:0;top:0;transform-origin:top left;');
    fit.style.width = cfg.width + 'px';
    fit.appendChild(cfg.content);
    body.appendChild(fit);
    page.appendChild(body);

    // Footer
    var footer = el('div', 'display:flex;justify-content:space-between;border-top:1px solid #adb5bd;padding-top:6px;margin-top:12px;font-size:12px;color:#6c757d;flex:0 0 auto;');
    footer.appendChild(el('span', '', cfg.footer));
    footer.appendChild(el('span', '', cfg.pageLabel));
    page.appendChild(footer);

    stage.appendChild(page);

    // Scale the content to fit the body area (centered horizontally)
    var availW = body.clientWidth;
    var availH = body.clientHeight;
    var w = fit.offsetWidth || cfg.width;
    var h = fit.offsetHeight || 1;
    var scale = Math.min(availW / w, availH / h, MAX_CONTENT_SCALE);
    fit.style.transform = 'scale(' + scale + ')';
    fit.style.left = Math.max(0, (availW - w * scale) / 2) + 'px';

    return page;
  }

  /**
   * Collects the pages to render from the current screen.
   */
  function collectPages(btn) {
    var mode = btn.dataset.pdfMode;
    var subtitle = btn.dataset.pdfSubtitle || '';
    var list = [];
    if (mode === 'year') {
      var table = document.querySelector('.year-wrapper') || document.querySelector('table.year');
      if (table) {
        list.push({
          src: table,
          title: btn.dataset.pdfTitle || '',
          subtitle: subtitle,
          width: Math.max(naturalWidth(table), 1000)
        });
      }
    } else {
      document.querySelectorAll('.cal-month-block').forEach(function (block) {
        list.push({
          src: block,
          title: block.dataset.pdfTitle || '',
          subtitle: subtitle,
          width: Math.max(naturalWidth(block), 600)
        });
      });
    }
    return list;
  }

  function createPdf(btn) {
    var libs = (btn.dataset.pdfLibs || '').split(',');
    var footerText = sprintf(btn.dataset.pdfFooter || 'Created by TeamCal Neo on %s', [timestamp()]);
    var pageLabelTpl = btn.dataset.pdfPagelabel || 'Page %s of %s';
    var stage = null;

    return waitForMonths(60000)
      .then(function () { return ensureLibraries(libs); })
      .then(function () { return document.fonts && document.fonts.ready; })
      .then(function () {
        var pages = collectPages(btn);
        if (!pages.length) {
          throw new Error('Nothing to export');
        }

        stage = el('div', 'position:absolute;left:-30000px;top:0;width:' + PAGE_W + 'px;pointer-events:none;');
        // html2canvas does not paint the row borders (<tr>) that Bootstrap's .table-bordered uses for the horizontal
        // lines, so draw all grid lines on the cells instead. Inline styles (e.g. the split-month divider) still win.
        var style = document.createElement('style');
        style.textContent = '.tcn-pdf-page table.table-bordered th, .tcn-pdf-page table.table-bordered td {' +
          'border-width:1px;border-style:solid;border-color:#c4c8cc;}';
        stage.appendChild(style);
        document.body.appendChild(stage);

        var pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4', compress: true });
        var chain = Promise.resolve();

        pages.forEach(function (p, i) {
          chain = chain.then(function () {
            var page = buildPage(stage, {
              title: p.title,
              subtitle: p.subtitle,
              width: p.width,
              content: cloneForPdf(p.src, p.width),
              footer: footerText,
              pageLabel: sprintf(pageLabelTpl, [String(i + 1), String(pages.length)])
            });
            return window.html2canvas(page, {
              scale: CAPTURE_SCALE,
              backgroundColor: '#ffffff',
              useCORS: true,
              logging: false,
              onclone: function (doc) {
                // Always print with the light theme, whatever the screen shows
                doc.documentElement.setAttribute('data-bs-theme', 'light');
              }
            }).then(function (canvas) {
              if (i > 0) pdf.addPage('a4', 'landscape');
              pdf.addImage(canvas.toDataURL('image/jpeg', 0.95), 'JPEG', 0, 0, PDF_W_MM, PDF_H_MM, undefined, 'FAST');
              stage.removeChild(page);
            });
          });
        });

        return chain.then(function () {
          pdf.save(btn.dataset.pdfFilename || 'teamcal-neo.pdf');
        });
      })
      .then(function () {
        if (stage) stage.remove();
      }, function (err) {
        if (stage) stage.remove();
        throw err;
      });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('btnPrintPdf');
    if (!btn) return;

    btn.addEventListener('click', function (e) {
      e.preventDefault();
      if (busy) return;
      busy = true;
      btn.disabled = true;
      overlay(true, btn.dataset.pdfCreating);

      createPdf(btn)
        .catch(function (err) {
          if (window.console) console.error('PDF export failed:', err);
          window.alert(btn.dataset.pdfError || 'The PDF could not be created.');
        })
        .then(function () {
          busy = false;
          btn.disabled = false;
          overlay(false);
        });
    });
  });
}());
