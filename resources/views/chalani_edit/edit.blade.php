@extends('layouts.app')

@section('title', 'Edit Chalani #' . ($record->chalani_number ?? $record->Chalani_SEBON_id) . ' — SEBON')

@section('content')
<link href="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet">
<script src="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js') }}"></script>
<style>
:root {
  --navy: #0f2744; --navy-mid: #17325c; --gold: #c8922a;
  --amber: #d97706; --amber-dk: #b45309;
}
*, *::before, *::after { box-sizing: border-box; }
body { font-family: var(--ff-body); background: var(--ground); color: var(--ink); }
.nep { font-family: var(--ff-nep); }

.cf-wrap { max-width: 860px; margin: 0 auto; padding: 2rem 1.5rem 4rem; }
.cf-crumb { font-size: .8rem; color: var(--ink-muted); margin-bottom: 1.5rem; }
.cf-crumb a { color: var(--navy); text-decoration: none; font-weight: 500; }
.cf-crumb a:hover { text-decoration: underline; }

.cf-title { font-size: 1.5rem; font-weight: 700; color: var(--navy); display: flex; align-items: center; gap: .6rem; }
.cf-title::before { content: ''; width: 4px; height: 1.3em; background: var(--amber); border-radius: 3px; }
.cf-sub { font-size: .86rem; color: var(--ink-muted); margin: .35rem 0 1.5rem; }

.cf-banner {
  background: linear-gradient(100deg, var(--navy) 0%, var(--navy-mid) 100%);
  border-radius: var(--r); padding: 1.1rem 1.4rem; margin-bottom: 1.5rem;
  display: flex; flex-wrap: wrap; gap: 1.25rem 2.25rem; border-left: 4px solid var(--gold);
  box-shadow: 0 4px 24px rgba(15,32,68,.10);
}
.cf-bi { display: flex; flex-direction: column; gap: .2rem; }
.cf-bl { font-size: .64rem; text-transform: uppercase; letter-spacing: .1em; color: rgba(255,255,255,.5); font-weight: 600; }
.cf-bv { font-size: .9rem; font-weight: 600; color: #fff; }

.cf-alert { background: #fee2e2; color: #7f1d1d; border: 1px solid #fca5a5; border-left: 4px solid var(--danger); border-radius: var(--r); padding: .9rem 1.1rem; font-size: .875rem; margin-bottom: 1.25rem; }

.cf-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r); box-shadow: 0 4px 24px rgba(15,32,68,.10); overflow: hidden; }
.cf-body { padding: 1.75rem 2rem; }
.cf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.1rem; }
.cf-full { grid-column: 1 / -1; }

