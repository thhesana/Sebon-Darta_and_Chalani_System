@extends('layouts.app')

@section('title', 'Edit Office')

@section('content')
<link href="{{ asset('vendor/bootstrap/5.3.0/bootstrap.min.css') }}" rel="stylesheet">
<style>
body { font-family: var(--ff-body); background: var(--ground); color: var(--ink); }
.page-header {
    background: var(--navy); color: #fff;
    padding: 18px 24px; border-radius: 10px; margin-bottom: 18px;
    display: flex; justify-content: space-between; align-items: center;
}
.page-header h4 { margin: 0; font-size: 20px; }
.form-card {
    background: #fff; border-radius: 10px;
    border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,.05);
    padding: 28px; max-width: 640px;
}
.form-label { font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
.form-control { font-size: 14px; border: 1px solid #d1d9e6; border-radius: 6px; padding: 9px 12px; }
.form-control:focus { border-color: #1b5faa; box-shadow: 0 0 0 2px #dbeafe; }
.form-control:disabled { background: #f8fafc; color: #94a3b8; }
.nepali-input { font-family: var(--ff-nep); font-size: 15px; }
.btn-save { background: var(--navy); color: #fff; border: none; padding: 9px 28px; border-radius: 6px; font-size: 14px; font-weight: 600; }
.btn-save:hover { background: #1b5faa; }
.id-badge { background: #e8f0fe; color: #1b5faa; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
</style>
<div class="container-fluid mt-4 mb-5 px-4">

    <div class="page-header">
        <div>
            <h4>Edit Office &nbsp;<span class="id-badge">ID: {{ $id }}</span></h4>
        </div>
        <a href="{{ route('offices.index') }}" class="btn btn-light btn-sm">← Back to List</a>
    </div>

    @if(!empty($errors))
        <div class="alert alert-danger" style="max-width:640px;">
            @foreach($errors as $err) {{ $err }}<br> @endforeach
        </div>
    @endif

    <div class="form-card">
        <form method="POST" action="{{ route('offices.update', $id) }}">
            @csrf
            <input type="hidden" name="id" value="{{ $id }}">

            <div class="mb-3">
                <label class="form-label">Office ID</label>
                <input type="text" class="form-control" value="{{ $id }}" disabled>
            </div>
            <div class="mb-4">
                <label class="form-label">English Name <span class="text-danger">*</span></label>
                <input type="text" name="engName" class="form-control"
                       placeholder="e.g. Ministry of Finance"
                       value="{{ $engName }}">
            </div>
            <div class="mb-4">
                <label class="form-label">Nepali Name <span class="text-danger">*</span></label>
                <input type="text" name="nepaliName" class="form-control nepali-input"
                       placeholder="e.g. अर्थ मन्त्रालय"
                       value="{{ $nepaliName }}">
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-save">Update Office</button>
                <a href="{{ route('offices.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

</div>
<script src="{{ asset('vendor/bootstrap/5.3.0/bootstrap.bundle.min.js') }}"></script>
@endsection
