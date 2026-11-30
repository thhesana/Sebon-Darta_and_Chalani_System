@extends('layouts.app')

@section('title', 'Add Fiscal Year')

@section('content')
<link href="{{ asset('vendor/bootstrap/5.3.0/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.css') }}" rel="stylesheet">
<script src="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js') }}"></script>
<script src="{{ asset('js/bs-date.js') }}"></script>

<style>
body { background: var(--ground); font-family: var(--ff-body); }
.card-box {
    max-width:600px; margin:40px auto;
    background:#fff; padding:25px;
    border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.05);
}
.form-label { font-weight:600; }
.btn-save { background: var(--navy); color:#fff; }
.btn-save:hover { background: var(--navy-mid); }
</style>

<div class="card-box">
    <h4 class="mb-3">Add Fiscal Year</h4>

    @if(isset($errors['db']))
        <div class="alert alert-danger">{{ $errors['db'] }}</div>
    @endif

    <form method="POST" action="{{ route('fiscal-years.store') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label">Fiscal Year</label>
            <input type="text" name="fy" class="form-control"
                   value="{{ $form['fy'] }}">
            <small class="text-danger">{{ $errors['fy'] ?? '' }}</small>
        </div>

        <div class="mb-3">
            <label class="form-label">Start Date</label>
            <input type="date" name="fy_startdate" class="form-control"
                   value="{{ $form['fy_startdate'] }}">
            <small class="text-danger">{{ $errors['fy_startdate'] ?? '' }}</small>
        </div>

        <div class="mb-3">
            <label class="form-label">End Date</label>
            <input type="date" name="fy_enddate" class="form-control"
                   value="{{ $form['fy_enddate'] }}">
            <small class="text-danger">{{ $errors['fy_enddate'] ?? '' }}</small>
        </div>

        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="fy_status" class="form-control">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>

        <div class="d-flex justify-content-between">
            <a href="{{ route('fiscal-years.index') }}" class="btn btn-secondary">Back</a>
            <button type="submit" class="btn btn-save">Save</button>
        </div>

    </form>
</div>
@endsection
