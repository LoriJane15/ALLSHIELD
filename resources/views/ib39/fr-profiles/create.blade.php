@extends('layouts.skydash-v')
@section('title', 'Record Surfaced Former Rebel')
@section('heading', 'Record Surfaced Former Rebel')

@push('styles')
<style>
    .surfaced-fr-container {
        max-width: 1120px;
        margin: 0 auto;
        padding-bottom: 2rem;
    }
    .history-nav-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 0.75rem 1.25rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .history-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        border: 1px solid rgba(11, 77, 162, 0.2);
        font-size: 0.72rem;
        font-weight: 750;
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .module-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        color: #334155;
        font-size: 0.8125rem;
        font-weight: 700;
        padding: 0.4rem 0.85rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        text-decoration: none !important;
        transition: all 0.2s ease;
    }
    .module-back-link:hover {
        background: #eef4fc;
        border-color: rgba(11, 77, 162, 0.35);
        color: #002858;
        transform: translateX(-2px);
    }
    .module-back-link i {
        font-size: 1.1rem;
    }
    .module-breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.8125rem;
        color: #64748b;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .module-breadcrumb li a {
        color: #475569;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.15s ease;
    }
    .module-breadcrumb li a:hover {
        color: #0b4da2;
    }
    .module-breadcrumb li.active {
        color: #002858;
        font-weight: 700;
    }
    .module-breadcrumb .separator {
        color: #cbd5e1;
        font-size: 0.75rem;
    }
    .surfaced-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%) !important;
        border: 1.5px solid #cbd5e1 !important;
        border-left: 4px solid #002858 !important;
        border-radius: 16px !important;
        color: #0f172a !important;
        padding: 1.35rem 1.75rem !important;
        margin-bottom: 1.35rem !important;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08) !important;
        position: relative !important;
        overflow: hidden !important;
    }
    .surfaced-hero::after {
        display: none;
    }
    .hero-main {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        min-width: 0;
        position: relative;
        z-index: 1;
    }
    .hero-icon-box {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        flex: 0 0 52px;
        border-radius: 14px;
        background: #eef4fc;
        border: 1.5px solid rgba(11, 77, 162, 0.2);
        color: #002858;
        font-size: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 40, 88, 0.08);
    }
    .hero-eyebrow {
        color: #d98200;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.2rem;
    }
    .surfaced-hero h1 {
        color: #0f172a !important;
        font-size: 1.35rem !important;
        font-weight: 800 !important;
        letter-spacing: -0.02em !important;
        margin-bottom: 0.2rem !important;
        line-height: 1.25 !important;
    }
    .surfaced-hero p {
        color: #475569 !important;
        font-size: 0.85rem !important;
        margin: 0 !important;
        font-weight: 500 !important;
    }
    .hero-ref-badge {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        background: #eef4fc;
        border: 1.5px solid rgba(11, 77, 162, 0.22);
        border-radius: 12px;
        padding: 0.65rem 1rem;
        color: #002858;
        font-size: 0.78rem;
        position: relative;
        z-index: 1;
    }
    .hero-ref-badge i {
        color: #0b4da2;
        font-size: 1.35rem;
    }
    .surfaced-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
        overflow: hidden;
    }
    .surfaced-card-body {
        padding: 2rem;
    }
    .privacy-notice {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.18);
        border-left: 4px solid #002858;
        border-radius: 10px;
        padding: 1rem 1.25rem;
        margin-bottom: 2rem;
        color: #1e3a5f;
        font-size: 0.8125rem;
        line-height: 1.5;
    }
    .privacy-notice i {
        color: #002858;
        font-size: 1.25rem;
        margin-top: 0.05rem;
    }
    .form-segment {
        margin-bottom: 2.25rem;
    }
    .form-segment:last-of-type {
        margin-bottom: 1.25rem;
    }
    .segment-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 1.5px solid #e2e8f0;
        margin-bottom: 1.5rem;
    }
    .segment-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        background: #eef4fc;
        color: #002858;
        border: 1px solid rgba(11, 77, 162, 0.2);
        font-size: 0.75rem;
        font-weight: 800;
        border-radius: 8px;
    }
    .segment-title {
        color: #0f172a;
        font-size: 1rem;
        font-weight: 750;
        margin: 0;
    }
    .segment-desc {
        color: #64748b;
        font-size: 0.75rem;
        margin: 0 0 0 auto;
    }
    .form-group label, .field-label {
        color: #334155;
        font-size: 0.78rem;
        font-weight: 700;
        margin-bottom: 0.4rem;
    }
    .required-mark {
        color: #ef4444;
        font-weight: 700;
    }
    .surfaced-fr-container .form-control {
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.875rem;
        color: #0f172a;
        background: #ffffff;
        padding: 0.62rem 0.95rem;
        min-height: 44px;
        transition: all 0.16s ease;
    }
    .surfaced-fr-container .form-control:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14);
        outline: none;
    }
    .surfaced-fr-container .form-control[readonly] {
        background-color: #f8fafc;
        color: #475569;
        border-color: #cbd5e1;
    }
    .radio-pills {
        display: flex;
        gap: 0.85rem;
    }
    .radio-pill-label {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.65rem 1.25rem;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: #334155;
        font-size: 0.84rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .radio-pill-label:hover {
        border-color: #0b4da2;
        background: #f8fbff;
    }
    .radio-pill-label:has(input:checked) {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        box-shadow: 0 0 0 1px #0b4da2;
    }
    .radio-pill-label input {
        accent-color: #0b4da2;
    }
    .conditional-field[hidden] {
        display: none !important;
    }
    .invalid-feedback {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        color: #ef4444;
    }
    .character-hint {
        color: #94a3b8;
        font-size: 0.72rem;
        margin-top: 0.35rem;
    }
    .form-footer-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.85rem;
        padding-top: 1.5rem;
        border-top: 1px solid #f1f5f9;
        margin-top: 1.25rem;
    }
    .btn-submit-custom {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: linear-gradient(135deg, #002858, #0b4da2);
        border: none;
        color: #ffffff;
        font-size: 0.84rem;
        font-weight: 700;
        padding: 0.72rem 1.55rem;
        border-radius: 10px;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.42);
        transition: all 0.18s ease;
    }
    .btn-submit-custom:hover, .btn-submit-custom:focus {
        filter: brightness(1.07);
        color: #ffffff;
        box-shadow: 0 8px 18px -6px rgba(0, 40, 88, 0.5);
        transform: translateY(-1px);
    }
    .btn-cancel-custom {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-size: 0.84rem;
        font-weight: 650;
        padding: 0.7rem 1.35rem;
        border-radius: 10px;
        text-decoration: none !important;
        transition: all 0.2s ease;
    }
    .btn-cancel-custom:hover, .btn-cancel-custom:focus {
        background: #f1f5f9;
        color: #0f172a;
    }
    @media(max-width:767px){
        .surfaced-hero {
            flex-direction: column;
            align-items: flex-start;
            gap: 1.25rem;
            padding: 1.25rem;
        }
        .hero-ref-badge {
            width: 100%;
        }
        .surfaced-card-body {
            padding: 1.25rem;
        }
        .segment-header {
            flex-wrap: wrap;
        }
        .segment-desc {
            margin: 0;
            width: 100%;
        }
        .form-footer-actions {
            flex-direction: column-reverse;
        }
        .btn-submit-custom, .btn-cancel-custom {
            width: 100%;
        }
    }
