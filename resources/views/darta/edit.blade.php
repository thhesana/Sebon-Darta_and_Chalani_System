@extends('layouts.app')

@section('title', 'Edit Darta #' . $record->DARTA_NUMBER . ' — SEBON')

@section('content')
<link href="{{ asset('vendor/select2/4.0.13/select2.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet" type="text/css">

<style>
/* Page-local aliases mapped onto the centralised theme tokens
   (public/css/theme.css) so this page's existing var(--x) usages stay
   valid while inheriting the app-wide palette/fonts. */
:root {
  --navy:      #0f2744;
  --navy-mid:  #17325c;
  --gold:      #c8922a;
  --amber:     #d97706;
  --amber-dk:  #b45309;
  --cream:     var(--ground);
  --cream-dk:  var(--line-soft);
  --red:       var(--danger);
  --red-lt:    var(--danger-bg);
  --text:      var(--ink);
  --muted:     var(--ink-muted);
  --border:    var(--line);
  --white:     var(--surface);
  --shadow:    0 4px 24px rgba(15,32,68,.10);
  --radius:    var(--r);
  --radius-sm: var(--r-sm);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: var(--ff-body);
  background: var(--cream);
  color: var(--text);
  min-height: 100vh;
}

.page-wrapper {
  max-width: 800px;
  margin: 0 auto;
  padding: 2rem 1.5rem 4rem;
}

.breadcrumb {
  display: flex; align-items: center; gap: .4rem;
  font-size: .8rem; color: var(--muted); margin-bottom: 1.75rem;
}
.breadcrumb a { color: var(--navy); text-decoration: none; font-weight: 500; }
.breadcrumb a:hover { text-decoration: underline; }
.breadcrumb-sep { color: var(--border); }

.page-heading { margin-bottom: 1.5rem; }
.page-title {
  font-size: 1.55rem; font-weight: 700; color: var(--navy);
  display: flex; align-items: center; gap: .6rem;
}
.page-title-accent {
  display: inline-block; width: 4px; height: 1.3em;
  background: var(--amber); border-radius: 3px; flex-shrink: 0;
}
.page-subtitle { font-size: .875rem; color: var(--muted); margin-top: .35rem; }

.info-banner {
  background: linear-gradient(100deg, var(--navy) 0%, var(--navy-mid) 100%);
  border-radius: var(--radius); padding: 1.1rem 1.4rem; margin-bottom: 1.75rem;
  display: flex; align-items: center; flex-wrap: wrap; gap: .75rem;
  box-shadow: var(--shadow); position: relative; overflow: hidden;
}
.info-banner::before {
  content: ''; position: absolute; left: 0; top: 0; bottom: 0;
  width: 4px; background: var(--gold);
}
.ib-divider {
  width: 1px; height: 36px; background: rgba(255,255,255,.15);
  margin: 0 1.25rem; flex-shrink: 0;
}
.ib-item { display: flex; flex-direction: column; gap: .2rem; }
.ib-label {
  font-size: .65rem; text-transform: uppercase; letter-spacing: .1em;
  color: rgba(255,255,255,.45); font-weight: 600;
}
.ib-value {
  font-family: var(--ff-mono); font-size: .88rem;
  font-weight: 600; color: #fff;
}

.alert-db {
  background: #fee2e2; color: #7f1d1d; border: 1px solid #fca5a5;
  border-left: 4px solid var(--red); border-radius: var(--radius);
  padding: .9rem 1.1rem; font-size: .875rem; font-weight: 500;
  margin-bottom: 1.5rem; display: flex; align-items: flex-start;
  gap: .5rem; line-height: 1.55;
}

.card {
  background: var(--white); border: 1px solid var(--border);
  border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden;
}
.card-body { padding: 1.75rem 2rem; }

.section-label {
  display: flex; align-items: center; gap: .6rem;
  font-size: .7rem; font-weight: 700; letter-spacing: .1em;
  text-transform: uppercase; color: var(--gold);
  margin-bottom: 1.1rem; margin-top: 1.75rem;
}
.section-label:first-child { margin-top: 0; }
.section-label::after {
  content: ''; flex: 1; height: 1px; background: var(--cream-dk);
}

.form-grid { display: grid; gap: 1.1rem; }
.grid-2    { grid-template-columns: 1fr 1fr; }
.grid-1    { grid-template-columns: 1fr; }

.field { display: flex; flex-direction: column; gap: .35rem; }
.field-label {
  font-size: .78rem; font-weight: 600; color: var(--navy);
  display: flex; align-items: center; gap: .25rem;
}
.req { color: var(--red); font-size: .8rem; }

