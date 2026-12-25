/* Minimal progressive enhancements; oat.ink components handle menus and uploads. */
(function () {
  'use strict';

  // Language selector dropdowns (dynamic locales) navigate on change and keep
  // the current path + query parameters, including after MuJS SPA navigation
  // (header/footer live outside #app and must be refreshed in place).
  function localeSwitchUrl(code, baseHref) {
    var url = new URL(baseHref || window.location.href, window.location.origin);
    url.searchParams.set('lang', code);
    return url.pathname + url.search;
  }

  function refreshLanguageSelectors(baseHref) {
    document.querySelectorAll('[data-language-switch]').forEach(function (select) {
      var selected = select.querySelector('option[selected]');
      var selectedCode = selected ? selected.getAttribute('data-locale') : null;
      if (!selectedCode) {
        selectedCode = document.documentElement.getAttribute('lang') || '';
      }
      select.querySelectorAll('option').forEach(function (option) {
        var code = option.getAttribute('data-locale');
        if (!code) {
          try {
            code = new URL(option.value, window.location.origin).searchParams.get('lang');
          } catch (e) {
            code = '';
          }
          if (code) {
            option.setAttribute('data-locale', code);
          }
        }
        if (code) {
          option.value = localeSwitchUrl(code, baseHref);
          option.selected = code === selectedCode;
        }
      });
    });
  }

  refreshLanguageSelectors();
  document.addEventListener('mu:after-render', function (event) {
    var finalUrl = event && event.detail && event.detail.finalUrl ? event.detail.finalUrl : null;
    refreshLanguageSelectors(finalUrl);
  });
  window.addEventListener('popstate', function () {
    refreshLanguageSelectors();
  });
  document.querySelectorAll('[data-language-switch]').forEach(function (select) {
    select.addEventListener('change', function () {
      var option = select.options[select.selectedIndex];
      var code = option ? option.getAttribute('data-locale') : null;
      if (!code && option) {
        try {
          code = new URL(option.value, window.location.origin).searchParams.get('lang');
        } catch (e) {
          code = null;
        }
      }
      if (code) {
        window.location.href = localeSwitchUrl(code);
      } else if (select.value) {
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

  // ---- Trix editor customization -------------------------------------------
  // Remove the attachment button; allow only raster image attachments and
  // upload them via AJAX to storage. Add custom toolbar buttons for editing
  // the HTML source and inserting an image from a local upload.
  var TRIX_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
  var trixFallbackLabels = {
    source: 'HTML source',
    source_hint: 'Edit the HTML source, then click HTML source again to return to the editor.',
    insert_image: 'Insert image',
    invalid_image: 'The image must be a PNG, JPEG, GIF or WebP file.',
    upload_failed: 'Image upload failed.',
    align_left: 'Align left',
    align_center: 'Align center',
    align_right: 'Align right',
    align_justify: 'Justify'
  };
  var TRIX_ALIGNMENTS = {
    left: { attr: 'alignLeft', cls: 'align-left' },
    center: { attr: 'alignCenter', cls: 'align-center' },
    right: { attr: 'alignRight', cls: 'align-right' },
    justify: { attr: 'alignJustify', cls: 'align-justify' }
  };
  function configureTrixAlignment() {
    var T = window.Trix;
    if (!T || !T.config || !T.config.blockAttributes) {
      return;
    }
    var attributes = T.config.blockAttributes;
    if (!attributes.default) {
      attributes.default = { tagName: 'div', parse: false };
    }
    var existing = Array.isArray(attributes.default.htmlAttributes)
      ? attributes.default.htmlAttributes.slice()
      : [];
    if (existing.indexOf('class') === -1) {
      existing.push('class');
    }
    attributes.default.htmlAttributes = existing;
    Object.keys(TRIX_ALIGNMENTS).forEach(function (align) {
      var spec = TRIX_ALIGNMENTS[align];
      if (!attributes[spec.attr]) {
        attributes[spec.attr] = {
          tagName: 'div',
          htmlAttributes: ['class'],
          test: function (element) {
            return !!(element && element.classList && element.classList.contains(spec.cls));
          }
        };
      }
    });
  }
  function createTrixAlignButton(align, title) {
    var spec = TRIX_ALIGNMENTS[align];
    var button = createTrixToolbarButton('x-align-' + align, 'trix-button--align-' + align, '', title);
    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('width', '16');
    svg.setAttribute('height', '16');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'currentColor');
    svg.setAttribute('aria-hidden', 'true');
    var rows = [
      { y: 4, x: 3, w: 18 },
      { y: 9, x: align === 'right' ? 9 : (align === 'center' ? 6 : 3), w: 12 },
      { y: 14, x: 3, w: align === 'justify' ? 18 : 18 },
      { y: 19, x: align === 'right' ? 9 : (align === 'center' ? 6 : 3), w: 12 }
    ];
    if (align === 'justify') {
      rows = [
        { y: 4, x: 3, w: 18 },
        { y: 9, x: 3, w: 18 },
        { y: 14, x: 3, w: 18 },
        { y: 19, x: 3, w: 18 }
      ];
    }
    rows.forEach(function (row) {
      var rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
      rect.setAttribute('x', String(row.x));
      rect.setAttribute('y', String(row.y));
      rect.setAttribute('width', String(row.w));
      rect.setAttribute('height', '2');
      rect.setAttribute('rx', '1');
      svg.appendChild(rect);
    });
    button.appendChild(svg);
    return button;
  }
  function updateTrixAlignmentButtons(editor) {
    if (!editor || !editor.editor || !editor.toolbarElement) {
      return;
    }
    var range = editor.editor.getSelectedRange();
    var doc = editor.editor.getDocument();
    var block = range && doc ? doc.getBlockAtPosition(range[0]) : null;
    var active = block && typeof block.getAttributes === 'function' ? block.getAttributes() : [];
    Object.keys(TRIX_ALIGNMENTS).forEach(function (align) {
      var spec = TRIX_ALIGNMENTS[align];
      var button = editor.toolbarElement.querySelector('.trix-button--align-' + align);
      if (button) {
        button.classList.toggle('trix-active', active.indexOf(spec.attr) !== -1);
      }
    });
  }
  function setTrixAlignment(editor, align) {
    var spec = TRIX_ALIGNMENTS[align];
    if (!spec || !editor.editor) {
      return;
    }
    var range = editor.editor.getSelectedRange();
    if (!range) {
      return;
    }
    var doc = editor.editor.getDocument();
    var targets = [];
    var position = 0;
    doc.getBlocks().forEach(function (block) {
      var length = block.getLength();
      var start = position;
      var end = position + length;
      var hit = range[0] === range[1]
        ? (range[0] >= start && range[0] < end)
        : (range[0] < end && range[1] > start);
      if (hit) {
        targets.push(start);
      }
      position += length;
    });
    if (!targets.length) {
      targets.push(Math.max(0, Math.min(range[0], doc.getLength() - 1)));
    }
    var savedRange = range.slice();
    targets.forEach(function (start) {
      editor.editor.setSelectedRange([start, start]);
      Object.keys(TRIX_ALIGNMENTS).forEach(function (candidate) {
        var attr = TRIX_ALIGNMENTS[candidate].attr;
        if (editor.editor.attributeIsActive(attr)) {
          editor.editor.deactivateAttribute(attr);
        }
      });
      editor.editor.activateAttribute(spec.attr);
      editor.editor.setHTMLAtributeAtPosition(start, 'class', spec.cls);
    });
    editor.editor.setSelectedRange(savedRange);
    updateTrixAlignmentButtons(editor);
  }
  function getTrixLabels(editor) {
    var labels = {};
    try {
      labels = JSON.parse(editor.getAttribute('data-trix-labels') || '{}');
    } catch (e) {
      labels = {};
    }
    return Object.assign({}, trixFallbackLabels, labels);
  }
  function notifyTrixError(message) {
    if (window.ot && typeof window.ot.toast === 'function') {
      window.ot.toast(message, '', { variant: 'danger' });
    } else {
      window.alert(message);
    }
  }
  function createTrixToolbarButton(action, className, text, title) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'trix-button ' + className;
    button.setAttribute('data-trix-action', action);
    button.setAttribute('tabindex', '-1');
    button.title = title;
    button.setAttribute('aria-label', title);
    button.textContent = text;
    return button;
  }
  function trixSourceState(editor) {
    if (editor._trixSource) {
      return editor._trixSource;
    }
    var labels = getTrixLabels(editor);
    var wrap = document.createElement('div');
    wrap.className = 'trix-source-wrap';
    wrap.hidden = true;
    var textarea = document.createElement('textarea');
    textarea.className = 'trix-source-editor';
    textarea.rows = 14;
    textarea.spellcheck = false;
    textarea.setAttribute('aria-label', labels.source);
    var hint = document.createElement('small');
    hint.className = 'trix-source-hint';
    hint.textContent = labels.source_hint;
    wrap.appendChild(textarea);
    wrap.appendChild(hint);
    editor.parentNode.insertBefore(wrap, editor.nextSibling);
    var state = { wrap: wrap, textarea: textarea, button: null };
    editor._trixSource = state;
    var form = editor.closest('form');
    if (form && !form._trixSourceSubmitBound) {
      form._trixSourceSubmitBound = true;
      form.addEventListener('submit', function () {
        form.querySelectorAll('trix-editor').forEach(function (ed) {
          var st = ed._trixSource;
          if (st && !st.wrap.hidden) {
            var html = st.textarea.value;
            if (ed.editor && typeof ed.editor.loadHTML === 'function') {
              ed.editor.loadHTML(html);
            }
            if (ed.inputElement) {
              ed.inputElement.value = html;
            }
          }
        });
      });
    }
    return state;
  }
  function closeTrixSource(editor, state) {
    var html = state.textarea.value;
    if (editor.editor && typeof editor.editor.loadHTML === 'function') {
      editor.editor.loadHTML(html);
    }
    if (editor.inputElement) {
      editor.inputElement.value = html;
    }
    state.wrap.hidden = true;
    editor.hidden = false;
    if (state.button) {
      state.button.classList.remove('trix-active');
    }
  }
  function toggleTrixSource(editor, button) {
    var state = trixSourceState(editor);
    state.button = button;
    if (state.wrap.hidden) {
      state.textarea.value = editor.inputElement ? editor.inputElement.value : (editor.value || '');
      state.wrap.hidden = false;
      editor.hidden = true;
      if (button) {
        button.classList.add('trix-active');
      }
      state.textarea.focus();
    } else {
      closeTrixSource(editor, state);
      editor.focus();
    }
  }
  function getTrixImageInput(editor) {
    var form = editor.closest('form');
    var input = form ? form.querySelector('.trix-image-upload-input') : null;
    if (!input) {
      input = document.createElement('input');
      input.type = 'file';
      input.className = 'trix-image-upload-input visually-hidden';
      input.accept = TRIX_IMAGE_TYPES.join(',');
      input.tabIndex = -1;
      input.setAttribute('aria-label', getTrixLabels(editor).insert_image);
      editor.parentNode.insertBefore(input, editor.nextSibling);
    }
    if (!input._trixBound) {
      input._trixBound = true;
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        input.value = '';
        if (!file) {
          return;
        }
        var labels = getTrixLabels(editor);
        if (TRIX_IMAGE_TYPES.indexOf(file.type) === -1) {
          notifyTrixError(labels.invalid_image);
          return;
        }
        if (editor.editor && typeof editor.editor.insertFile === 'function') {
          editor.editor.insertFile(file);
        }
      });
    }
    return input;
  }
  function triggerTrixImageUpload(editor) {
    var input = getTrixImageInput(editor);
    input.click();
  }
  function setupTrixEditor(editor) {
    var toolbar = editor.toolbarElement;
    if (!toolbar) {
      return;
    }
    configureTrixAlignment();
    getTrixImageInput(editor);
    toolbar.querySelectorAll('.trix-button--icon-attach').forEach(function (button) {
      button.remove();
    });
    var fileTools = toolbar.querySelector('.trix-button-group--file-tools');
    if (fileTools && !fileTools.querySelector('button')) {
      fileTools.remove();
    }
    if (toolbar.querySelector('.trix-button--html-source')) {
      return;
    }
    var labels = getTrixLabels(editor);
    var row = toolbar.querySelector('.trix-button-row');
    if (!row) {
      return;
    }
    var spacer = row.querySelector('.trix-button-group-spacer');
    var alignGroup = document.createElement('span');
    alignGroup.className = 'trix-button-group trix-button-group--alignment-tools';
    alignGroup.setAttribute('data-trix-button-group', 'alignment-tools');
    alignGroup.appendChild(createTrixAlignButton('left', labels.align_left));
    alignGroup.appendChild(createTrixAlignButton('center', labels.align_center));
    alignGroup.appendChild(createTrixAlignButton('right', labels.align_right));
    alignGroup.appendChild(createTrixAlignButton('justify', labels.align_justify));
    var group = document.createElement('span');
    group.className = 'trix-button-group trix-button-group--custom-tools';
    group.setAttribute('data-trix-button-group', 'custom-tools');
    group.appendChild(createTrixToolbarButton('x-html-source', 'trix-button--html-source', '</>', labels.source));
    group.appendChild(createTrixToolbarButton('x-insert-image', 'trix-button--insert-image', 'IMG', labels.insert_image));
    if (spacer) {
      row.insertBefore(alignGroup, spacer);
      row.insertBefore(group, spacer);
    } else {
      row.appendChild(alignGroup);
      row.appendChild(group);
    }
    updateTrixAlignmentButtons(editor);
  }
  document.addEventListener('trix-before-initialize', function () {
    configureTrixAlignment();
  });
  document.addEventListener('trix-selection-change', function (event) {
    if (event.target && event.target.tagName === 'TRIX-EDITOR') {
      updateTrixAlignmentButtons(event.target);
    }
  });
  document.addEventListener('trix-file-accept', function (event) {
    var file = event.file;
    if (file && TRIX_IMAGE_TYPES.indexOf(file.type) !== -1) {
      return;
    }
    event.preventDefault();
  });
  document.addEventListener('trix-initialize', function (event) {
    if (event.target && event.target.tagName === 'TRIX-EDITOR') {
      setupTrixEditor(event.target);
    }
  });
  document.addEventListener('trix-action-invoke', function (event) {
    var editor = event.target;
    if (!editor || editor.tagName !== 'TRIX-EDITOR') {
      return;
    }
    var detail = event.detail || {};
    var actionName = event.actionName || detail.actionName;
    var invokingElement = event.invokingElement || detail.invokingElement;
    if (actionName === 'x-html-source') {
      event.preventDefault();
      toggleTrixSource(editor, invokingElement);
    } else if (actionName === 'x-insert-image') {
      event.preventDefault();
      triggerTrixImageUpload(editor);
    } else if (actionName && actionName.indexOf('x-align-') === 0) {
      event.preventDefault();
      setTrixAlignment(editor, actionName.slice('x-align-'.length));
    }
  });
  document.addEventListener('trix-attachment-add', function (event) {
    var attachment = event.attachment;
    var editor = event.target;
    if (!attachment || !attachment.file || !editor || editor.tagName !== 'TRIX-EDITOR') {
      return;
    }
    var file = attachment.file;
    var labels = getTrixLabels(editor);
    if (TRIX_IMAGE_TYPES.indexOf(file.type) === -1) {
      if (typeof attachment.remove === 'function') {
        attachment.remove();
      }
      notifyTrixError(labels.invalid_image);
      return;
    }
    var uploadUrl = editor.getAttribute('data-trix-upload-url') || '/admin/trix-upload';
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var formData = new FormData();
    formData.append('file', file);
    var xhr = new XMLHttpRequest();
    function fail(message) {
      if (typeof attachment.remove === 'function') {
        attachment.remove();
      }
      notifyTrixError(message || labels.upload_failed);
    }
    xhr.open('POST', uploadUrl, true);
    if (tokenMeta) {
      xhr.setRequestHeader('X-CSRF-Token', tokenMeta.getAttribute('content') || '');
    }
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    if (xhr.upload && typeof attachment.setUploadProgress === 'function') {
      xhr.upload.addEventListener('progress', function (progressEvent) {
        if (progressEvent.lengthComputable) {
          attachment.setUploadProgress(progressEvent.loaded / progressEvent.total);
        }
      });
    }
    xhr.addEventListener('load', function () {
      if (xhr.status >= 200 && xhr.status < 300) {
        var data = null;
        try {
          data = JSON.parse(xhr.responseText);
        } catch (e) {
          data = null;
        }
        if (data && typeof data.url === 'string' && data.url !== '') {
          attachment.setAttributes({ url: data.url, href: data.href || data.url });
          if (typeof attachment.setUploadProgress === 'function') {
            attachment.setUploadProgress(1);
          }
        } else {
          fail();
        }
      } else {
        var errorData = null;
        try {
          errorData = JSON.parse(xhr.responseText);
        } catch (e) {
          errorData = null;
        }
        fail(errorData && errorData.error ? errorData.error : null);
      }
    });
    xhr.addEventListener('error', function () {
      fail();
    });
    xhr.send(formData);
  });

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
