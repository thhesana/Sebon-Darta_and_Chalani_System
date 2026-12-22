/*
 * bs-date.js — turns every <input type="date"> on the page into a Nepali (BS)
 * date picker, using the locally hosted Nepali Datepicker v5 (no CDN).
 *
 * The original input keeps its name/id and is turned into a hidden field that
 * always holds the AD date (YYYY-MM-DD), so controllers and the database are
 * unchanged. The user only sees and picks BS dates.
 *
 * Opt out for a single field with: <input type="date" data-no-bs>
 * Limit the latest selectable date with an AD max: <input type="date" max="2026-12-22">
 * Requires: vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js (+ .css)
 */
(function () {
  'use strict';

  var FMT = 'YYYY-MM-DD';

  function adToBs(ad) {
    if (!ad) return '';
    try { return NepaliFunctions.AD2BS(String(ad).substring(0, 10), FMT, FMT) || ''; }
    catch (e) { return ''; }
  }

  function bsToAd(bs) {
    if (!bs) return '';
    try { return NepaliFunctions.BS2AD(bs, FMT, FMT) || ''; }
    catch (e) { return ''; }
  }

  function pad(n) { return (n < 10 ? '0' : '') + n; }

  // Returns the AD date (YYYY-MM-DD) `days` away from `ad`; today if `ad` is empty
  function shiftAd(ad, days) {
    var d;
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(ad || '');
    if (m) {
      d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
      d.setUTCDate(d.getUTCDate() + days);
    } else {
      var now = new Date();
      d = new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));
    }
    return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate());
  }

  function setAd(adInput, ad) {
    adInput.value = ad;
    adInput.dispatchEvent(new Event('input', { bubbles: true }));
    adInput.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function upgrade(adInput) {
    if (adInput.dataset.bsUpgraded) return;
    adInput.dataset.bsUpgraded = '1';

    var locked = adInput.readOnly || adInput.disabled;

    var bsInput = document.createElement('input');
    bsInput.type = 'text';
    bsInput.className = adInput.className + ' bs-date-input';
    bsInput.placeholder = 'YYYY-MM-DD (BS)';
    bsInput.autocomplete = 'off';
    bsInput.readOnly = true;            // value comes only from the picker
    bsInput.value = adToBs(adInput.value);
    if (adInput.required) { bsInput.required = true; adInput.required = false; }
    if (adInput.disabled) bsInput.disabled = true;
    if (adInput.style.cssText) bsInput.style.cssText = adInput.style.cssText;

    // keep the AD field (name/id/value) for submission and existing scripts
    adInput.type = 'hidden';
    adInput.parentNode.insertBefore(bsInput, adInput);

    // labels pointing at the AD field should focus the visible BS field
    if (adInput.id) {
      document.querySelectorAll('label[for="' + adInput.id + '"]').forEach(function (lbl) {
        lbl.addEventListener('click', function (e) { e.preventDefault(); bsInput.focus(); });
      });
    }

    if (locked) return;

    bsInput.style.cursor = 'pointer';
    bsInput.style.backgroundColor = bsInput.style.backgroundColor || '#fff';

    // An AD `max` attribute (YYYY-MM-DD) on the original input disables later dates
    var maxAd = /^\d{4}-\d{2}-\d{2}$/.test(adInput.getAttribute('max') || '') ? adInput.getAttribute('max') : '';
    var pickerOptions = {
      dateFormat: FMT,
      language: 'nepali',
      miniEnglishDates: true
    };
    // The library opens an empty field at today only if minDate < today < maxDate
    // (strict), so maxDate is set one day past the limit and that day is disabled.
    var afterMaxBs = maxAd ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(adToBs(shiftAd(maxAd, 1))) : null;
    if (afterMaxBs) {
      var afterMax = { year: +afterMaxBs[1], month: +afterMaxBs[2], day: +afterMaxBs[3] };
      pickerOptions.maxDate = afterMax;
      pickerOptions.disableDates = [afterMax];
    }

    bsInput.NepaliDatePicker(Object.assign(pickerOptions, {
      onSelect: function (sel) {
        var bs = sel && sel.value ? sel.value : bsInput.value;
        setAd(adInput, bsToAd(bs));
      }
    }));

    bsInput.addEventListener('keydown', function (e) {
      // Backspace / Delete clears the date
      if (e.key === 'Backspace' || e.key === 'Delete') {
        e.preventDefault();
        bsInput.value = '';
        setAd(adInput, '');
        return;
      }
      // Arrow Up / Down moves the date by +1 / -1 day (starts from today if empty)
      if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
        e.preventDefault();
        var ad = shiftAd(adInput.value, e.key === 'ArrowUp' ? 1 : -1);
        if (maxAd && ad > maxAd) return;   // never step past the max date
        var bs = adToBs(ad);
        if (!bs) return;
        bsInput.value = bs;
        setAd(adInput, ad);
      }
    });
  }

  function init() {
    if (typeof NepaliFunctions === 'undefined' || !HTMLElement.prototype.NepaliDatePicker) {
      console.error('bs-date.js: Nepali Datepicker library not loaded');
      return;
    }
    document.querySelectorAll('input[type="date"]:not([data-no-bs])').forEach(upgrade);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