</style>
@endpush


@section('content')
<div class="surfaced-fr-container">
    {{-- Modern Hero Banner --}}
    <header class="surfaced-hero">
        <div class="hero-main">
            <div class="hero-icon-box">
                <i class="mdi mdi-account-plus-outline" aria-hidden="true"></i>
            </div>
            <div>
                <h1>Record Surfaced Former Rebel</h1>
            </div>
        </div>
        <div class="hero-ref-badge" aria-label="Former Rebel reference number">
            <i class="mdi mdi-shield-check" aria-hidden="true"></i>
            <div>
                <span class="d-block" style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">Former Rebel Reference Number</span>
                <strong class="d-block font-monospace" style="font-size: 1.05rem; color: #002858;">{{ $nextReferenceNumber }}</strong>
            </div>
        </div>
    </header>

    {{-- Main Form Card --}}
    <form method="POST" action="{{ route('ib39.fr-profiles.store') }}" class="surfaced-card" data-surfaced-fr-form novalidate>
        @csrf
        <div class="surfaced-card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Review the highlighted fields.</strong> The surfaced Former Rebel record was not saved.
                </div>
            @endif

            {{-- Segment 1: Former Rebel Name --}}
            <section class="form-segment" aria-labelledby="name-heading">
                <div class="segment-header">
                    <span class="segment-num">1</span>
                    <h2 id="name-heading" class="segment-title">Former Rebel Identity</h2>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="first_name">First name <span class="required-mark">*</span></label>
                        <input id="first_name" name="first_name" value="{{ old('first_name') }}" maxlength="100" class="form-control @error('first_name') is-invalid @enderror" placeholder="Enter first name" autocomplete="off" required>
                        @error('first_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="last_name">Last name <span class="required-mark">*</span></label>
                        <input id="last_name" name="last_name" value="{{ old('last_name') }}" maxlength="100" class="form-control @error('last_name') is-invalid @enderror" placeholder="Enter last name" autocomplete="off" required>
                        @error('last_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            {{-- Segment 2: Classification --}}
            <section class="form-segment" aria-labelledby="classification-heading">
                <div class="segment-header">
                    <span class="segment-num">2</span>
                    <h2 id="classification-heading" class="segment-title">Classification</h2>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="category">Former Rebel category <span class="required-mark">*</span></label>
                        <select id="category" name="category" class="form-control @error('category') is-invalid @enderror" required data-category>
                            <option value="">Select a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->value }}</option>
                            @endforeach
                        </select>
                        @error('category')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6 form-group conditional-field" data-other-category-field hidden>
                        <label for="other_category_specification">Other category specification <span class="required-mark">*</span></label>
                        <input id="other_category_specification" name="other_category_specification" value="{{ old('other_category_specification') }}" maxlength="255" class="form-control @error('other_category_specification') is-invalid @enderror" placeholder="Specify category" disabled>
                        @error('other_category_specification')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            {{-- Segment 3: Surfacing Location --}}
            <section class="form-segment" aria-labelledby="location-heading">
                <div class="segment-header">
                    <span class="segment-num">3</span>
                    <h2 id="location-heading" class="segment-title">Surfacing Location & Date</h2>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="province">Province <span class="required-mark">*</span></label>
                        <input id="province" name="province" value="{{ old('province', $province) }}" class="form-control @error('province') is-invalid @enderror" readonly required>
                        @error('province')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="municipality_id">City or municipality <span class="required-mark">*</span></label>
                        <select id="municipality_id" name="municipality_id" class="form-control @error('municipality_id') is-invalid @enderror" required data-municipality>
                            <option value="">Select a city or municipality</option>
                            @foreach ($municipalities as $municipality)
                                <option value="{{ $municipality->id }}" @selected((string) old('municipality_id') === (string) $municipality->id)>{{ $municipality->name }}</option>
                            @endforeach
                        </select>
                        @error('municipality_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="barangay_id">Barangay <span class="text-muted font-weight-normal">(optional)</span></label>
                        <select id="barangay_id" name="barangay_id" class="form-control @error('barangay_id') is-invalid @enderror" data-barangay>
                            <option value="">No barangay selected</option>
                            @foreach ($municipalities as $municipality)
                                @foreach ($municipality->barangays as $barangay)
                                    <option value="{{ $barangay->id }}" data-municipality-id="{{ $municipality->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('barangay_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-8 form-group">
                        <label for="specific_location">Specific location <span class="text-muted font-weight-normal">(optional)</span></label>
                        <input id="specific_location" name="specific_location" value="{{ old('specific_location') }}" maxlength="500" class="form-control @error('specific_location') is-invalid @enderror" placeholder="Purok, landmark, or specific site details" autocomplete="off">
                        @error('specific_location')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="surfaced_at">Date of surfacing <span class="required-mark">*</span></label>
                        <input id="surfaced_at" name="surfaced_at" type="date" value="{{ old('surfaced_at') }}" max="{{ today()->toDateString() }}" class="form-control @error('surfaced_at') is-invalid @enderror" required>
                        @error('surfaced_at')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            {{-- Segment 4: Initial Details & Firearms --}}
            <section class="form-segment" aria-labelledby="details-heading">
                <div class="segment-header">
                    <span class="segment-num">4</span>
                    <h2 id="details-heading" class="segment-title">Firearms & Remarks</h2>
                </div>
                <div class="form-group mb-3">
                    <label class="field-label d-block">Possessed firearms <span class="required-mark">*</span></label>
                    <div class="radio-pills">
                        <label class="radio-pill-label">
                            <input type="radio" name="possessed_firearms" value="1" @checked((string) old('possessed_firearms') === '1')>
                            <span>Yes, possessed firearms</span>
                        </label>
                        <label class="radio-pill-label">
                            <input type="radio" name="possessed_firearms" value="0" @checked((string) old('possessed_firearms') === '0')>
                            <span>No firearms</span>
                        </label>
                    </div>
                    @error('possessed_firearms')<span class="invalid-feedback mt-1">{{ $message }}</span>@enderror
                </div>
                <div class="form-group mb-2">
                    <label for="initial_remarks">Initial remarks <span class="text-muted font-weight-normal">(optional)</span></label>
                    <textarea id="initial_remarks" name="initial_remarks" rows="4" maxlength="5000" class="form-control @error('initial_remarks') is-invalid @enderror" placeholder="Enter initial operational remarks...">{{ old('initial_remarks') }}</textarea>
                    <div class="character-hint">Maximum 5,000 characters. Do not include additional personal identifying information.</div>
                    @error('initial_remarks')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </section>

            {{-- Footer Action Buttons --}}
            <div class="form-footer-actions">
                <a href="{{ route('ib39.fr-profiles.index') }}" class="btn-cancel-custom">Cancel</a>
                <button type="submit" class="btn-submit-custom" data-submit-button>
                    <i class="mdi mdi-content-save-outline"></i>
                    <span>Record Surfaced Former Rebel</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.querySelector('[data-surfaced-fr-form]');
    if (!form) return;

    var category = form.querySelector('[data-category]');
    var otherCategoryField = form.querySelector('[data-other-category-field]');
    var otherCategoryInput = otherCategoryField.querySelector('input');
    var municipality = form.querySelector('[data-municipality]');
    var barangay = form.querySelector('[data-barangay]');

    function setField(field, control, visible, clear) {
        field.hidden = !visible;
        control.disabled = !visible;
        control.required = visible;
        if (!visible && clear) control.value = '';
    }

    function syncCategory(clear) {
        setField(otherCategoryField, otherCategoryInput, category.value === 'Other', clear);
    }

    function syncBarangays(clearInvalid) {
        var municipalityId = municipality.value;
        var selectedOption = barangay.options[barangay.selectedIndex];
        if (clearInvalid && selectedOption && selectedOption.value && selectedOption.dataset.municipalityId !== municipalityId) {
            barangay.value = '';
        }
        Array.prototype.forEach.call(barangay.options, function (option) {
            if (!option.value) {
                option.disabled = false;
                option.hidden = false;
                return;
            }
            var matches = municipalityId !== '' && option.dataset.municipalityId === municipalityId;
            option.disabled = !matches;
            option.hidden = !matches;
        });
        barangay.disabled = municipalityId === '';
    }

    category.addEventListener('change', function () { syncCategory(true); });
    municipality.addEventListener('change', function () { syncBarangays(true); });
    form.addEventListener('submit', function () {
        var button = form.querySelector('[data-submit-button]');
        button.disabled = true;
        button.innerHTML = '<i class="mdi mdi-loading mdi-spin mr-1"></i><span>Saving...</span>';
    });

    syncCategory(false);
    syncBarangays(false);
}());
</script>
@endpush