.field-input,
.field-select,
.field-textarea {
  width: 100%; border: 1.5px solid var(--border); border-radius: 8px;
  padding: .6rem .85rem; font-size: .9rem; font-family: inherit;
  background: var(--cream); color: var(--text); outline: none;
  transition: border-color .18s, box-shadow .18s, background .18s;
  -webkit-appearance: none;
}
.field-input:hover,
.field-select:hover,
.field-textarea:hover  { border-color: #b8b0a5; }

.field-input:focus,
.field-select:focus,
.field-textarea:focus  {
  border-color: var(--amber);
  box-shadow: 0 0 0 3px rgba(217,119,6,.12);
  background: var(--white);
}
.field-textarea { resize: vertical; min-height: 96px; line-height: 1.55; }

.field.is-error .field-input,
.field.is-error .field-select,
.field.is-error .field-textarea { border-color: var(--red); background: var(--red-lt); }

.field-error-msg {
  font-size: .76rem; color: var(--red);
  display: flex; align-items: center; gap: .3rem; font-weight: 500;
}
.field-hint  { font-size: .74rem; color: var(--muted); line-height: 1.4; }
.field-msg   { font-size: .74rem; color: var(--muted); line-height: 1.4; }

.field-readonly {
  background: var(--cream-dk); border: 1.5px solid var(--border);
  border-radius: 8px; padding: .6rem .85rem; font-size: .9rem;
  color: var(--muted); font-family: var(--ff-mono);
}

.bs-display {
  display: inline-flex; align-items: center; gap: .4rem;
  background: var(--navy); color: #fff;
  border-radius: 999px; padding: .28rem .85rem .28rem .55rem;
  font-size: .78rem; font-family: var(--ff-mono);
  font-weight: 500; width: fit-content;
  transition: background .2s; margin-top: .1rem;
}
.bs-display.empty { background: var(--cream-dk); color: var(--muted); }
.bs-icon  { font-size: .82rem; line-height: 1; }
.bs-label {
  font-size: .62rem; letter-spacing: .08em;
  text-transform: uppercase; opacity: .6; font-weight: 700;
}

.autocomplete-wrap { position: relative; }
.suggest-list {
  position: absolute; top: 100%; left: 0; right: 0;
  background: var(--white); border: 1.5px solid var(--amber);
  border-top: none; border-radius: 0 0 8px 8px;
  box-shadow: var(--shadow); z-index: 999;
  max-height: 220px; overflow-y: auto;
  list-style: none; padding: .25rem 0; margin: 0;
}
.suggest-list li {
  padding: .55rem 1rem; font-size: .875rem; color: var(--text);
  cursor: pointer; line-height: 1.45;
  font-family: var(--ff-nep);
  transition: background .1s;
}
.suggest-list li:hover,
.suggest-list li.active { background: #fffbeb; color: var(--amber-dk); }
.suggest-list li mark { background: none; color: var(--amber); font-weight: 700; }

.card-footer {
  background: var(--cream); border-top: 1px solid var(--border);
  padding: 1.1rem 2rem; display: flex; align-items: center;
  justify-content: flex-end; gap: .75rem; flex-wrap: wrap;
}

.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
  border-radius: 8px; font-size: .9rem; font-weight: 600; font-family: inherit;
  cursor: pointer; white-space: nowrap; padding: .6rem 1.4rem;
  border: 1.5px solid transparent; text-decoration: none;
  transition: background .18s, border-color .18s, transform .15s, box-shadow .18s;
}
.btn:active { transform: translateY(1px); }

.btn-ghost { background: transparent; color: var(--muted); border-color: var(--border); }
.btn-ghost:hover { border-color: var(--navy); color: var(--navy); background: var(--cream-dk); }

.btn-primary {
  background: var(--amber); color: var(--white); border-color: var(--amber);
  box-shadow: 0 2px 10px rgba(217,119,6,.22); padding: .6rem 1.75rem;
}
.btn-primary:hover {
  background: var(--amber-dk); border-color: var(--amber-dk);
  box-shadow: 0 4px 16px rgba(217,119,6,.3); transform: translateY(-1px);
}
.btn-primary:disabled { opacity: .6; cursor: not-allowed; transform: none; box-shadow: none; }

@media (max-width: 620px) {
  .page-wrapper { padding: 1.25rem 1rem 3rem; }
  .grid-2       { grid-template-columns: 1fr; }
  .card-body    { padding: 1.25rem 1.1rem; }
  .card-footer  { padding: 1rem 1.1rem; justify-content: stretch; }
  .btn          { width: 100%; justify-content: center; }
  .ib-divider   { display: none; }
}
</style>

<script src="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js') }}" type="text/javascript"></script>
<script src="{{ asset('js/bs-date.js') }}?v={{ filemtime(public_path('js/bs-date.js')) }}"></script>

<div class="page-wrapper">

  <nav class="breadcrumb">
    <a href="{{ route('darta.index') }}">Darta Register</a>
    <span class="breadcrumb-sep">›</span>
    <span>Edit #{{ $record->DARTA_NUMBER }}</span>
  </nav>

  <div class="page-heading">
    <h1 class="page-title">
      <span class="page-title-accent"></span>
      Edit Darta Entry
    </h1>
    <p class="page-subtitle">Darta Number is fixed and cannot be changed.</p>
  </div>

  <div class="info-banner">
    <div class="ib-item">
      <span class="ib-label">Fiscal Year</span>
      <span class="ib-value">{{ $record->fy ?? '—' }}</span>
    </div>
    <div class="ib-divider"></div>
    <div class="ib-item">
      <span class="ib-label">Darta Number</span>
      <span class="ib-value">{{ $record->DARTA_NUMBER }}</span>
    </div>
    <div class="ib-divider"></div>
    <div class="ib-item">
      <span class="ib-label">Created On</span>
      <span class="ib-value">{{ date('Y-m-d', strtotime($record->createon)) }}</span>
    </div>
  </div>

  @if(!empty($errors['db']))
    <div class="alert-db">
      ❌&nbsp;<strong>Error — no data was changed:</strong>&nbsp;
      {{ $errors['db'] }}
    </div>
  @endif

  <div class="card">
    <form method="POST" action="{{ route('darta.update', $recordId) }}" id="editForm" novalidate>
      @csrf

      <input type="hidden" name="record_id" value="{{ $recordId }}">
      {{-- Row version from when the screen was opened; the update refuses the save if the record changed since --}}
      <input type="hidden" name="RowHash" value="{{ $rowHash ?? '' }}">

      <div class="card-body">

        <div class="section-label">📅 Date Information</div>
        <div class="form-grid grid-2">

          <div class="field {{ isset($errors['DARTA_MITI']) ? 'is-error' : '' }}">
            <label class="field-label" for="DARTA_MITI">
              दर्ता मिति <span class="req">*</span>
            </label>
            <input class="field-input" type="date" id="DARTA_MITI" name="DARTA_MITI"
                   value="{{ $form['DARTA_MITI'] }}"
                   data-original="{{ $form['DARTA_MITI'] }}"
                   readonly>
            <div class="bs-display empty" id="dartaMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">BS</span>
              <span id="dartaMitiBSVal">—</span>
            </div>
            <span class="field-msg">⚠ Darta Miti cannot be modified.</span>
            @if(isset($errors['DARTA_MITI']))
              <span class="field-error-msg">⚠ {{ $errors['DARTA_MITI'] }}</span>
            @endif
          </div>

          <div class="field {{ isset($errors['DARTA_PATRA_MITI']) ? 'is-error' : '' }}">
            <label class="field-label" for="DARTA_PATRA_MITI">
              पत्र मिति (BS) <span class="req">*</span>
            </label>
            @php
              $patraMax = $form['DARTA_MITI'];
              $nepalToday = now('Asia/Kathmandu')->format('Y-m-d');
              if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $patraMax) || $patraMax > $nepalToday) {
                  $patraMax = $nepalToday;
              }
            @endphp
            <input class="field-input" type="date" id="DARTA_PATRA_MITI" name="DARTA_PATRA_MITI"
                   value="{{ $form['DARTA_PATRA_MITI'] }}" max="{{ $patraMax }}">
            <div class="bs-display empty" id="patraMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">BS</span>
              <span id="patraMitiBSVal">—</span>
            </div>
            <span class="field-error-msg" id="patraMitiError" @if(!isset($errors['DARTA_PATRA_MITI'])) style="display:none" @endif>⚠ <span id="patraMitiErrorText">{{ $errors['DARTA_PATRA_MITI'] ?? '' }}</span></span>
            <span class="field-hint" id="patraMitiHint" @if(isset($errors['DARTA_PATRA_MITI'])) style="display:none" @endif>Date on the received letter (cannot be after दर्ता मिति)</span>
          </div>

        </div>

        <div class="section-label">📄 Letter Information</div>
        <div class="form-grid grid-2">

          <div class="field {{ isset($errors['DARTA_PATRA_SANKHYA']) ? 'is-error' : '' }}">
            <label class="field-label" for="DARTA_PATRA_SANKHYA">
              पत्र संख्या <span class="req">*</span>
            </label>
            <input class="field-input" type="text" id="DARTA_PATRA_SANKHYA"
                   name="DARTA_PATRA_SANKHYA"
                   placeholder="e.g. SEBON/2081/001"
                   value="{{ $form['DARTA_PATRA_SANKHYA'] }}"
                   maxlength="255">
            @if(isset($errors['DARTA_PATRA_SANKHYA']))
              <span class="field-error-msg">⚠ {{ $errors['DARTA_PATRA_SANKHYA'] }}</span>
            @endif
          </div>

          <div class="field">
            <label class="field-label">दर्ता नम्बर</label>
            <div class="field-readonly">{{ $record->DARTA_NUMBER }}</div>
            <span class="field-hint">Auto-assigned — cannot be changed</span>
          </div>

        </div>

        <div class="form-grid grid-1" style="margin-top:1.1rem;">
          <div class="field {{ isset($errors['OfficeList_id']) ? 'is-error' : '' }}">
            <label class="field-label" for="OfficeList_id">
              पठाउने अफिसको नाम <span class="req">*</span>
            </label>
            <select class="field-select" id="OfficeList_id" name="OfficeList_id">
              <option value="">— Select Office —</option>
              @foreach($officeList as $office)
                <option value="{{ (int) $office->OfficeList_id }}"
                        data-eng="{{ $office->officeList_engName }}"
                        data-nep="{{ $office->officeList_NepaliName ?? '' }}"
                  {{ (string) $form['OfficeList_id'] === (string) $office->OfficeList_id ? 'selected' : '' }}>
                  {{ $office->officeList_engName }}
                  {{ !empty($office->officeList_NepaliName) ? ' — ' . $office->officeList_NepaliName : '' }}
                </option>
              @endforeach
            </select>
            @if(isset($errors['OfficeList_id']))
              <span class="field-error-msg">⚠ {{ $errors['OfficeList_id'] }}</span>
            @endif
          </div>
        </div>

        <div class="section-label" style="margin-top:1.75rem;">📝 विषय</div>
        <div class="form-grid grid-1">
          <div class="field {{ isset($errors['darta_subject']) ? 'is-error' : '' }}">
            <label class="field-label" for="darta_subject">
              विषय <span class="req">*</span>
            </label>
            <div class="autocomplete-wrap">
              <textarea class="field-textarea" id="darta_subject"
                        name="darta_subject" maxlength="500"
                        autocomplete="off"
              >{{ $form['darta_subject'] }}</textarea>
              <ul id="subjectSuggestions" class="suggest-list" style="display:none;"></ul>
            </div>
            @if(isset($errors['darta_subject']))
              <span class="field-error-msg">⚠ {{ $errors['darta_subject'] }}</span>
            @else
              <span class="field-hint">Maximum 500 characters</span>
            @endif
          </div>
        </div>

      </div>

      <div class="card-footer">
        <a href="{{ route('darta.index') }}" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary" id="submitBtn">
          💾&nbsp;Update Darta
        </button>
      </div>

    </form>
  </div>

