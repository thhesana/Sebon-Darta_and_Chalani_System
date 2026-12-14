@extends('layouts.app')

@section('title', 'My Profile | Darta & Chalani System')

@push('styles')
<link href="{{ asset('vendor/bootstrap-icons/1.10.5/bootstrap-icons.css') }}" rel="stylesheet">
<style>
.pf-wrap { max-width: 1100px; margin: 28px auto 40px; padding: 0 20px; font-family: var(--ff-body); color: var(--ink); }
.pf-flash { background: var(--success-bg); border: 1px solid var(--success-bd); color: var(--success);
            padding: 10px 14px; border-radius: var(--r-sm); margin-bottom: 16px; font-size: var(--fs-base); }

.pf-banner { display: flex; align-items: center; gap: 16px; padding: 22px 24px; border-radius: var(--r-lg);
             background: linear-gradient(90deg, var(--navy), var(--navy-light)); color: #fff; box-shadow: var(--shadow); }
.pf-avatar { width: 56px; height: 56px; border-radius: 50%; background: #fff; color: var(--navy);
             display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem; flex-shrink: 0; }
.pf-name { font-size: var(--fs-lg); font-weight: 700; margin: 0; }
.pf-sub  { font-size: var(--fs-sm); opacity: .85; margin-top: 2px; }
.pf-chip { display: inline-block; margin-left: 8px; padding: 2px 8px; border-radius: 999px; font-size: var(--fs-xs);
           background: var(--gold); color: #fff; font-weight: 700; letter-spacing: .03em; vertical-align: middle; }

.pf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
@media (max-width: 800px) { .pf-grid { grid-template-columns: 1fr; } }

.pf-card { background: var(--surface); border-radius: var(--r-lg); box-shadow: var(--shadow-sm); padding: 20px 22px; }
.pf-card-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
.pf-card-title { font-size: var(--fs-md); font-weight: 700; color: var(--navy); margin: 0; display: flex; align-items: center; gap: 8px; }
.pf-card-sub { font-size: var(--fs-sm); color: var(--ink-muted); margin: -8px 0 14px; }

.pf-field { padding: 10px 0; border-top: 1px solid var(--line-soft); }
.pf-field:first-of-type { border-top: 0; }
.pf-label { font-size: var(--fs-xs); text-transform: uppercase; letter-spacing: .05em; font-weight: 600; color: var(--ink-muted); }
.pf-value { margin-top: 3px; font-size: var(--fs-base); color: var(--ink); }
.pf-muted { color: var(--ink-faint); font-style: italic; }
.pf-note  { font-size: var(--fs-xs); color: var(--ink-muted); margin-top: 2px; }

.pf-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: var(--r-sm);
          border: 1px solid var(--navy-light); color: var(--navy-light); background: #fff; text-decoration: none;
          font-size: var(--fs-sm); font-weight: 600; }
.pf-btn:hover { background: var(--navy-light); color: #fff; }

.pf-badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: var(--fs-xs); font-weight: 700; letter-spacing: .03em; }
.pf-badge.ok   { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-bd); }
.pf-badge.bad  { background: var(--danger-bg);  color: var(--danger-dk); border: 1px solid var(--danger-bd); }
.pf-badge.warn { background: var(--warning-bg); color: var(--warning); border: 1px solid var(--warning-bd); }

.pf-history { margin-top: 20px; }
.pf-table { width: 100%; border-collapse: collapse; font-size: var(--fs-sm); }
.pf-table th { background: #eef2f7; color: var(--ink-soft); text-transform: uppercase; font-size: var(--fs-xs); font-weight: 600;
               letter-spacing: .05em; text-align: left; padding: 10px 14px; border-bottom: 2px solid rgba(15,39,68,.2); }
