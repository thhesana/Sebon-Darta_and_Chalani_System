{{-- Shared fields for Add / Edit Fiscal Year. Live validation: public/js/fiscal-year-form.js --}}
<div class="mb-3">
    <label class="form-label" for="fy">Fiscal Year</label>
    <input type="text" id="fy" name="fy" class="form-control {{ isset($errors['fy']) ? 'is-invalid' : '' }}"
           value="{{ $form['fy'] }}"
           maxlength="5" placeholder="e.g. 86/87" inputmode="numeric" autocomplete="off"
           title="Two digits / two digits only, e.g. 86/87">
    <div class="invalid-feedback" data-error-for="fy">{{ $errors['fy'] ?? '' }}</div>
</div>

<div class="mb-3">
    <label class="form-label" for="fy_startdate">Start Date</label>
    <input type="date" id="fy_startdate" name="fy_startdate" class="form-control"
           value="{{ $form['fy_startdate'] }}">
    <div class="invalid-feedback" data-error-for="fy_startdate">{{ $errors['fy_startdate'] ?? '' }}</div>
</div>

<div class="mb-3">
    <label class="form-label" for="fy_enddate">End Date</label>
    <input type="date" id="fy_enddate" name="fy_enddate" class="form-control"
           value="{{ $form['fy_enddate'] }}">
    <div class="invalid-feedback" data-error-for="fy_enddate">{{ $errors['fy_enddate'] ?? '' }}</div>
</div>

<div class="mb-3">
    <label class="form-label" for="fy_status">Status</label>
    <select id="fy_status" name="fy_status" class="form-control">
        <option value="Active" {{ ($form['fy_status'] ?? '') === 'Active' ? 'selected' : '' }}>Active</option>
        <option value="Inactive" {{ ($form['fy_status'] ?? '') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
    </select>
    <div class="invalid-feedback" data-error-for="fy_status">{{ $errors['fy_status'] ?? '' }}</div>
</div>

<script src="{{ asset('js/fiscal-year-form.js') }}"></script>
