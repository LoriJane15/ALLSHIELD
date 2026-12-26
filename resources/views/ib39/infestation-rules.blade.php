@extends('layouts.skydash-v')
@section('title', 'Map Legend')
@section('heading', 'Map Legend & Classification')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<style>
    .ib39-rules-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
        overflow: hidden;
    }
    .ib39-rules-card-head {
        padding: 1.1rem 1.4rem;
        background: #f8fafc;
        border-bottom: 1px solid #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }
    .ib39-rules-card-body {
        padding: 1.35rem 1.4rem;
    }
    .ib39-rules-table {
        margin: 0;
        width: 100%;
    }
    .ib39-rules-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.74rem;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-bottom: 1.5px solid #cbd5e1;
        padding: 0.8rem 0.9rem;
    }
    .ib39-rules-table tbody td {
        padding: 0.8rem 0.9rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .ib39-rules-table .form-control {
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        min-height: 40px;
        font-size: 0.875rem;
        color: #0f172a;
        background: #ffffff;
    }
    .ib39-rules-table .form-control:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14);
        outline: none;
    }
    .rule-swatch {
        display: inline-block;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: 1.5px solid #cbd5e1;
        flex: 0 0 auto;
        box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .ib39-rules-btn-primary {
        background: linear-gradient(135deg, #002858, #0b4da2) !important;
        border: none !important;
        color: #ffffff !important;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 0.58rem 1.25rem;
        border-radius: 9px;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.4);
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .ib39-rules-btn-primary:hover {
        filter: brightness(1.07);
        transform: translateY(-1px);
    }
    .ib39-rules-btn-secondary {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        color: #002858;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 0.55rem 1.1rem;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .ib39-rules-btn-secondary:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
    }
</style>
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title mb-1">Infestation Rules</h1>
            <p class="sa-hero-subtitle">
                A barangay's former-rebel count is matched top-to-bottom (highest threshold first)
                to set its status and map colour. Saving re-classifies every barangay immediately.
            </p>
        </div>
        <div class="sa-header-chips">
            <a href="{{ route('ib39.map') }}" class="ib39-rules-btn-secondary text-decoration-none">
                <i class="mdi mdi-map-marker-radius"></i> Open Area Map
            </a>
        </div>
    </div>

    <div class="ib39-rules-card">
        <div class="ib39-rules-card-head">
            <div class="d-flex align-items-center" style="gap: 0.6rem;">
                <span class="d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; border-radius: 9px; background: #eef4fc; color: #002858; border: 1px solid rgba(11,77,162,0.18);">
                    <i class="mdi mdi-palette-outline"></i>
                </span>
                <div>
                    <div class="font-weight-bold text-dark" style="font-size: 0.95rem;">Classification Thresholds</div>
                    <div class="text-muted" style="font-size: 0.78rem;">Order rules from highest Former Rebel threshold down to cleared recovery areas.</div>
                </div>
            </div>
        </div>
        <div class="ib39-rules-card-body">
            @if (session('success'))
                <div class="alert alert-success mb-3" style="border-radius: 10px; font-weight: 600;">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger mb-3" style="border-radius: 10px; font-weight: 600;">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('ib39.rules.update') }}" id="rulesForm">
                @csrf @method('PUT')
                <div class="table-responsive" style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                    <table class="table table-hover align-middle ib39-rules-table" id="rulesTable">
                        <thead>
                            <tr>
                                <th style="width:9rem">Former Rebels &ge;</th>
                                <th>Status</th>
                                <th style="width:14rem">Colour</th>
                                <th>Legend label</th>
                                <th style="width:5.5rem" class="text-center">Remove</th>
                            </tr>
                        </thead>
                        <tbody id="rulesBody">
                            @foreach ($rules as $i => $rule)
                                <tr>
                                    <td><input type="number" min="0" name="rules[{{ $i }}][min_frs]" value="{{ $rule->min_frs }}" class="form-control" required></td>
                                    <td><input type="text" name="rules[{{ $i }}][status]" value="{{ $rule->status }}" class="form-control" required></td>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 0.55rem;">
                                            <span class="rule-swatch" style="background: {{ $rule->color }}"></span>
                                            <input type="text" name="rules[{{ $i }}][color]" value="{{ $rule->color }}" class="form-control js-color" required>
                                        </div>
                                    </td>
                                    <td><input type="text" name="rules[{{ $i }}][label]" value="{{ $rule->label }}" class="form-control"></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger js-remove-rule" style="border-radius: 8px;"><i class="mdi mdi-delete"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap mt-3" style="gap: 0.75rem;">
                    <button type="button" class="btn ib39-rules-btn-secondary" id="addRuleBtn"><i class="mdi mdi-plus"></i> Add rule</button>
                    <button type="submit" class="btn ib39-rules-btn-primary"><i class="mdi mdi-content-save"></i> Save &amp; re-classify</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Row template for "Add rule" --}}
    <template id="ruleRowTemplate">
        <tr>
            <td><input type="number" min="0" name="rules[__I__][min_frs]" value="0" class="form-control" required></td>
            <td><input type="text" name="rules[__I__][status]" value="" class="form-control" placeholder="Status name" required></td>
            <td>
                <div class="d-flex align-items-center" style="gap: 0.55rem;">
                    <span class="rule-swatch" style="background: rgba(59,130,246,0.5)"></span>
                    <input type="text" name="rules[__I__][color]" value="rgba(59,130,246,0.5)" class="form-control js-color" required>
                </div>
            </td>
            <td><input type="text" name="rules[__I__][label]" value="" class="form-control" placeholder="Legend caption"></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger js-remove-rule" style="border-radius: 8px;"><i class="mdi mdi-delete"></i></button></td>
        </tr>
    </template>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const body = document.getElementById('rulesBody');
        const tpl = document.getElementById('ruleRowTemplate');
        let counter = {{ count($rules) }};

        // live swatch preview as the colour text changes
        document.addEventListener('input', (e) => {
            if (!e.target.classList.contains('js-color')) return;
            const sw = e.target.closest('td')?.querySelector('.rule-swatch');
            if (sw) sw.style.background = e.target.value;
        });

        document.getElementById('addRuleBtn')?.addEventListener('click', () => {
            body.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__I__', counter++));
        });

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-remove-rule');
            if (!btn) return;
            if (body.querySelectorAll('tr').length <= 1) return; // keep at least one
            btn.closest('tr').remove();
        });
    })();
</script>
@endpush
