@extends('layouts.skydash-v')
@section('title', 'Edit Former Rebel')
@section('heading', 'Edit Former Rebel')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield mblrc-dashboard-container">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title mb-1">Edit Former Rebel Profile</h1>
            <p class="sa-hero-subtitle">{{ $fr->classified_id }} &middot; {{ trim($fr->firstname.' '.$fr->lastname) }}</p>
        </div>
        <div class="sa-header-chips">
            <a href="{{ route('mblrc.fr.index') }}" class="sa-btn-clear">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('mblrc.fr.update', $fr) }}">
        @csrf
        @method('PUT')

        @include('mblrc.fr._form')

        <div class="mblrc-action-bar mt-4">
            <a href="{{ route('mblrc.fr.show', $fr) }}" class="sa-btn-clear">Cancel</a>
            <button type="submit" class="sa-header-btn-primary">
                <i class="mdi mdi-check"></i>
                <span>Save Changes</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const muni = document.querySelector('[data-barangay-source]');
    if (!muni) return;
    const target = document.querySelector(muni.dataset.barangayTarget);
    if (!target) return;
    muni.addEventListener('change', async () => {
        target.innerHTML = '<option value="">Loading…</option>';
        if (!muni.value) {
            target.innerHTML = '<option value="">Select barangay</option>';
            return;
        }
        const url = `${muni.dataset.barangaySource}?municipality_id=${muni.value}`;
        const rows = await fetch(url, { headers: { Accept: 'application/json' } }).then((r) => r.json());
        target.innerHTML = '<option value="">Select barangay</option>'
            + rows.map((b) => `<option value="${b.id}">${b.name}</option>`).join('');
    });
})();
</script>
@endpush
