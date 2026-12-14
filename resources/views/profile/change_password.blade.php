@extends('layouts.app')

@section('title', 'Change Password | Darta & Chalani System')

@push('styles')
<link href="{{ asset('vendor/bootstrap-icons/1.10.5/bootstrap-icons.css') }}" rel="stylesheet">
<style>
.cp-card { max-width: 460px; margin: 40px auto; background: var(--surface); border-radius: var(--r-lg);
           box-shadow: var(--shadow-sm); padding: 26px 28px; font-family: var(--ff-body); }
.cp-title { font-size: var(--fs-lg); font-weight: 700; color: var(--navy); margin: 0 0 18px; display: flex; gap: 8px; align-items: center; }
.cp-group { margin-bottom: 14px; }
.cp-group label { display: block; font-size: var(--fs-sm); font-weight: 600; color: var(--ink-soft); margin-bottom: 5px; }
.cp-group input { width: 100%; box-sizing: border-box; padding: 9px 11px; border: 1px solid var(--line); border-radius: var(--r-sm);
                  font-size: var(--fs-base); font-family: inherit; }
.cp-group input:focus { outline: none; border-color: var(--navy-light); box-shadow: 0 0 0 3px var(--accent-lt); }
.cp-group input.invalid { border-color: var(--danger); }
.cp-error { color: var(--danger); font-size: var(--fs-xs); margin-top: 4px; }
.cp-hint  { color: var(--ink-muted); font-size: var(--fs-xs); margin-top: 4px; }
.cp-actions { display: flex; justify-content: space-between; margin-top: 20px; }
.cp-btn { padding: 8px 18px; border-radius: var(--r-sm); font-size: var(--fs-sm); font-weight: 600; cursor: pointer; text-decoration: none; border: 0; }
.cp-btn.back { background: var(--line); color: var(--ink-soft); }
.cp-btn.save { background: var(--navy); color: #fff; }
.cp-btn.save:hover { background: var(--navy-mid); }
</style>
@endpush

@section('content')
<div class="cp-card">
    <h5 class="cp-title"><i class="bi bi-key"></i> Change Password</h5>

    <form method="POST" action="{{ route('profile.password.update') }}" autocomplete="off">
        @csrf

        <div class="cp-group">
            <label for="old_password">Current Password</label>
            <input type="password" id="old_password" name="old_password" class="{{ $errors->has('old_password') ? 'invalid' : '' }}" required>
            @error('old_password')<div class="cp-error">{{ $message }}</div>@enderror
        </div>

        <div class="cp-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" class="{{ $errors->has('new_password') ? 'invalid' : '' }}" required minlength="6">
            @error('new_password')<div class="cp-error">{{ $message }}</div>@else<div class="cp-hint">At least 6 characters.</div>@enderror
        </div>

        <div class="cp-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" class="{{ $errors->has('confirm_password') ? 'invalid' : '' }}" required>
            @error('confirm_password')<div class="cp-error">{{ $message }}</div>@enderror
        </div>

        <div class="cp-actions">
            <a href="{{ route('profile.index') }}" class="cp-btn back">Back</a>
            <button type="submit" class="cp-btn save">Update Password</button>
        </div>
    </form>
</div>
@endsection
