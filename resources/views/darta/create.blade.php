@extends('layouts.app')

@section('title', 'Add Darta — SEBON')

@section('content')
<link href="{{ asset('vendor/select2/4.0.13/select2.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet" type="text/css"/>

<style>
/* Page-specific tokens only — fonts/ink/accent/shadow/radius come from the
   centralised theme (public/css/theme.css), loaded globally by the layout. */
:root {
  --danger-lt:  var(--danger-bg);
  --lock-bg:    #f1f5f9;
  --lock-text:  #64748b;
  --lock-bdr:   #cbd5e1;
  --bs-bg:      #fdf6e8;
  --bs-border:  #e8d59a;
  --bs-text:    #7c5c0a;
  --bs-icon:    var(--gold);

  --shadow-md:  var(--shadow);
  --r-md:       var(--r);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: var(--ff-body);
  font-size: 15px;
  background: var(--ground);
  color: var(--ink);
  min-height: 100vh;
  -webkit-font-smoothing: antialiased;
}

.page-wrapper { min-height: 100vh; display: grid; grid-template-rows: auto 1fr; }
.main { padding: 2.5rem 1.5rem 4rem; }

.form-shell {
  max-width: 780px;
  margin: 0 auto;
  animation: fadeUp .35s ease both;
}

.page-header { margin-bottom: 2rem; }
.breadcrumb { display: flex; align-items: center; gap: .4rem; font-size: .8rem; color: var(--ink-muted); margin-bottom: 1rem; }
.breadcrumb a { color: var(--accent); text-decoration: none; font-weight: 500; }
.breadcrumb a:hover { text-decoration: underline; }
.breadcrumb-sep { color: var(--line); font-size: 1rem; }
.page-title-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.page-title { font-family: var(--ff-display); font-size: 2rem; font-weight: 400; color: var(--ink); line-height: 1.15; letter-spacing: -.01em; }
.page-title em { font-style: italic; color: var(--accent); }
.page-meta { display: flex; align-items: center; gap: .5rem; background: var(--accent-lt); border: 1px solid #bfdbfe; border-radius: 20px; padding: .35rem .85rem; font-size: .78rem; font-weight: 600; color: var(--accent-dk); white-space: nowrap; align-self: flex-start; margin-top: .35rem; }

.alert-db { display: flex; align-items: flex-start; gap: .75rem; background: var(--danger-lt); border: 1px solid #fca5a5; border-radius: var(--r-md); padding: 1rem 1.25rem; font-size: .875rem; color: #991b1b; margin-bottom: 1.5rem; }
.alert-db-icon { font-size: 1.1rem; flex-shrink: 0; margin-top: .05rem; }

.form-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r-lg); box-shadow: var(--shadow-md); overflow: hidden; }

.form-section { padding: 1.75rem 2rem; border-bottom: 1px solid var(--line-soft); }
.form-section:last-child { border-bottom: none; }
.section-label { display: flex; align-items: center; gap: .6rem; font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 1.4rem; }
.section-label::after { content: ''; flex: 1; height: 1px; background: var(--line); }
.section-label-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--accent); flex-shrink: 0; }

.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
.grid-1 { display: grid; gap: 1.25rem; }

.field { display: flex; flex-direction: column; gap: .5rem; }
.field-label { display: flex; align-items: center; gap: .4rem; font-size: .8rem; font-weight: 600; color: var(--ink-soft); letter-spacing: .01em; }
.req { color: var(--danger); font-size: .85em; }

