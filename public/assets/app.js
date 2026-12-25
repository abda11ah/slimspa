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

  // MuJS must not intercept admin pages, file downloads or XML/asset routes
  // (those are full-document/native navigations, not #app fragments). This also
  // covers links inserted through editable header/footer HTML.
  function isNativeOnlyUrl(href) {
    return /^\/admin(?:[/?#]|$)/.test(href)
      || /^\/downloads\/\d+\/file(?:[?#]|$)/.test(href)
      || /^\/(?:sitemap\.xml|site\/logo|assets\/)(?:[?#]|$)/.test(href);
  }
  document.addEventListener('click', function (event) {
    var anchor = event.target && event.target.closest ? event.target.closest('a[href]') : null;
    if (!anchor) {
      return;
    }
    var href = anchor.getAttribute('href') || '';
    if (isNativeOnlyUrl(href)) {
      event.stopImmediatePropagation();
    }
  }, true);
  document.addEventListener('submit', function (event) {
    var form = event.target;
    var action = form && form.getAttribute ? (form.getAttribute('action') || '') : '';
    if (/^\/admin(?:[/?#]|$)/.test(action)) {
      event.stopImmediatePropagation();
    }
  }, true);

  // New article/page/category forms: suggest a unique slug via AJAX when the
  // title loses focus. A manually edited slug is preserved.
  document.querySelectorAll('form[data-slug-autocomplete]').forEach(function (form) {
    var title = form.querySelector('#title') || form.querySelector('#name');
    var slug = form.querySelector('#slug');
    if (!title || !slug) {
      return;
    }
    var pending = null;
    slug.addEventListener('input', function () {
      if (slug.value !== (slug.dataset.autoSlug || '')) {
        slug.dataset.manual = 'true';
      }
    });
    title.addEventListener('blur', function () {
      var value = title.value.trim();
      if (!value) {
        return;
      }
      var manuallyEdited = slug.dataset.manual === 'true'
        && slug.value !== ''
        && slug.value !== (slug.dataset.autoSlug || '');
      if (manuallyEdited) {
        return;
      }
      if (pending && pending.abort) {
        pending.abort();
      }
      pending = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var endpoint = form.getAttribute('data-slug-autocomplete') || '';
      var url = new URL(endpoint, window.location.origin);
      url.searchParams.set('title', value);
      fetch(url.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal: pending ? pending.signal : undefined
      })
        .then(function (response) {
          return response.ok ? response.json() : null;
        })
        .then(function (data) {
          if (!data || typeof data.slug !== 'string' || data.slug === '') {
            return;
          }
          slug.value = data.slug;
          slug.dataset.autoSlug = data.slug;
          delete slug.dataset.manual;
          slug.dispatchEvent(new Event('input', { bubbles: true }));
          slug.dispatchEvent(new Event('change', { bubbles: true }));
        })
        .catch(function () {});
    });
  });
})();