.cf-field { display: flex; flex-direction: column; gap: .35rem; }
.cf-label { font-size: .8rem; font-weight: 600; color: var(--navy); }
.cf-req { color: var(--danger); }
.cf-input, .cf-textarea {
  width: 100%; border: 1.5px solid var(--line); border-radius: 8px; padding: .6rem .85rem;
  font-size: .9rem; font-family: inherit; background: var(--ground); color: var(--ink); outline: none;
}
.cf-textarea { resize: vertical; min-height: 90px; line-height: 1.55; font-family: var(--ff-nep); }
.cf-input:focus, .cf-textarea:focus { border-color: var(--amber); background: #fff; box-shadow: 0 0 0 3px rgba(217,119,6,.12); }
.cf-field.err .cf-input, .cf-field.err .cf-textarea { border-color: var(--danger); background: var(--danger-bg); }
.cf-err { font-size: .76rem; color: var(--danger); font-weight: 500; }
.cf-hint { font-size: .74rem; color: var(--ink-muted); }
.cf-bs { display: inline-block; width: fit-content; background: var(--navy); color: #fff; border-radius: 999px; padding: .2rem .75rem; font-size: .76rem; font-family: var(--ff-mono); }
.cf-bs.empty { background: var(--line-soft); color: var(--ink-muted); }

.cf-foot { background: var(--ground); border-top: 1px solid var(--line); padding: 1.1rem 2rem; display: flex; justify-content: flex-end; gap: .75rem; flex-wrap: wrap; }
.cf-btn { display: inline-flex; align-items: center; gap: .4rem; border-radius: 8px; font-size: .9rem; font-weight: 600; font-family: inherit; cursor: pointer; padding: .6rem 1.4rem; border: 1.5px solid transparent; text-decoration: none; }
.cf-btn-ghost { background: transparent; color: var(--ink-muted); border-color: var(--line); }
.cf-btn-ghost:hover { border-color: var(--navy); color: var(--navy); }
.cf-btn-primary { background: var(--amber); color: #fff; border-color: var(--amber); }
.cf-btn-primary:hover { background: var(--amber-dk); }
.cf-btn-primary:disabled { opacity: .6; cursor: not-allowed; }

@media (max-width: 640px) {
  .cf-grid { grid-template-columns: 1fr; }
  .cf-body { padding: 1.25rem 1.1rem; }
  .cf-foot { padding: 1rem 1.1rem; }
  .cf-btn { width: 100%; justify-content: center; }
}
</style>

@php
    $chalaniDate = $record->chalani_date instanceof \DateTimeInterface ? $record->chalani_date->format('Y-m-d') : substr((string) $record->chalani_date, 0, 10);
@endphp

<div class="cf-wrap">

  <nav class="cf-crumb">
    <a href="{{ route('chalani-edit.index', ['fy' => (int) $record->fiscal_year_master_id]) }}">Edit Chalani</a> ›
    <span>{{ $record->fy }} › #{{ $record->chalani_number }}</span>
  </nav>

  <h1 class="cf-title">Edit Chalani Entry</h1>
  <p class="cf-sub">Chalani Number, Chalani Miti and Fiscal Year are fixed and cannot be changed here.</p>

  <div class="cf-banner">
    <div class="cf-bi"><span class="cf-bl">Fiscal Year</span><span class="cf-bv">{{ $record->fy ?? '—' }}</span></div>
    <div class="cf-bi"><span class="cf-bl">Chalani No.</span><span class="cf-bv">{{ $record->chalani_number ?? 'Pending' }}</span></div>
    <div class="cf-bi"><span class="cf-bl">Chalani Miti (BS)</span><span class="cf-bv nep">{{ $chalaniDate ? \App\Support\NepaliDate::adToBs($chalaniDate) : '—' }}</span></div>
    <div class="cf-bi"><span class="cf-bl">Requested By</span><span class="cf-bv">{{ $record->EmpName ?? ($record->chalani_requester_empCode ?? '—') }}</span></div>
    <div class="cf-bi"><span class="cf-bl">Status</span><span class="cf-bv">{{ is_null($record->chalani_approved_datetime) ? 'Pending' : 'Assigned' }}</span></div>
  </div>

  @if(session('error'))
    <div class="cf-alert">❌ {{ session('error') }}</div>
  @endif
  @if(!empty($errors['db']))
    <div class="cf-alert">❌ <strong>Error — no data was changed:</strong> {{ $errors['db'] }}</div>
  @endif
  @php $fieldErrors = array_diff_key($errors, ['db' => 1]); @endphp
  @if(!empty($fieldErrors))
    <div class="cf-alert">⚠ Please correct the {{ count($fieldErrors) }} highlighted field(s). Nothing has been saved yet.</div>
  @endif

  <div class="cf-card">
    <form method="POST"
          action="{{ route('chalani-edit.update', ['fy' => (int) $record->fiscal_year_master_id, 'number' => (int) $record->chalani_number]) }}"
          id="editForm" novalidate>
      @csrf
      <input type="hidden" name="record_id" value="{{ (int) $record->Chalani_SEBON_id }}">
      <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
      <div class="cf-body">
        <div class="cf-grid">

          <div class="cf-field {{ isset($errors['chalani_patra_sankhya']) ? 'err' : '' }}">
            <label class="cf-label" for="chalani_patra_sankhya">पत्र संख्या <span class="cf-req">*</span></label>
            <input class="cf-input" type="text" id="chalani_patra_sankhya" name="chalani_patra_sankhya" maxlength="100"
                   value="{{ $form['chalani_patra_sankhya'] }}">
            @isset($errors['chalani_patra_sankhya'])<span class="cf-err">⚠ {{ $errors['chalani_patra_sankhya'] }}</span>@endisset
          </div>

          <div class="cf-field {{ isset($errors['chalani_patra_date']) ? 'err' : '' }}">
            <label class="cf-label" for="chalani_patra_date">पत्र मिति (AD) <span class="cf-req">*</span></label>
            <input class="cf-input" type="date" id="chalani_patra_date" name="chalani_patra_date"
                   min="2000-01-01" max="{{ now()->format('Y-m-d') }}"
                   value="{{ $form['chalani_patra_date'] }}">
            <span class="cf-bs empty" id="patraBs">BS: —</span>
            @isset($errors['chalani_patra_date'])<span class="cf-err">⚠ {{ $errors['chalani_patra_date'] }}</span>@endisset
          </div>

          <div class="cf-field cf-full {{ isset($errors['chalani_subject']) ? 'err' : '' }}">
            <label class="cf-label" for="chalani_subject">विषय <span class="cf-req">*</span></label>
            <textarea class="cf-textarea" id="chalani_subject" name="chalani_subject" maxlength="500">{{ $form['chalani_subject'] }}</textarea>
            @isset($errors['chalani_subject'])<span class="cf-err">⚠ {{ $errors['chalani_subject'] }}</span>@else<span class="cf-hint">Maximum 500 characters</span>@endisset
          </div>

          <div class="cf-field cf-full {{ isset($errors['patra_receiver_for_chalani']) ? 'err' : '' }}">
            <label class="cf-label" for="patra_receiver_for_chalani">पत्र चलान गर्ने कार्यालय <span class="cf-req">*</span></label>
            <textarea class="cf-textarea" id="patra_receiver_for_chalani" name="patra_receiver_for_chalani" maxlength="4000" rows="3">{{ $form['patra_receiver_for_chalani'] }}</textarea>
            @isset($errors['patra_receiver_for_chalani'])<span class="cf-err">⚠ {{ $errors['patra_receiver_for_chalani'] }}</span>@endisset
          </div>

          <div class="cf-field cf-full {{ isset($errors['patra_receiver_for_chalani_AS_CC']) ? 'err' : '' }}">
            <label class="cf-label" for="patra_receiver_for_chalani_AS_CC">बोधार्थ</label>
            <textarea class="cf-textarea" id="patra_receiver_for_chalani_AS_CC" name="patra_receiver_for_chalani_AS_CC" maxlength="255" rows="2">{{ $form['patra_receiver_for_chalani_AS_CC'] }}</textarea>
            @isset($errors['patra_receiver_for_chalani_AS_CC'])<span class="cf-err">⚠ {{ $errors['patra_receiver_for_chalani_AS_CC'] }}</span>@else<span class="cf-hint">Optional</span>@endisset
          </div>

          <div class="cf-field cf-full {{ isset($errors['remarks']) ? 'err' : '' }}">
            <label class="cf-label" for="remarks">कैफियत (Remarks)</label>
            <textarea class="cf-textarea" id="remarks" name="remarks" maxlength="1000">{{ $form['remarks'] }}</textarea>
            @isset($errors['remarks'])<span class="cf-err">⚠ {{ $errors['remarks'] }}</span>@else<span class="cf-hint">Optional — maximum 1000 characters</span>@endisset
          </div>

        </div>
      </div>

      <div class="cf-foot">
        <a href="{{ route('chalani-edit.index', ['fy' => (int) $record->fiscal_year_master_id]) }}" class="cf-btn cf-btn-ghost">Cancel</a>
        <button type="submit" class="cf-btn cf-btn-primary" id="submitBtn">💾 Update Chalani</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var input = document.getElementById('chalani_patra_date');
  var badge = document.getElementById('patraBs');

  function showBs() {
    if (!input.value) { badge.textContent = 'BS: —'; badge.classList.add('empty'); return; }
    try {
      badge.textContent = 'BS: ' + NepaliFunctions.AD2BS(input.value, 'YYYY-MM-DD');
      badge.classList.remove('empty');
    } catch (e) {
      badge.textContent = 'BS: —';
      badge.classList.add('empty');
    }
  }
  input.addEventListener('change', showBs);
  input.addEventListener('input', showBs);
  showBs();

  document.getElementById('editForm').addEventListener('submit', function () {
    var btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '⏳ Updating…';
  });
});
</script>
@endsection