</div>

<script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/select2/4.0.13/select2.min.js') }}"></script>
<script>
function adToBSDisplay(adValue, valEl, wrapEl) {
  if (!adValue) {
    wrapEl.classList.add('empty');
    valEl.textContent = '—';
    return;
  }
  try {
    var bs = NepaliFunctions.AD2BS(adValue, 'YYYY-MM-DD');
    valEl.textContent = bs;
    wrapEl.classList.remove('empty');
  } catch (e) {
    wrapEl.classList.add('empty');
    valEl.textContent = '—';
  }
}

document.addEventListener('DOMContentLoaded', function () {

  var dartaMitiInput  = document.getElementById('DARTA_MITI');
  var dartaMitiBSWrap = document.getElementById('dartaMitiBS');
  var dartaMitiBSVal  = document.getElementById('dartaMitiBSVal');
  adToBSDisplay(dartaMitiInput.value, dartaMitiBSVal, dartaMitiBSWrap);

  var patraMitiInput  = document.getElementById('DARTA_PATRA_MITI');
  var patraMitiBSWrap = document.getElementById('patraMitiBS');
  var patraMitiBSVal  = document.getElementById('patraMitiBSVal');
  adToBSDisplay(patraMitiInput.value, patraMitiBSVal, patraMitiBSWrap);
  patraMitiInput.addEventListener('change', function () {
    adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap);
    checkPatraMiti();
  });
  patraMitiInput.addEventListener('input', function () {
    adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap);
    checkPatraMiti();
  });

  // पत्र मिति must be on or before दर्ता मिति (both AD YYYY-MM-DD, so string comparison works)
  function checkPatraMiti() {
    var patra = patraMitiInput.value;
    var darta = dartaMitiInput.value;
    var max   = patraMitiInput.getAttribute('max') || '';
    var msg = '';
    if (!patra) {
      msg = 'Patra Miti is required.';
    } else if (darta && patra > darta) {
      msg = 'पत्र मिति cannot be after दर्ता मिति.';
    } else if (max && patra > max) {
      msg = 'पत्र मिति cannot be a future date.';
    }
    document.getElementById('patraMitiErrorText').textContent = msg;
    document.getElementById('patraMitiError').style.display = msg ? '' : 'none';
    document.getElementById('patraMitiHint').style.display  = msg ? 'none' : '';
    patraMitiInput.closest('.field').classList.toggle('is-error', !!msg);
    return !msg;
  }

  document.getElementById('editForm').addEventListener('submit', function (e) {
    if (!checkPatraMiti()) {
      e.preventDefault();
      return;
    }
    document.getElementById('subjectSuggestions').style.display = 'none';
    var btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '⏳&nbsp;Updating…';
  });

  var $ta        = $('#darta_subject');
  var $list      = $('#subjectSuggestions');
  var activeIdx  = -1;
  var debounce;

  function highlight(text, term) {
    if (!term) return $('<span>').text(text).html();
    var re = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    return $('<span>').text(text).html().replace(re, '<mark>$1</mark>');
  }

  function showSuggestions(items, term) {
    $list.empty();
    if (!items.length) { $list.hide(); return; }
    $.each(items, function (i, subject) {
      $('<li>').html(highlight(subject, term))
        .on('mousedown', function (e) {
          e.preventDefault();
          $ta.val(subject);
          $list.hide();
          activeIdx = -1;
        })
        .appendTo($list);
    });
    $list.show();
    activeIdx = -1;
  }

  $ta.on('input', function () {
    clearTimeout(debounce);
    var term = $(this).val().trim();
    if (term.length < 1) { $list.hide(); return; }
    debounce = setTimeout(function () {
      $.getJSON('{{ route('subject.suggest') }}', { q: term }, function (data) {
        showSuggestions(data, term);
      });
    }, 220);
  });

  $ta.on('keydown', function (e) {
    var $items = $list.find('li');
    if (!$list.is(':visible') || !$items.length) return;
    if (e.key === 'ArrowDown') {
      e.preventDefault();
      activeIdx = Math.min(activeIdx + 1, $items.length - 1);
      $items.removeClass('active').eq(activeIdx).addClass('active');
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      activeIdx = Math.max(activeIdx - 1, -1);
      $items.removeClass('active');
      if (activeIdx >= 0) $items.eq(activeIdx).addClass('active');
    } else if (e.key === 'Enter' || e.key === 'Tab') {
      if (activeIdx >= 0) {
        e.preventDefault();
        $ta.val($items.eq(activeIdx).text());
        $list.hide();
        activeIdx = -1;
      }
    } else if (e.key === 'Escape') {
      $list.hide();
      activeIdx = -1;
    }
  });

  $(document).on('mousedown', function (e) {
    if (!$(e.target).closest('.autocomplete-wrap').length) {
      $list.hide();
      activeIdx = -1;
    }
  });

  $('#OfficeList_id').select2({
    placeholder: '— Search by English or Nepali name —',
    allowClear: true,
    width: '100%',
    templateResult: function (opt) {
      if (!opt.id) return opt.text;
      var eng = $(opt.element).data('eng') || opt.text;
      var nep = $(opt.element).data('nep') || '';
      return $(
        '<div>' +
          '<div style="font-weight:500">' + $('<span>').text(eng).html() + '</div>' +
          (nep ? '<div style="font-size:.8rem;color:#6b7280">' + $('<span>').text(nep).html() + '</div>' : '') +
        '</div>'
      );
    },
    templateSelection: function (opt) {
      if (!opt.id) return opt.text;
      return $(opt.element).data('eng') || opt.text;
    },
    matcher: function (params, data) {
      if (!params.term || !params.term.trim()) return data;
      var t   = params.term.toLowerCase();
      var eng = ($(data.element).data('eng') || '').toLowerCase();
      var nep = ($(data.element).data('nep') || '').toLowerCase();
      return (eng.indexOf(t) > -1 || nep.indexOf(t) > -1) ? data : null;
    }
  });

});
</script>
@endsection
