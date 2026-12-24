/* BLUE ZONE themed confirmation dialog.
 *
 * Replaces the browser's confirm(), which renders as a plain light system box
 * that ignores the admin theme. Every confirm in the admin goes through this:
 *
 *   forms:   <form data-confirm="Remove this override?">              (dark-aware, destructive button)
 *   buttons: <button data-confirm="..."> or <a data-confirm="...">
 *   code:    if (await bzConfirm('...', { confirmText: 'Delete' })) { ... }
 */
(function () {
  'use strict';

  var dialog = null;
  var resolver = null;

  var isArabic = function () {
    return document.documentElement.lang === 'ar' || document.documentElement.getAttribute('dir') === 'rtl';
  };

  function build() {
    if (dialog) return dialog;

    dialog = document.createElement('div');
    dialog.id = 'bz-confirm-dialog';
    dialog.className = 'modal-backdrop';
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-hidden', 'true');
    dialog.innerHTML = [
      '<div class="modal-dialog" role="document">',
      '  <div class="modal-header">',
      '    <h4 class="modal-title" style="display:flex;align-items:center;gap:.5rem;">',
      '      <i class="fa-solid fa-triangle-exclamation" style="color:#DC2626;"></i>',
      '      <span data-bz-confirm-title></span>',
      '    </h4>',
      '    <button type="button" class="btn btn-ghost btn-sm" data-bz-confirm-close aria-label="Close">',
      '      <i class="fa-solid fa-xmark"></i>',
      '    </button>',
      '  </div>',
      '  <div class="modal-body">',
      '    <p data-bz-confirm-message style="color:var(--color-text-secondary);margin:0;line-height:1.6;"></p>',
      '  </div>',
      '  <div class="modal-footer">',
      '    <button type="button" class="btn btn-secondary" data-bz-confirm-cancel></button>',
      '    <button type="button" class="btn btn-danger" data-bz-confirm-ok></button>',
      '  </div>',
      '</div>',
    ].join('');

    document.body.appendChild(dialog);

    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) settle(false);
      if (event.target.closest('[data-bz-confirm-cancel]')) settle(false);
      if (event.target.closest('[data-bz-confirm-close]')) settle(false);
      if (event.target.closest('[data-bz-confirm-ok]')) settle(true);
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && dialog.classList.contains('is-active')) settle(false);
    });

    return dialog;
  }

  function settle(answer) {
    if (!resolver) return;
    var done = resolver;
    resolver = null;
    dialog.classList.remove('is-active', 'active');
    dialog.setAttribute('aria-hidden', 'true');
    done(answer);
  }

  /**
   * @param {string} message
   * @param {{title?: string, confirmText?: string, cancelText?: string}} [options]
   * @returns {Promise<boolean>}
   */
  function bzConfirm(message, options) {
    options = options || {};
    var ar = isArabic();
    build();

    dialog.querySelector('[data-bz-confirm-title]').textContent =
      options.title || (ar ? 'تأكيد الإجراء' : 'Confirm Action');
    dialog.querySelector('[data-bz-confirm-message]').textContent = message || '';
    var ok = dialog.querySelector('[data-bz-confirm-ok]');
    var cancel = dialog.querySelector('[data-bz-confirm-cancel]');
    ok.textContent = options.confirmText || (ar ? 'تأكيد' : 'Confirm');
    cancel.textContent = options.cancelText || (ar ? 'إلغاء' : 'Cancel');

    dialog.classList.add('is-active');
    dialog.setAttribute('aria-hidden', 'false');
    // focus the safe choice: Enter must not destroy anything by accident
    cancel.focus();

    return new Promise(function (resolve) {
      resolver = resolve;
    });
  }

  window.bzConfirm = bzConfirm;

  // Forms: <form data-confirm="message">
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || form.tagName !== 'FORM' || !form.hasAttribute('data-confirm')) return;
    if (form.dataset.bzConfirmed === '1') {
      delete form.dataset.bzConfirmed;
      return;
    }
    event.preventDefault();
    event.stopImmediatePropagation();
    bzConfirm(form.getAttribute('data-confirm'), {
      title: form.getAttribute('data-confirm-title') || undefined,
      confirmText: form.getAttribute('data-confirm-label') || undefined,
    }).then(function (ok) {
      if (!ok) return;
      form.dataset.bzConfirmed = '1';
      if (typeof form.requestSubmit === 'function') form.requestSubmit();
      else form.submit();
    });
  }, true);

  // Links and buttons: <a data-confirm="..."> / <button data-confirm="...">
  document.addEventListener('click', function (event) {
    var el = event.target.closest('[data-confirm]');
    if (!el || el.tagName === 'FORM') return;
    if (el.dataset.bzConfirmed === '1') {
      delete el.dataset.bzConfirmed;
      return;
    }
    event.preventDefault();
    event.stopImmediatePropagation();
    bzConfirm(el.getAttribute('data-confirm'), {
      title: el.getAttribute('data-confirm-title') || undefined,
      confirmText: el.getAttribute('data-confirm-label') || undefined,
    }).then(function (ok) {
      if (!ok) return;
      el.dataset.bzConfirmed = '1';
      el.click();
    });
  }, true);
})();
