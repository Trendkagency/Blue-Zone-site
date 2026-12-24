/* BLUE ZONE start/end date pairs.
 *
 * A pair is any form with two date inputs marked data-date-start / data-date-end.
 * The end date is never rewritten: when it is before the start date the field is
 * marked invalid, a message appears under it, and the form will not submit until
 * it is corrected.
 */
(function () {
  'use strict';

  function isArabic() {
    return document.documentElement.lang === 'ar' || document.documentElement.getAttribute('dir') === 'rtl';
  }

  function messageFor(end) {
    return end.getAttribute('data-date-end-message') ||
      (isArabic() ? 'تاريخ النهاية لا يمكن أن يكون قبل تاريخ البداية.' : 'The end date cannot be before the start date.');
  }

  function errorNode(end) {
    var next = end.nextElementSibling;
    if (next && next.classList && next.classList.contains('bz-date-error')) return next;
    var node = document.createElement('p');
    node.className = 'bz-date-error';
    node.setAttribute('role', 'alert');
    node.style.cssText = 'display:none;margin:.35rem 0 0;font-size:.75rem;font-weight:700;color:#DC2626;';
    end.insertAdjacentElement('afterend', node);
    return node;
  }

  function pairOf(el) {
    var form = el.form || el.closest('form') || document;
    return {
      start: form.querySelector('[data-date-start]'),
      end: form.querySelector('[data-date-end]'),
    };
  }

  function validate(end, focus) {
    var pair = pairOf(end);
    var start = pair.start;
    if (!start || !end) return true;

    var node = errorNode(end);
    var invalid = !!(start.value && end.value && end.value < start.value);

    if (invalid) {
      end.setCustomValidity(messageFor(end));
      end.setAttribute('aria-invalid', 'true');
      end.classList.add('is-invalid');
      node.textContent = messageFor(end);
      node.style.display = 'block';
      if (focus) end.focus();
      return false;
    }

    end.setCustomValidity('');
    end.removeAttribute('aria-invalid');
    end.classList.remove('is-invalid');
    node.textContent = '';
    node.style.display = 'none';
    return true;
  }

  document.addEventListener('change', function (event) {
    var el = event.target;
    if (!el || !el.matches || !el.matches('[data-date-start], [data-date-end]')) return;
    var pair = pairOf(el);
    if (pair.end) validate(pair.end, false);
  }, true);

  document.addEventListener('blur', function (event) {
    var el = event.target;
    if (el && el.matches && el.matches('[data-date-end]')) validate(el, false);
  }, true);

  // Block the submit rather than letting the server round-trip lose what he typed.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || form.tagName !== 'FORM') return;
    var end = form.querySelector('[data-date-end]');
    if (!end) return;
    if (!validate(end, true)) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);
})();