.field-input,
.field-textarea {
  width: 100%;
  border: 1.5px solid var(--line);
  border-radius: var(--r-sm);
  padding: .65rem .9rem;
  font-size: .9rem;
  font-family: var(--ff-body);
  color: var(--ink);
  background: var(--surface);
  outline: none;
  transition: border-color .18s, box-shadow .18s, background .18s;
  line-height: 1.5;
}
.field-input:focus, .field-textarea:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(28,78,216,.1);
}
.field-input:hover:not(:focus):not([readonly]),
.field-textarea:hover:not(:focus) { border-color: #94a3b8; }

.field-textarea { resize: vertical; min-height: 100px; }

.field-input[readonly] {
  background: var(--lock-bg);
  color: var(--lock-text);
  border-color: var(--lock-bdr);
  border-style: dashed;
  cursor: not-allowed;
  font-family: var(--ff-mono);
  font-size: .85rem;
  letter-spacing: .02em;
}

.field.has-error .field-input,
.field.has-error .field-textarea { border-color: var(--danger); background: var(--danger-lt); }
.field.has-error .select2-container--default .select2-selection--single {
  border-color: var(--danger) !important;
  background: var(--danger-lt) !important;
}

.field-msg { font-size: .775rem; display: flex; align-items: center; gap: .3rem; }
.field-msg.error { color: var(--danger); }
.field-msg.hint  { color: var(--ink-muted); }

.lock-tag { display: inline-flex; align-items: center; gap: .25rem; font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--lock-text); background: var(--lock-bg); border: 1px solid var(--lock-bdr); border-radius: 4px; padding: .1rem .4rem; }

.bs-display {
  display: flex;
  align-items: center;
  gap: .5rem;
  background: var(--bs-bg);
  border: 1px solid var(--bs-border);
  border-radius: var(--r-sm);
  padding: .5rem .85rem;
  font-family: var(--ff-nep);
  font-size: .88rem;
  font-weight: 500;
  color: var(--bs-text);
  min-height: 38px;
  transition: opacity .2s;
}
.bs-display .bs-icon {
  font-size: .9rem;
  flex-shrink: 0;
  color: var(--bs-icon);
}
.bs-display.empty {
  color: var(--ink-muted);
  font-family: var(--ff-body);
  font-size: .8rem;
  font-style: italic;
  font-weight: 400;
  opacity: .7;
}
.bs-label {
  font-size: .68rem;
  font-weight: 700;
  letter-spacing: .06em;
  text-transform: uppercase;
  color: var(--bs-icon);
  opacity: .8;
  flex-shrink: 0;
}

