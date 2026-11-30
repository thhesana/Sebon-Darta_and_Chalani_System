@extends('layouts.app')

@section('title', 'Edit Chalani — SEBON')

@section('content')
<link href="{{ asset('vendor/bootstrap-icons/1.10.5/bootstrap-icons.css') }}" rel="stylesheet">
<style>
:root {
    --navy: #0f2744; --navy-mid: #17325c; --navy-light: #2358a0;
    --gold: #c8922a; --gold-lt: #f0c060;
    --amber: #d97706; --amber-dk: #b45309;
}
*, *::before, *::after { box-sizing: border-box; }
body { font-family: var(--ff-body); background: var(--ground); color: var(--ink); }
.nep { font-family: var(--ff-nep); }

.ce-wrap { max-width: 760px; margin: 0 auto; padding: 2rem 1.5rem 3rem; }

.ce-hero {
    background: linear-gradient(135deg, var(--navy) 0%, var(--navy-mid) 60%, var(--navy-light) 100%);
    border-radius: var(--r-lg); padding: 1.5rem 1.75rem; margin-bottom: 1.25rem;
    display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
    box-shadow: 0 8px 40px rgba(15,32,68,.14);
}
.ce-hero-left { display: flex; align-items: center; gap: 1rem; }
.ce-hero-icon {
    width: 50px; height: 50px; border-radius: var(--r); flex-shrink: 0;
    background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2);
    display: flex; align-items: center; justify-content: center; font-size: 22px; color: var(--gold-lt);
}
.ce-hero-title { font-size: 1.25rem; font-weight: 700; color: #fff; }
.ce-hero-sub { font-size: .78rem; color: rgba(255,255,255,.65); margin-top: 2px; }
.ce-badge-sa {
    background: rgba(240,192,96,.15); border: 1px solid rgba(240,192,96,.45); color: var(--gold-lt);
    font-size: .72rem; font-weight: 700; letter-spacing: .06em; padding: .35rem .8rem; border-radius: 6px;
}

.ce-flash { padding: .8rem 1.1rem; border-radius: var(--r); margin-bottom: 1rem; font-size: .875rem; font-weight: 500; line-height: 1.5; }
.ce-flash.ok  { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-bd); }
.ce-flash.err { background: #fee2e2; color: #7f1d1d; border: 1px solid #fca5a5; border-left: 4px solid var(--danger); }

.ce-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r-lg); box-shadow: 0 4px 24px rgba(15,32,68,.10); overflow: hidden; }
.ce-body { padding: 1.75rem; }
.ce-step { font-size: .7rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--gold); margin-bottom: 1rem; }

