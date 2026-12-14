/*
 * fiscal-year-form.js — live (AJAX) validation for the Add / Edit Fiscal Year forms.
 *
 * The form needs: id="fyForm", data-validate-url="…", data-id="<record id or empty>".
 * Each field's message element: <div class="invalid-feedback" data-error-for="<field name>">.
 *
 * Load AFTER bs-date.js: the date fields are hidden AD inputs, and the visible
 * BS picker is the text input right before each of them.
 * The server re-checks everything on submit, so this is only for user feedback.
 */
(function () {
  'use strict';

  var FIELDS = ['fy', 'fy_startdate', 'fy_enddate', 'fy_status'];
  var FY_RE = /^[0-9]{2}\/[0-9]{2}$/;

  function init() {
    var form = document.getElementById('fyForm');
    if (!form) return;

    var url = form.dataset.validateUrl;
    var recordId = form.dataset.id || '';
    var originalFy = (form.elements['fy'].value || '').trim();
    var submitBtn = form.querySelector('button[type="submit"]');
    var touched = {};
    var lastErrors = {};
    var seq = 0;          // ignore out-of-order AJAX replies
    var timer = null;
    var submitting = false;

    function input(name) { return form.elements[name]; }

    // The element the user sees (for dates: the BS picker before the hidden AD input)
    function visible(name) {
      var el = input(name);
      if (el && el.type === 'hidden' && el.previousElementSibling &&
          el.previousElementSibling.classList.contains('bs-date-input')) {
        return el.previousElementSibling;
      }
      return el;
    }

    function feedback(name) { return form.querySelector('[data-error-for="' + name + '"]'); }

    function show(name, message) {
      var el = visible(name), fb = feedback(name);
      if (!el) return;
      el.classList.toggle('is-invalid', !!message);
      el.classList.toggle('is-valid', !message);
      if (fb) { fb.textContent = message || ''; fb.style.display = message ? 'block' : 'none'; }
    }

    function render(errors, all) {
      FIELDS.forEach(function (f) {
        if (all || touched[f]) show(f, errors[f] || '');
      });
    }

    // Instant checks that need no server round-trip
    function localErrors() {
      var e = {};
      var fy = (input('fy').value || '').trim();
      var unchanged = recordId !== '' && fy === originalFy;   // editing, name not changed: not re-checked
      if (fy === '') e.fy = 'Fiscal Year is required.';
      else if (!unchanged && !FY_RE.test(fy)) e.fy = 'Fiscal Year must be in the format NN/NN, e.g. 86/87 (two digits / two digits only).';

      var s = input('fy_startdate').value, en = input('fy_enddate').value;
      if (!s) e.fy_startdate = 'Start Date is required.';
      if (!en) e.fy_enddate = 'End Date is required.';
      else if (s && en <= s) e.fy_enddate = 'End Date must be after Start Date.';
      return e;
    }

    function remote() {
      var mine = ++seq;
      var data = new FormData(form);
      data.set('id', recordId);
      return fetch(url, {
        method: 'POST',
        body: data,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        credentials: 'same-origin'
      })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function (json) {
          if (mine !== seq) return null;           // a newer check has started
          lastErrors = json.errors || {};
          return json;
        });
    }

    function check(all) {
      var local = localErrors();
      render(local, all);
      clearTimeout(timer);
      timer = setTimeout(function () {
        remote().then(function (json) { if (json) render(lastErrors, all); })
          .catch(function () { /* network issue: server still validates on submit */ });
      }, 350);
    }

    // Fiscal year name: digits and "/" only, max 5 chars, then validate
    input('fy').addEventListener('input', function () {
      var clean = this.value.replace(/[^0-9\/]/g, '').slice(0, 5);
      if (clean !== this.value) this.value = clean;
      touched.fy = true;
      check(false);
    });
    input('fy').addEventListener('blur', function () { touched.fy = true; check(false); });

    // Dates: bs-date.js fires change on the hidden AD input when a date is picked/cleared
    ['fy_startdate', 'fy_enddate'].forEach(function (f) {
      input(f).addEventListener('change', function () {
        touched[f] = true;
        if (f === 'fy_startdate' && input('fy_enddate').value) touched.fy_enddate = true;
        check(false);
      });
    });

    input('fy_status').addEventListener('change', function () { touched.fy_status = true; check(false); });

    form.addEventListener('submit', function (ev) {
      if (submitting) return;                     // already validated, let it go
      ev.preventDefault();
      FIELDS.forEach(function (f) { touched[f] = true; });

      var local = localErrors();
      if (Object.keys(local).length) { render(local, true); focusFirst(local); return; }

      clearTimeout(timer);
      if (submitBtn) submitBtn.disabled = true;
      remote()
        .then(function (json) {
          // null = a newer live check replaced this reply; the server validates again on submit anyway
          if (!json || json.valid) { submitting = true; form.submit(); return; }
          render(lastErrors, true);
          focusFirst(lastErrors);
        })
        .catch(function () { submitting = true; form.submit(); })   // server validates anyway
        .finally(function () { if (submitBtn && !submitting) submitBtn.disabled = false; });
    });

    function focusFirst(errors) {
      for (var i = 0; i < FIELDS.length; i++) {
        if (errors[FIELDS[i]]) { var el = visible(FIELDS[i]); if (el) el.focus(); return; }
      }
    }

    // Errors returned by a normal (non-JS) submit: outline those fields too
    FIELDS.forEach(function (f) {
      var fb = feedback(f);
      if (fb && fb.textContent.trim()) { touched[f] = true; show(f, fb.textContent.trim()); }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