.char-row { display: flex; justify-content: space-between; align-items: center; }
.char-count { font-family: var(--ff-mono); font-size: .72rem; color: var(--ink-muted); transition: color .2s; }
.char-count.warn { color: #d97706; }
.char-count.over { color: var(--danger); font-weight: 700; }

.select2-container { width: 100% !important; }

.select2-container--default .select2-selection--single {
  height: auto !important;
  border: 1.5px solid var(--line) !important;
  border-radius: var(--r-sm) !important;
  padding: .65rem .9rem !important;
  background: var(--surface) !important;
  font-family: var(--ff-body) !important;
  font-size: .9rem !important;
  color: var(--ink) !important;
  transition: border-color .18s, box-shadow .18s !important;
  display: flex !important;
  align-items: center !important;
}
.select2-container--default.select2-container--open .select2-selection--single,
.select2-container--default.select2-container--focus .select2-selection--single {
  border-color: var(--accent) !important;
  box-shadow: 0 0 0 3px rgba(28,78,216,.1) !important;
  outline: none !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
  padding: 0 !important; line-height: 1.5 !important; color: var(--ink) !important; font-size: .9rem !important;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder { color: var(--ink-muted) !important; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 100% !important; top: 0 !important; right: .75rem !important; }
.select2-container--default .select2-selection--single .select2-selection__arrow b { border-color: var(--ink-muted) transparent transparent transparent !important; }

.select2-dropdown {
  border: 1.5px solid var(--accent) !important;
  border-radius: var(--r-sm) !important;
  box-shadow: var(--shadow-lg) !important;
  font-family: var(--ff-body) !important;
  overflow: hidden;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
  border: 1.5px solid var(--line) !important;
  border-radius: var(--r-sm) !important;
  padding: .5rem .75rem !important;
  font-family: var(--ff-body) !important;
  font-size: .875rem !important;
  outline: none !important;
  margin: .5rem !important;
  width: calc(100% - 1rem) !important;
}
.select2-container--default .select2-search--dropdown .select2-search__field:focus {
  border-color: var(--accent) !important;
  box-shadow: 0 0 0 3px rgba(28,78,216,.1) !important;
}
.select2-results__option { padding: .55rem 1rem !important; transition: background .12s !important; }
.office-option-eng { font-size: .875rem; font-weight: 500; color: var(--ink-soft); line-height: 1.3; }
.office-option-nep { font-size: .78rem; color: var(--ink-muted); margin-top: .1rem; font-family: var(--ff-nep); }
.select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--accent-lt) !important; }
.select2-container--default .select2-results__option--highlighted[aria-selected] .office-option-eng { color: var(--accent-dk) !important; }
.select2-container--default .select2-results__option--highlighted[aria-selected] .office-option-nep { color: var(--accent) !important; }
.select2-container--default .select2-results__option[aria-selected=true] { background: #eff6ff !important; }
.select2-container--default .select2-results__option[aria-selected=true] .office-option-eng { color: var(--accent) !important; font-weight: 600 !important; }
.select2-search--dropdown { padding: 0 !important; }

.form-actions { padding: 1.25rem 2rem; background: var(--line-soft); border-top: 1px solid var(--line); display: flex; align-items: center; justify-content: flex-end; gap: .75rem; }
.btn { display: inline-flex; align-items: center; gap: .45rem; border: none; border-radius: var(--r-sm); font-family: var(--ff-body); font-size: .875rem; font-weight: 600; cursor: pointer; text-decoration: none; padding: .65rem 1.4rem; transition: all .18s; white-space: nowrap; }
.btn-ghost { background: transparent; color: var(--ink-muted); border: 1.5px solid var(--line); }
.btn-ghost:hover { border-color: var(--ink-soft); color: var(--ink); background: var(--surface); }
.btn-primary { background: var(--accent); color: #fff; box-shadow: 0 1px 3px rgba(28,78,216,.35), 0 4px 12px rgba(28,78,216,.2); }
.btn-primary:hover { background: var(--accent-dk); box-shadow: 0 2px 6px rgba(28,78,216,.4), 0 6px 20px rgba(28,78,216,.25); transform: translateY(-1px); }
.btn-primary:active { transform: translateY(0); }
.btn-primary:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }

@media (max-width: 620px) {
  .main { padding: 1.5rem 1rem 3rem; }
  .grid-2 { grid-template-columns: 1fr; }
  .form-section { padding: 1.25rem; }
  .form-actions { padding: 1rem 1.25rem; flex-direction: column-reverse; }
  .btn { width: 100%; justify-content: center; }
  .page-title { font-size: 1.6rem; }
  .page-title-row { flex-direction: column; }
}

.suggest-list {
  position: absolute;
  top: 100%;
  left: 0; right: 0;
  background: var(--surface);
  border: 1.5px solid var(--accent);
  border-top: none;
  border-radius: 0 0 var(--r-sm) var(--r-sm);
  box-shadow: var(--shadow-lg);
  z-index: 999;
  max-height: 220px;
  overflow-y: auto;
  list-style: none;
  padding: .25rem 0;
  margin: 0;
}
.suggest-list li {
  padding: .55rem 1rem;
  font-size: .875rem;
  color: var(--ink-soft);
  cursor: pointer;
  line-height: 1.45;
  font-family: var(--ff-nep);
  transition: background .1s;
}
.suggest-list li:hover,
.suggest-list li.active {
  background: var(--accent-lt);
  color: var(--accent-dk);
}
.suggest-list li mark {
  background: none;
  color: var(--accent);
  font-weight: 700;
}
</style>

<script src="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js') }}" type="text/javascript"></script>
<script src="{{ asset('js/bs-date.js') }}?v={{ filemtime(public_path('js/bs-date.js')) }}"></script>

<div class="page-wrapper">
<main class="main">
<div class="form-shell">

  <div class="page-header">
    <nav class="breadcrumb">
      <a href="{{ route('darta.index') }}">Darta Register</a>
      <span class="breadcrumb-sep">›</span>
      <span>New Entry</span>
    </nav>
    <div class="page-title-row">
      <h1 class="page-title">New <em>Darta</em> Entry</h1>
      <div class="page-meta">📋 Darta No. auto-assigned</div>
    </div>
  </div>

  @if(!empty($errors['db']))
    <div class="alert-db">
      <span class="alert-db-icon">⚠️</span>
      <div>{{ $errors['db'] }}</div>
    </div>
  @endif

  <div class="form-card">
    <form method="POST" action="{{ route('darta.store') }}" id="dartaForm" novalidate>
      @csrf

      <div class="form-section">
        <div class="section-label"><span class="section-label-dot"></span>Date Information</div>
        <div class="grid-2">

          <div class="field">
            <label class="field-label">दर्ता मिति  <span class="lock-tag">🔒 Auto Generate</span></label>
            <input class="field-input" type="date" name="DARTA_MITI" id="DARTA_MITI"
                   value="{{ $today }}" readonly>
            <div class="bs-display" id="dartaMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">AD</span>
              <span id="dartaMitiBSVal">—</span>
            </div>
            <span class="field-msg hint">Automatically set to today</span>
          </div>

          <div class="field {{ isset($errors['DARTA_PATRA_MITI']) ? 'has-error' : '' }}">
            <label class="field-label" for="DARTA_PATRA_MITI">
              पत्र मिति  (BS) <span class="req">*</span>
            </label>
            <input class="field-input" type="date" id="DARTA_PATRA_MITI" name="DARTA_PATRA_MITI"
                   value="{{ $form['DARTA_PATRA_MITI'] }}" max="{{ $today }}">
            <div class="bs-display empty" id="patraMitiBS">
              <span class="bs-icon">🗓</span>
              <span class="bs-label">AD</span>
              <span id="patraMitiBSVal">Select a date</span>
            </div>
            <span class="field-msg error" id="patraMitiError" @if(!isset($errors['DARTA_PATRA_MITI'])) style="display:none" @endif>⚠ <span id="patraMitiErrorText">{{ $errors['DARTA_PATRA_MITI'] ?? '' }}</span></span>
            <span class="field-msg hint" id="patraMitiHint" @if(isset($errors['DARTA_PATRA_MITI'])) style="display:none" @endif>Date on the received letter (cannot be after दर्ता मिति)</span>
          </div>

        </div>
      </div>

      <div class="form-section">
        <div class="section-label"><span class="section-label-dot"></span>Letter Details</div>

        <div class="grid-2" style="margin-bottom:1.25rem;">

          <div class="field {{ isset($errors['OfficeList_id']) ? 'has-error' : '' }}">
            <label class="field-label" for="OfficeList_id"> पठाउने अफिसको नाम <span class="req">*</span></label>
            <select id="OfficeList_id" name="OfficeList_id">
              <option value=""></option>
              @foreach($officeList as $office)
                <option value="{{ $office->OfficeList_id }}"
                        data-eng="{{ $office->officeList_engName }}"
                        data-nep="{{ $office->officeList_NepaliName }}"
                  {{ (string) ($form['OfficeList_id'] ?? '') === (string) $office->OfficeList_id ? 'selected' : '' }}>
                  {{ $office->officeDisplayName }}
                </option>
              @endforeach
            </select>
            @if(isset($errors['OfficeList_id']))
              <span class="field-msg error">⚠ {{ $errors['OfficeList_id'] }}</span>
            @endif
          </div>

          <div class="field {{ isset($errors['DARTA_PATRA_SANKHYA']) ? 'has-error' : '' }}">
            <label class="field-label" for="DARTA_PATRA_SANKHYA">पत्र संख्या <span class="req">*</span></label>
            <input class="field-input" type="text" id="DARTA_PATRA_SANKHYA" name="DARTA_PATRA_SANKHYA"
                   placeholder="e.g. SEBON/2081/001"
                   value="{{ $form['DARTA_PATRA_SANKHYA'] }}"
                   maxlength="255" autocomplete="off">
            @if(isset($errors['DARTA_PATRA_SANKHYA']))
              <span class="field-msg error">⚠ {{ $errors['DARTA_PATRA_SANKHYA'] }}</span>
            @endif
          </div>

        </div>

        <div class="grid-1">
          <div class="field {{ isset($errors['darta_subject']) ? 'has-error' : '' }}">
            <label class="field-label" for="darta_subject">विषय <span class="req">*</span></label>
            <div class="autocomplete-wrap" style="position:relative;">
              <textarea class="field-textarea" id="darta_subject" name="darta_subject"
                        placeholder="Enter the subject of the received letter…"
                        maxlength="500"
                        autocomplete="off">{{ $form['darta_subject'] }}</textarea>
              <ul id="subjectSuggestions" class="suggest-list" style="display:none;"></ul>
            </div>
            @if(isset($errors['darta_subject']))
              <span class="field-msg error">⚠ {{ $errors['darta_subject'] }}</span>
            @endif
          </div>
        </div>

      <div class="form-actions">
        <a href="{{ route('darta.index') }}" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary" id="submitBtn">
          <span>💾</span> Save Darta Entry
        </button>
      </div>

    </form>
  </div>

</div>
</main>
</div>

<script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/select2/4.0.13/select2.min.js') }}"></script>

<script>
function adToBSDisplay(adValue, valEl, wrapEl) {
  if (!adValue) {
    wrapEl.classList.add('empty');
    valEl.textContent = 'Select a date';
    return;
  }
  // The visible input shows BS, so this line shows the AD equivalent
  try {
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(adValue);
    if (!m) throw new Error('bad date');
    var d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
    var pretty = d.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
    valEl.textContent = m[0] + '  (' + pretty + ')';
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

  patraMitiInput.addEventListener('change', function () { adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap); checkPatraMiti(); });
  patraMitiInput.addEventListener('input',  function () { adToBSDisplay(this.value, patraMitiBSVal, patraMitiBSWrap); checkPatraMiti(); });
});