.ce-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.1rem; }
.ce-field { display: flex; flex-direction: column; gap: .35rem; }
.ce-label { font-size: .8rem; font-weight: 600; color: var(--navy); }
.ce-req { color: var(--danger); }
.ce-input {
    width: 100%; border: 1.5px solid var(--line); border-radius: 8px; padding: .65rem .85rem;
    font-size: .95rem; font-family: inherit; background: var(--ground); color: var(--ink); outline: none;
}
.ce-input:focus { border-color: var(--amber); background: #fff; box-shadow: 0 0 0 3px rgba(217,119,6,.12); }
.ce-field.err .ce-input { border-color: var(--danger); background: var(--danger-bg); }
.ce-err { font-size: .76rem; color: var(--danger); font-weight: 500; }
.ce-hint { font-size: .74rem; color: var(--ink-muted); }
.ce-num { font-family: var(--ff-mono); letter-spacing: .04em; }

.ce-foot { background: var(--ground); border-top: 1px solid var(--line); padding: 1rem 1.75rem; display: flex; justify-content: flex-end; }
.ce-btn {
    display: inline-flex; align-items: center; gap: .4rem; border: none; border-radius: 8px; cursor: pointer;
    padding: .65rem 1.5rem; font-size: .9rem; font-weight: 600; font-family: inherit;
    background: var(--amber); color: #fff; box-shadow: 0 2px 10px rgba(217,119,6,.22);
}
.ce-btn:hover { background: var(--amber-dk); }

.ce-note { margin-top: 1rem; font-size: .78rem; color: var(--ink-muted); line-height: 1.6; }

@media (max-width: 600px) {
    .ce-grid { grid-template-columns: 1fr; }
    .ce-body { padding: 1.25rem; }
    .ce-btn { width: 100%; justify-content: center; }
}
</style>

<div class="ce-wrap">

    <div class="ce-hero">
        <div class="ce-hero-left">
            <div class="ce-hero-icon"><i class="bi bi-pencil-square"></i></div>
            <div>
                <div class="ce-hero-title"><span class="nep">चलानी</span> सम्पादन — Edit Chalani</div>
                <div class="ce-hero-sub">Select the fiscal year and enter the Chalani Number to open it for editing.</div>
            </div>
        </div>
        <span class="ce-badge-sa"><i class="bi bi-shield-lock"></i> SUPER ADMIN</span>
    </div>

    @if(session('success'))
        <div class="ce-flash ok">✅ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ce-flash err">❌ {{ session('error') }}</div>
    @endif
    @if(!empty($errors['lookup']))
        <div class="ce-flash err">❌ {{ $errors['lookup'] }}</div>
    @endif

    <div class="ce-card">
        <form method="GET" action="{{ route('chalani-edit.index') }}" id="findForm" novalidate>
            <div class="ce-body">
                <div class="ce-step"><i class="bi bi-search"></i> Find Chalani</div>
                <div class="ce-grid">

                    <div class="ce-field {{ isset($errors['fy']) ? 'err' : '' }}">
                        <label class="ce-label" for="fy">आर्थिक वर्ष (Fiscal Year) <span class="ce-req">*</span></label>
                        <select class="ce-input" id="fy" name="fy" required>
                            @foreach($fyOptions as $fy)
                                <option value="{{ (int) $fy->fiscal_year_master_id }}" {{ (int) $fyId === (int) $fy->fiscal_year_master_id ? 'selected' : '' }}>
                                    {{ $fy->fy }}
                                </option>
                            @endforeach
                        </select>
                        @isset($errors['fy'])<span class="ce-err">⚠ {{ $errors['fy'] }}</span>@else<span class="ce-hint">Current fiscal year is selected by default</span>@endisset
                    </div>

                    <div class="ce-field {{ isset($errors['chalani_number']) ? 'err' : '' }}">
                        <label class="ce-label" for="chalani_number">चलानी नम्बर (Chalani No.) <span class="ce-req">*</span></label>
                        <input class="ce-input ce-num" type="text" id="chalani_number" name="chalani_number"
                               value="{{ $numInput }}" inputmode="numeric" maxlength="6" autocomplete="off"
                               placeholder="e.g. 1548" required autofocus>
                        @isset($errors['chalani_number'])<span class="ce-err">⚠ {{ $errors['chalani_number'] }}</span>@else<span class="ce-hint">Digits only (English or Nepali)</span>@endisset
                    </div>

                </div>
            </div>
            <div class="ce-foot">
                <button type="submit" class="ce-btn"><i class="bi bi-search"></i> Find &amp; Edit</button>
            </div>
        </form>
    </div>

    <p class="ce-note">
        <i class="bi bi-info-circle"></i>
        Only Chalani entries that already have an assigned number can be edited.
        Chalani Number, Chalani Miti and Fiscal Year cannot be changed. Every change is logged with your username.
    </p>
</div>

<script>
document.getElementById('chalani_number').addEventListener('input', function () {
    // Keep only English / Nepali digits.
    var cleaned = this.value.replace(/[^0-9०-९]/g, '');
    if (cleaned !== this.value) this.value = cleaned;
});
</script>
@endsection
