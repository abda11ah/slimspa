/* Minimal progressive enhancements; oat.ink components handle menus and uploads. */
(function () {
  'use strict';

  // Language selector dropdowns (dynamic locales) navigate on change.
  document.querySelectorAll('[data-language-switch]').forEach(function (select) {
    select.addEventListener('change', function () {
      if (select.value) {
        window.location.href = select.value;
      }
    });
  });

  // Theme selector: instant preview only, persisted when the settings form is saved.
  var themeSelect = document.getElementById('theme');
  if (themeSelect) {
    themeSelect.addEventListener('change', function () {
      document.documentElement.setAttribute('data-theme', themeSelect.value);
    });
  }

  // Submenus are pure HTML <details>; close siblings/outside clicks minimally.
  document.addEventListener('click', function (event) {
    document.querySelectorAll('.nav-submenu[open]').forEach(function (details) {
      if (!details.contains(event.target)) {
        details.removeAttribute('open');
      }
    });
  });
})();