.pf-table td { padding: 11px 14px; border-bottom: 1px solid var(--line); color: var(--ink-soft); }
.pf-table tbody tr:nth-child(even) { background: rgba(248,250,252,.65); }
.pf-table tbody tr:hover { background: #f8fafc; }
.pf-mono { font-family: var(--ff-mono); font-size: var(--fs-xs); }
.pf-empty { text-align: center; color: var(--ink-muted); padding: 22px !important; }
</style>
@endpush

@section('content')
@php
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y, h:i A') : null;
    $initials = strtoupper(substr($user->username, 0, 2));
@endphp

<div class="pf-wrap">

    @if(session('success'))
        <div class="pf-flash"><i class="bi bi-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if($loadError)
        <div class="pf-flash" style="background:var(--warning-bg);border-color:var(--warning-bd);color:var(--warning);">
            <i class="bi bi-exclamation-triangle"></i> Profile details could not be loaded right now. Please try again later.
        </div>
    @endif

    {{-- Banner --}}
    <div class="pf-banner">
        <div class="pf-avatar">{{ $initials }}</div>
        <div>
            <p class="pf-name">
                {{ $user->username }}
                @if($user->isSuperAdmin())<span class="pf-chip">SUPER ADMIN</span>@endif
            </p>
            @if($user->Role)<div class="pf-sub">{{ $user->Role }}</div>@endif
        </div>
    </div>

    <div class="pf-grid">

        {{-- Account Details --}}
        <div class="pf-card">
            <div class="pf-card-head">
                <h6 class="pf-card-title"><i class="bi bi-person-vcard"></i> Account Details</h6>
            </div>

            <div class="pf-field">
                <div class="pf-label">Username</div>
                <div class="pf-value">{{ $user->username }}</div>
            </div>
            <div class="pf-field">
                <div class="pf-label">Last Successful Login</div>
                <div class="pf-value">
                    @if($previousLogin) {{ $fmt($previousLogin) }}
                    @elseif($hasSnapshot) <span class="pf-muted">This is your first recorded login</span>
                    @else — @endif
                </div>
                @if($hasSnapshot)<div class="pf-note">Before your current session</div>@endif
            </div>
        </div>

        {{-- Password Security --}}
        <div class="pf-card">
            <div class="pf-card-head">
                <h6 class="pf-card-title"><i class="bi bi-shield-lock"></i> Password Security</h6>
                <a href="{{ route('profile.password') }}" class="pf-btn"><i class="bi bi-key"></i> Change Password</a>
            </div>

            <div class="pf-field">
                <div class="pf-label">Password Last Changed</div>
                <div class="pf-value">
                    @if($profile->password_changed_at) {{ $fmt($profile->password_changed_at) }}
                    @else <span class="pf-muted">Not recorded yet</span> @endif
                </div>
            </div>
            <div class="pf-field">
                <div class="pf-label">Failed Login Attempts</div>
                <div class="pf-value">
                    <span class="pf-badge {{ $failedAttempts > 0 ? 'bad' : 'ok' }}">{{ $failedAttempts }}</span>
                </div>
                @if($failedAttempts > 0 && $lastFailed)
                    <div class="pf-note">Last failed: {{ $fmt($lastFailed) }}</div>
                @endif
                <div class="pf-note">Since your previous successful login</div>
            </div>
        </div>
    </div>

    {{-- Login Audit History --}}
    <div class="pf-card pf-history">
        <div class="pf-card-head">
            <h6 class="pf-card-title"><i class="bi bi-clock-history"></i> Last 12 Login Activity</h6>
        </div>
        <p class="pf-card-sub">IP address, status, and time of your recent sign-in attempts</p>

        <div style="overflow-x:auto;">
            <table class="pf-table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Date &amp; Time</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($history as $h)
                    @php
                        $status = strtoupper((string) $h->login_status);
                        $cls = $status === 'SUCCESS' ? 'ok' : (str_contains($status, 'FAILED') ? 'bad' : 'warn');
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $fmt($h->attempt_time) }}</td>
                        <td class="pf-mono">{{ $h->ip_address ?: '—' }}</td>
                        <td><span class="pf-badge {{ $cls }}">{{ str_replace('_', ' ', $status) }}</span></td>
                        <td>{{ $h->additional_info ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="pf-empty">No login activity recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
