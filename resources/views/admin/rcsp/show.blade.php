@extends('layouts.skydash-v')
@section('title', 'Retooled Community Support Program Monitoring Form')
@section('heading', 'Retooled Community Support Program Implementation Monitoring Form')

@php
    $reviewableForms = $forms->where('status', 'submitted');
    $isCurrentPhase = (int) $currentPhase->number === (int) $rcspBarangay->current_phase;
@endphp

@section('content')
    @if ($rcspBarangay->catalog_key === 'rcsp-demo-v1')
        @include('rcsp._demo_notice')
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="d-flex justify-content-end gap-2 mb-3">
        <a href="{{ route('admin.rcsp.timeline.show', $rcspBarangay) }}" class="rcsp-top-btn rcsp-top-btn-primary">
            <i class="mdi mdi-timeline-outline"></i> Implementation Timeline
        </a>
        <a href="{{ route('admin.rcsp.index') }}" class="rcsp-top-btn rcsp-top-btn-ghost">
            <i class="mdi mdi-arrow-left"></i> Back to list
        </a>
    </div>
    <!-- Form Backdrop -->
    <div class="form-backdrop p-4">
        <!-- Header Section -->
        <div class="text-center mb-4">
            <div class="d-flex justify-content-center align-items-center gap-3">
                <img src="{{ asset('assets/img/agencies/dilg.png') }}" alt="Department of the Interior and Local Government Logo" style="width: 100px;">
                <img src="{{ asset('assets/img/LGRC.GIF') }}" alt="KC Logo" style="width: 100px;">
            </div>
            <h6 class="fw-bold mt-3">Local Government Provincial</h6>
            <h6 class="fw-bold">Local Resource Center Province of {{ config('shield.jurisdiction.province') }}</h6>
            <h6 class="fw-bold">Region XI</h6>
            <h5 class="mt-5" style="color: #f88c01;">RETOOLED COMMUNITY SUPPORT PROGRAM IMPLEMENTATION <br> MONITORING FORM</h5>
            <p class="small mt-4">(This Report is pursuant to Unnumbered Memoranda dated September 10, 2019 and September 30, 2019: Memorandum <br> Circular No. 2019-169 dated October 11, 2019)</p>
            <div class="row text-center mt-3 mb-3">
                <div class="col-md-3">
                    <p><strong>Province:</strong> <span class="fw-bold" style="color: #f88c01;">{{ config('shield.jurisdiction.province') }}</span></p>
                </div>
                <div class="col-md-3">
                    <p><strong>City/Municipality:</strong> <span class="fw-bold" style="color: #f88c01;">{{ $rcspBarangay->municipality?->name }}</span></p>
                </div>
                <div class="col-md-3">
                    <p><strong>Barangay:</strong> <span class="fw-bold" style="color: #f88c01;">{{ $rcspBarangay->barangay?->name }}</span></p>
                </div>
                <div class="col-md-3">
                    <p><strong>File ID:</strong> <span class="fw-bold" style="color: #f88c01;">{{ $rcspBarangay->id }}</span></p>
                </div>
            </div>
            <p class="text-start">
                <strong style="color: #f88c01;">Phase {{ $currentPhase->number }} - {{ $currentPhase->display_name }}</strong><br>
                <em>{{ $currentPhase->display_name }}</em>
            </p>
        </div>

        <!-- Content Section -->
        <form action="{{ route('admin.rcsp.review', $rcspBarangay) }}" method="POST">
            @csrf
            <table class="table table-fixed">
                <thead>
                    <tr>
                        <th>Activities</th>
                        <th>Conduct</th>
                        <th>Status</th>
                        <th>Verification</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        @php $form = $forms->get($activity->id); @endphp
                        <tr>
                            <td>{{ $activity->description }}</td>

                            <td>
                                <div class="d-inline-flex align-items-center me-2">
                                    <input type="radio" class="form-check-input rcsp-conduct-radio" @checked($form && $form->conduct === 'yes') disabled>
                                    <label class="form-check-label ms-1"><i class="ti-check" style="color: green;"></i></label>
                                </div>
                                <div class="d-inline-flex align-items-center me-2">
                                    <input type="radio" class="form-check-input rcsp-conduct-radio" @checked($form && $form->conduct === 'no') disabled>
                                    <label class="form-check-label ms-1"><i class="ti-close" style="color: red;"></i></label>
                                </div>
                                <div class="d-inline-flex align-items-center">
                                    <input type="radio" class="form-check-input rcsp-conduct-radio" @checked($form && $form->conduct === 'n/a') disabled>
                                    <label class="form-check-label ms-1">N/A</label>
                                </div>
                            </td>

                            <td>
                                @if ($form?->status === 'submitted' && $isCurrentPhase)
                                    @include('admin.rcsp._review_fields', ['form' => $form])
                                @elseif ($form)
                                    @php
                                        $pillCls = match($form->status) {
                                            'approved' => 'rcsp-pill-approved',
                                            'disapproved' => 'rcsp-pill-disapproved',
                                            'to be complied', 'to be conducted' => 'rcsp-pill-amber',
                                            default => 'rcsp-pill-muted',
                                        };
                                    @endphp
                                    <span class="rcsp-status-chip {{ $pillCls }}">{{ ucfirst($form->status) }}</span>
                                    @if ($form->remarks)
                                        <p class="small text-muted mt-2 mb-0">{{ $form->remarks }}</p>
                                    @endif
                                @else
                                    <span class="rcsp-status-chip rcsp-pill-muted">Not submitted</span>
                                @endif
                            </td>

                            <td>
                                @if ($form && $form->file)
                                    <a href="{{ route('admin.rcsp.file', $form->id) }}"
                                       class="rcsp-file-btn" title="View File">
                                        <i class="ti-file"></i> View File
                                    </a>
                                @else
                                    <span class="rcsp-status-chip rcsp-pill-muted"><i class="ti-file me-1"></i> No File</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No activities in this phase.</td></tr>
                    @endforelse
                </tbody>
            </table>

            @if ($isCurrentPhase && $reviewableForms->isNotEmpty())
                <div class="text-end mt-4">
                    <button type="submit" class="rcsp-submit-btn">
                        <i class="mdi mdi-check-circle-outline"></i> Submit
                    </button>
                </div>
            @endif
        </form>
    </div>
