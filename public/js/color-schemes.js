/*!
 * TeamCal Neo color scheme preview
 *
 * The server renders the effective scheme on <html data-color-scheme>, which
 * stays authoritative. This script only previews a newly selected scheme
 * before the settings form is saved and mirrors the choice to localStorage
 * for the acting user. It intentionally does not read localStorage on load,
 * so public pages always use the server-rendered global scheme.
 */

(() => {
  'use strict';

  const STORAGE_KEY = 'colorScheme';

  /**
   * Applies a scheme to the document for an immediate preview.
   *
   * @param {HTMLSelectElement} select - The color scheme select element.
   */
  const previewScheme = select => {
    const scheme = select.value;
    if (!scheme) {
      return;
    }
    document.documentElement.setAttribute('data-color-scheme', scheme);
    try {
      localStorage.setItem(STORAGE_KEY, scheme);
    } catch {
      // Private browsing or disabled storage: the preview still works.
    }
  };

  window.addEventListener('DOMContentLoaded', () => {
    const select = document.querySelector('select[name="sel_colorScheme"]');
    if (!select) {
      return;
    }
    select.addEventListener('change', () => previewScheme(select));
  });
})();