// पत्र मिति must be on or before दर्ता मिति (both are AD YYYY-MM-DD, so string comparison works)
function checkPatraMiti() {
  var patra = document.getElementById('DARTA_PATRA_MITI').value;
  var darta = document.getElementById('DARTA_MITI').value;
  var msg = '';
  if (!patra) {
    msg = 'Patra Miti is required.';
  } else if (darta && patra > darta) {
    msg = 'पत्र मिति cannot be after दर्ता मिति.';
  }
  var field = document.getElementById('DARTA_PATRA_MITI').closest('.field');
  document.getElementById('patraMitiErrorText').textContent = msg;
  document.getElementById('patraMitiError').style.display = msg ? '' : 'none';
  document.getElementById('patraMitiHint').style.display  = msg ? 'none' : '';
  field.classList.toggle('has-error', !!msg);
  return !msg;
}

$(function () {
  var $office = $('#OfficeList_id');
  var savingOffice = false;

  function formatOffice(option) {
    if (!option.id) return $('<span style="color:var(--ink-muted)">— Search by English or Nepali name —</span>');
    if (option.newTag) {
      return $('<div class="office-option-eng" style="color:var(--accent);font-weight:600">+ Add new office: ' +
        $('<span>').text(option.text.replace(/^\+\s*Add new office:\s*/i, '')).html() + '</div>');
    }
    var eng = $(option.element).data('eng') || option.text;
    var nep = $(option.element).data('nep') || '';
    return $(
      '<div>' +
        '<div class="office-option-eng">' + $('<span>').text(eng).html() + '</div>' +
        (nep && nep !== eng ? '<div class="office-option-nep">' + $('<span>').text(nep).html() + '</div>' : '') +
      '</div>'
    );
  }
  function formatOfficeSelected(option) {
    if (!option.id) return option.text;
    if (option.newTag) return option.text.replace(/^\+\s*Add new office:\s*/i, '');
    return $(option.element).data('eng') || option.text;
  }

  function normalizeOfficeTerm(value) {
    return String(value || '').trim().toLowerCase().replace(/\s+/g, ' ');
  }

  function officeNameExists(term) {
    var t = normalizeOfficeTerm(term);
    if (!t) return true;

    var found = false;
    $office.find('option').each(function () {
      var eng = normalizeOfficeTerm($(this).data('eng'));
      var nep = normalizeOfficeTerm($(this).data('nep'));
      if (eng.indexOf(t) > -1 || nep.indexOf(t) > -1) {
        found = true;
        return false;
      }
    });
    return found;
  }

  function applyOfficeOption(data) {
    var id = String(data.OfficeList_id);
    if (!$office.find('option[value="' + id + '"]').length) {
      var $opt = $('<option></option>')
        .val(id)
        .text(data.officeDisplayName || data.officeList_engName)
        .attr('data-eng', data.officeList_engName)
        .attr('data-nep', data.officeList_NepaliName);
      $office.append($opt);
    }
    $office.val(id).trigger('change');
  }

  $office.select2({
    placeholder: '— Search or type to add office —',
    allowClear: true,
    width: '100%',
    dropdownAutoWidth: false,
    tags: true,
    templateResult:    formatOffice,
    templateSelection: formatOfficeSelected,
    createTag: function (params) {
      var term = $.trim(params.term || '');
      if (term === '' || officeNameExists(term)) return null;
      return {
        id: 'new:' + term,
        text: '+ Add new office: ' + term,
        newTag: true,
        officeName: term
      };
    },
    matcher: function(params, data) {
      if (data.newTag) return data;
      if (!params.term || params.term.trim() === '') return data;
      var term = params.term.trim().toLowerCase();
      var eng  = ($(data.element).data('eng') || '').toLowerCase();
      var nep  = ($(data.element).data('nep') || '').toLowerCase();
      return (eng.indexOf(term) > -1 || nep.indexOf(term) > -1) ? data : null;
    }
  });

  $office.on('select2:selecting', function (e) {
    var data = e.params.args.data;
    if (!data || !data.newTag) return;
    e.preventDefault();
    if (savingOffice) return;

    var name = data.officeName || String(data.id || '').replace(/^new:/, '');
    name = $.trim(name);
    if (!name) return;

    savingOffice = true;
    $office.prop('disabled', true);

    $.ajax({
      url: '{{ route('offices.ajax-add') }}',
      method: 'POST',
      dataType: 'json',
      headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
      data: { officeName: name }
    }).done(function (res) {
      if (!res || !res.ok) {
        alert((res && res.error) ? res.error : 'Could not add office.');
        return;
      }
      $office.find('option').filter(function () {
        var v = String($(this).val() || '');
        return v.indexOf('new:') === 0 || !/^\d+$/.test(v);
      }).remove();
      applyOfficeOption(res);
    }).fail(function (xhr) {
      var msg = 'Could not add office.';
      try {
        var body = JSON.parse(xhr.responseText);
        if (body && body.error) msg = body.error;
      } catch (err) {}
      alert(msg);
    }).always(function () {
      savingOffice = false;
      $office.prop('disabled', false);
    });
  });

  var $ta   = $('#darta_subject');
  var $list = $('#subjectSuggestions');
  var activeIdx = -1;
  var debounceTimer;

  var $counter = $('#charCount');
  function updateCount() {
    var len = $ta.val().length;
    $counter.text(len + ' / 500').removeClass('warn over');
    if (len >= 500)      $counter.addClass('over');
    else if (len > 450)  $counter.addClass('warn');
  }
  $ta.on('input', updateCount);
  updateCount();

  function highlight(text, term) {
    if (!term) return $('<span>').text(text).html();
    var re  = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    return $('<span>').text(text).html().replace(re, '<mark>$1</mark>');
  }

  function showSuggestions(items, term) {
    $list.empty();
    if (!items.length) { $list.hide(); return; }
    $.each(items, function(i, subject) {
      $('<li>').html(highlight(subject, term)).on('mousedown', function(e) {
        e.preventDefault();
        $ta.val(subject);
        $list.hide();
        activeIdx = -1;
      }).appendTo($list);
    });
    $list.show();
    activeIdx = -1;
  }

  $ta.on('input', function () {
    clearTimeout(debounceTimer);
    var q = $(this).val();
    var term = q.trim();
    if (term.length < 1) { $list.hide(); return; }
    debounceTimer = setTimeout(function () {
      $.getJSON('{{ route('subject.suggest') }}', { q: term }, function(data) {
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

  $('#dartaForm').on('submit', function (e) {
    if (!checkPatraMiti()) {
      e.preventDefault();
      return false;
    }
    $list.hide();
    $('#submitBtn').prop('disabled', true).html('<span>⏳</span> Saving…');
  });

});
</script>
@endsection