@endsection

@push('styles')
<style>
    .form-backdrop {
        background-color: #fefefe;
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        padding: 20px;
        max-width: 100%;
    }

    /* Top action buttons */
    .rcsp-top-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.46rem 0.95rem;
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none !important;
        transition: all 0.18s ease;
    }
    .rcsp-top-btn-primary {
        background: #eaf2fc;
        color: #0b4da2;
        border: 1px solid #bfd7f5;
    }
    .rcsp-top-btn-primary:hover {
        background: #0b4da2;
        color: #ffffff !important;
        border-color: #0b4da2;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(11, 77, 162, 0.22);
    }
    .rcsp-top-btn-ghost {
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
    }
    .rcsp-top-btn-ghost:hover {
        background: #f8fafc;
        color: #002858 !important;
        border-color: #94a3b8;
        transform: translateY(-1px);
    }

    /* Conduct radio inputs */
    .rcsp-conduct-radio {
        width: 1.05rem;
        height: 1.05rem;
        accent-color: #002858;
        cursor: default;
        border-color: #94a3b8;
    }
    .rcsp-conduct-radio:checked {
        background-color: #002858;
        border-color: #002858;
    }

    /* Review select & remarks textarea */
    .rcsp-review-select {
        border-radius: 10px !important;
        border: 1.5px solid #cbd5e1 !important;
        padding: 0.48rem 2.1rem 0.48rem 0.85rem !important;
        font-size: 0.83rem !important;
        font-weight: 600 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.2s ease;
    }
    .rcsp-review-select:focus {
        border-color: #0b4da2 !important;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14) !important;
        outline: none !important;
    }
    .status-dropdown { transition: background-color 0.25s ease, color 0.25s ease, border-color 0.25s ease; }
    .status-approved { background-color: #eaf2fc !important; color: #0b4da2 !important; border-color: #93c5fd !important; }
    .status-disapproved { background-color: #fff1f2 !important; color: #be123c !important; border-color: #fda4af !important; }
    .status-to-be-complied { background-color: #fff8e6 !important; color: #a15c00 !important; border-color: #fcd34d !important; }
    .status-to-be-conducted { background-color: #eef6fd !important; color: #1a6fc4 !important; border-color: #bae6fd !important; }

    .rcsp-review-textarea {
        border-radius: 10px !important;
        border: 1.5px solid #cbd5e1 !important;
        padding: 0.55rem 0.8rem !important;
        font-size: 0.82rem !important;
        background: #ffffff !important;
        color: #1e293b !important;
        resize: vertical;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .rcsp-review-textarea:focus {
        border-color: #0b4da2 !important;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14) !important;
        outline: none !important;
    }
    .rcsp-review-textarea::placeholder {
        color: #94a3b8;
    }

    /* Verification & Status chips */
    .rcsp-file-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.42rem 0.85rem;
        border-radius: 9px;
        font-size: 0.78rem;
        font-weight: 700;
        background: #e8eef7;
        color: #002858;
        border: 1px solid rgba(0, 40, 88, 0.16);
        text-decoration: none !important;
        transition: all 0.18s ease;
        white-space: nowrap;
    }
    .rcsp-file-btn:hover {
        background: linear-gradient(135deg, #002858 0%, #0b4da2 100%);
        color: #ffffff !important;
        border-color: transparent;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 40, 88, 0.25);
    }

    .rcsp-status-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.3rem 0.72rem;
        border-radius: 9999px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .rcsp-pill-approved { background: #eaf2fc; color: #0b4da2; border: 1px solid #bfd7f5; }
    .rcsp-pill-disapproved { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
    .rcsp-pill-amber { background: #fff8e6; color: #a15c00; border: 1px solid #fcd34d; }
    .rcsp-pill-muted { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

    /* Submit button */
    .rcsp-submit-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.58rem 1.35rem;
        border-radius: 10px;
        border: none;
        background: linear-gradient(135deg, #002858 0%, #0b4da2 100%);
        color: #ffffff;
        font-size: 0.85rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 40, 88, 0.28);
        transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
    }
    .rcsp-submit-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 18px rgba(0, 40, 88, 0.36);
        filter: brightness(1.06);
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dropdowns = document.querySelectorAll('.status-dropdown');
        function updateDropdownColor(d) {
            d.classList.remove('status-approved', 'status-disapproved', 'status-to-be-complied', 'status-to-be-conducted');
            if (d.value === 'approved') d.classList.add('status-approved');
            else if (d.value === 'disapproved') d.classList.add('status-disapproved');
            else if (d.value === 'to be complied') d.classList.add('status-to-be-complied');
            else if (d.value === 'to be conducted') d.classList.add('status-to-be-conducted');
        }
        dropdowns.forEach((d) => {
            updateDropdownColor(d);
            d.addEventListener('change', () => updateDropdownColor(d));
        });
    });
</script>
@endpush
