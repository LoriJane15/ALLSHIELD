@extends('layouts.skydash-v')
@section('title', 'Provincial Social Welfare and Development Office Enrollment Workspace')
@section('heading', 'Provincial Social Welfare and Development Office Enrollment')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<style>
.pswdo-workspace-container {
    width: 100%;
    max-width: 100%;
    padding-bottom: 2.5rem;
}

.pswdo-workspace-container .form-control,
.pswdo-workspace-container .form-select {
    border: 1.5px solid #cbd5e1;
    border-radius: 9px;
    font-size: 0.875rem;
    color: #0f172a;
    background-color: #ffffff;
    min-height: 42px;
    padding: 0.5rem 0.8rem;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}

.pswdo-workspace-container textarea.form-control {
    min-height: 88px;
    padding: 0.65rem 0.85rem;
}

.pswdo-workspace-container .form-control:focus,
.pswdo-workspace-container .form-select:focus {
    border-color: #0b4da2;
    box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14);
    outline: none;
}

.pswdo-workspace-container .btn-primary {
    background: linear-gradient(135deg, #002858, #0b4da2) !important;
    border: none !important;
    color: #ffffff !important;
    font-weight: 700;
    border-radius: 9px;
    padding: 0.55rem 1.15rem;
    box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.36);
    transition: all 0.16s ease;
}
.pswdo-workspace-container .btn-primary:hover {
    filter: brightness(1.07);
    transform: translateY(-1px);
    box-shadow: 0 8px 16px -6px rgba(0, 40, 88, 0.45);
}

.pswdo-workspace-container .btn-outline-primary {
    background: #ffffff !important;
    border: 1.5px solid #0b4da2 !important;
    color: #002858 !important;
    font-weight: 700;
    border-radius: 9px;
    padding: 0.45rem 0.95rem;
    transition: all 0.16s ease;
}
.pswdo-workspace-container .btn-outline-primary:hover:not(.disabled) {
    background: #eef4fc !important;
    border-color: #002858 !important;
    color: #002858 !important;
    transform: translateY(-1px);
}
.pswdo-workspace-container .btn-outline-primary.disabled,
.pswdo-workspace-container .btn-outline-primary[aria-disabled="true"] {
    opacity: 0.52;
    border-color: #cbd5e1 !important;
    color: #64748b !important;
    background: #f8fafc !important;
    pointer-events: none;
}

/* Top Navigation Bar */
.pswdo-nav-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 12px;
    padding: 0.65rem 1.15rem;
    margin-bottom: 1.15rem;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
}
.pswdo-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    color: #334155;
    font-size: 0.8125rem;
    font-weight: 700;
    padding: 0.4rem 0.85rem;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    text-decoration: none !important;
    transition: all 0.18s ease;
}
.pswdo-back-btn:hover {
    background: #eef4fc;
    border-color: rgba(11, 77, 162, 0.3);
    color: #002858;
    transform: translateX(-2px);
}
.pswdo-breadcrumb-trail {
    display: flex;
    flex-wrap: wrap;
    min-width: 0;
    overflow-wrap: anywhere;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.8125rem;
    color: #64748b;
    margin: 0;
    padding: 0;
    list-style: none;
}
.pswdo-breadcrumb-trail li a {
    color: #475569;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.15s ease;
}
.pswdo-breadcrumb-trail li a:hover {
    color: #0b4da2;
}
.pswdo-breadcrumb-trail li.active {
    color: #002858;
    font-weight: 700;
}
.pswdo-breadcrumb-trail .separator {
    color: #cbd5e1;
    font-size: 0.75rem;
}

/* Stepper Component */
.pswdo-stepper-box {
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 16px;
    padding: 1.25rem 1.5rem;
    margin-bottom: 1.35rem;
    box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
}
.pswdo-stepper-list {
    display: flex;
    align-items: flex-start;
    list-style: none;
    margin: 0;
    padding: 0.25rem 0;
}
.pswdo-step-item {
    flex: 1;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 0.6rem 0.55rem;
    border: 1.5px solid transparent;
    border-radius: 12px;
    transition: background-color 0.16s ease, border-color 0.16s ease;
}
.pswdo-step-item:hover {
    background: #f8fafc;
}
.pswdo-step-item:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 28px;
    left: 56%;
    right: -44%;
    height: 3px;
    background: #e2e8f0;
    z-index: 0;
    border-radius: 9999px;
}
.pswdo-step-item.is-done:not(:last-child)::after {
    background: #059669;
}
.pswdo-step-bubble {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #ffffff;
    border: 2px solid #cbd5e1;
    color: #64748b;
    font-size: 0.875rem;
    font-weight: 800;
    margin-bottom: 0.55rem;
    box-shadow: 0 2px 4px rgba(15, 23, 42, 0.05);
    transition: all 0.2s ease;
}
.pswdo-step-item.is-done .pswdo-step-bubble {
    background: #059669;
    border-color: #059669;
    color: #ffffff;
    box-shadow: 0 0 0 4px rgba(5, 150, 105, 0.16);
}
.pswdo-step-item.is-active .pswdo-step-bubble {
    background: linear-gradient(135deg, #002858, #0b4da2);
    border-color: #002858;
    color: #ffffff;
    box-shadow: 0 0 0 4px rgba(11, 77, 162, 0.18);
}
.pswdo-step-label {
    font-size: 0.8125rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    overflow-wrap: anywhere;
    text-wrap: balance;
    margin-bottom: 0.2rem;
}
.pswdo-step-tag {
    font-size: 0.72rem;
    font-weight: 600;
    color: #64748b;
}
.pswdo-step-item.is-done .pswdo-step-tag {
    color: #047857;
    font-weight: 700;
}
.pswdo-step-item.is-active .pswdo-step-tag {
    color: #0b4da2;
    font-weight: 700;
}

/* Document Cards */
.pswdo-doc-section-card {
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 16px;
    margin-bottom: 1.35rem;
    box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
    overflow: hidden;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
}
.pswdo-doc-section-card:hover {
    box-shadow: 0 8px 20px -6px rgba(0, 40, 88, 0.1);
    border-color: #94a3b8;
}
.pswdo-doc-head {
    padding: 1.05rem 1.4rem;
    background: #f8fafc;
    border-bottom: 1px solid #cbd5e1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.pswdo-doc-head-title {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
    color: #0f172a;
}
.pswdo-doc-head-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}
.pswdo-doc-body {
    padding: 1.4rem;
}

/* Upload Dropzone & Forms */
.pswdo-upload-zone {
    background: #f8fbff;
    border: 2px dashed rgba(11, 77, 162, 0.35);
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
    margin-bottom: 1.25rem;
    position: relative;
    cursor: pointer;
    transition: all 0.2s ease;
}
.pswdo-upload-zone:hover {
    border-color: #0b4da2;
    background: #eef4fc;
}
.pswdo-file-input {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}

/* Checkbox Verification Cards */
.pswdo-verify-card {
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 10px;
    padding: 0.85rem 1.1rem;
    margin-bottom: 0.65rem;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    transition: all 0.15s ease;
    cursor: pointer;
}
.pswdo-verify-card:hover {
    border-color: #0b4da2;
    background: #f8fbff;
}
.pswdo-verify-card.checked {
    border-color: #0b4da2;
    background: #eef4fc;
}
.pswdo-verify-card .form-check-input {
    margin-top: 0.2rem;
    margin-left: 0;
    width: 1.08rem;
    height: 1.08rem;
    border: 2px solid #475569;
    cursor: pointer;
}
.pswdo-verify-label {
    font-size: 0.835rem;
    font-weight: 600;
    color: #334155;
    line-height: 1.45;
    margin: 0;
    cursor: pointer;
}

/* Locked Card Notice */
.pswdo-lock-banner {
    background: #fafafa;
    border: 1px dashed #d1d5db;
    border-radius: 12px;
    padding: 1.25rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    color: #4b5563;
    font-size: 0.875rem;
}
.pswdo-lock-icon-wrap {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: #fef3c7;
    color: #d97706;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    flex-shrink: 0;
}

/* File Info Box */
.pswdo-file-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.15rem 1.35rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
}
.pswdo-final-upload-card .pswdo-doc-head {
    padding: 0.9rem 1.25rem;
}
.pswdo-final-upload-card .pswdo-doc-head-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    font-size: 1.15rem;
    border: 1px solid rgba(11, 77, 162, 0.16);
}
.pswdo-final-upload-card .pswdo-doc-body {
    padding: 1.15rem 1.25rem;
}
.pswdo-final-upload-card .pswdo-file-box {
    padding: 0.85rem 1rem;
    border-radius: 10px;
}
.pswdo-upload-zone-compact {
    padding: 0.95rem 1.1rem;
    margin-bottom: 0.95rem;
    border: 1.5px dashed rgba(11, 77, 162, 0.4);
    border-radius: 12px;
    background: #f8fbff;
    text-align: left;
}
.pswdo-upload-zone-compact:hover {
    border-color: #0b4da2;
    background: #eef4fc;
}
.pswdo-upload-zone-compact .pswdo-upload-zone-content {
    flex-direction: row !important;
    justify-content: flex-start !important;
    gap: 0.85rem;
}
.pswdo-upload-zone-compact .pswdo-upload-icon {
    width: 40px !important;
    height: 40px !important;
    margin-bottom: 0 !important;
    border-radius: 10px !important;
    font-size: 1.25rem !important;
    border: 1px solid rgba(11, 77, 162, 0.16);
    flex-shrink: 0;
}
.pswdo-upload-zone-compact .pswdo-upload-title {
    margin-bottom: 0.1rem !important;
    font-size: 0.88rem !important;
}
.pswdo-upload-actions-compact {
    display: flex;
    align-items: flex-end;
    gap: 1rem;
}
.pswdo-upload-actions-compact .pswdo-upload-confirmations {
    flex: 1 1 auto;
    min-width: 0;
    margin-bottom: 0;
}
.pswdo-upload-actions-compact .pswdo-verify-card {
    margin-bottom: 0.45rem;
    padding: 0.55rem 0.75rem;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #f8fafc;
    gap: 0.6rem;
}
.pswdo-upload-actions-compact .pswdo-verify-card:hover {
    border-color: rgba(11, 77, 162, 0.35);
    background: #f1f6fd;
}
.pswdo-upload-actions-compact .pswdo-verify-card.checked {
    border-color: #0b4da2;
    background: #eef4fc;
}
.pswdo-upload-actions-compact .pswdo-verify-card:last-child {
    margin-bottom: 0;
}
.pswdo-upload-actions-compact .pswdo-verify-card .form-check-input {
    width: 1rem;
    height: 1rem;
    margin-top: 0.15rem;
    accent-color: #0b4da2;
}
.pswdo-upload-actions-compact .pswdo-verify-label {
    font-size: 0.8rem;
    line-height: 1.38;
    color: #1e293b;
}
.pswdo-upload-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    background: linear-gradient(135deg, #059669, #047857) !important;
    color: #ffffff !important;
    border: none !important;
    font-size: 0.84rem;
    font-weight: 700;
    padding: 0.62rem 1.25rem !important;
    border-radius: 10px !important;
    box-shadow: 0 4px 12px -4px rgba(5, 150, 105, 0.42);
    transition: all 0.16s ease;
    white-space: nowrap;
}
.pswdo-upload-submit:hover {
    filter: brightness(1.06);
    transform: translateY(-1px);
    box-shadow: 0 8px 16px -6px rgba(5, 150, 105, 0.5);
    color: #ffffff !important;
}
.pswdo-upload-actions-compact .pswdo-upload-submit {
    flex: 0 0 auto;
    white-space: nowrap;
}
.pswdo-step-link {
    color: inherit;
    text-decoration: none !important;
}
.pswdo-step-item.is-selected {
    border-radius: 12px;
    background: #eef4fc;
    border-color: rgba(11, 77, 162, 0.28);
}
.pswdo-eclip-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.85rem 1.25rem;
    margin-bottom: 1.15rem;
    border: 1.5px solid #cbd5e1;
    border-radius: 14px;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.pswdo-save-state {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.32rem 0.78rem;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid rgba(5, 150, 105, 0.24);
    color: #047857;
    font-size: 0.8rem;
    font-weight: 700;
}
.pswdo-save-state.saving {
    background: #eef4fc;
    border-color: rgba(11, 77, 162, 0.24);
    color: #0b4da2;
}
.pswdo-save-state.unsaved {
    background: #fffbeb;
    border-color: rgba(217, 130, 0, 0.28);
    color: #b45309;
}
.pswdo-eclip-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}
.pswdo-eclip-field-full { grid-column: 1 / -1; }
.iif-frequency { min-width: 38rem; table-layout: fixed; }
.iif-frequency .iif-symptom-column { width: 45%; }
.iif-frequency th, .iif-frequency td { white-space: normal; overflow-wrap: anywhere; }
.iif-frequency td, .iif-frequency thead th:not(:first-child) { text-align: center; vertical-align: middle; }
.iif-assessment { min-width: 29rem; }
.iif-assessment th { width: 30%; }
.iif-assessment th, .iif-assessment td { white-space: normal; overflow-wrap: anywhere; }
#pswdoIifDraftForm .form-control { min-width: 0; max-width: 100%; }
#pswdoIifDraftForm .pswdo-iif-question { padding: .55rem 0 1rem; border: 0; border-bottom: 1px solid #e2e8f0; border-radius: 0; }
.pswdo-eclip-label {
    display: block;
    margin-bottom: 0.4rem;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.01em;
}
.pswdo-eclip-group {
    margin-bottom: 1.5rem;
    padding-bottom: 1.35rem;
    border-bottom: 1px solid #e2e8f0;
}
.pswdo-eclip-group:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: 0;
}
.pswdo-eclip-group h3 {
    margin: 0 0 1.05rem;
    padding-left: 0.7rem;
    border-left: 3.5px solid #002858;
    color: #0f172a;
    font-size: 0.94rem;
    font-weight: 800;
    letter-spacing: -0.01em;
}
.pswdo-iif-options {
    display: flex;
    flex-wrap: wrap;
    gap: 0.55rem 1rem;
    padding: 0.55rem 0.7rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fafc;
}
.pswdo-iif-option {
    display: inline-flex;
    align-items: flex-start;
    gap: 0.35rem;
    margin: 0;
    color: #334155;
    font-size: 0.8rem;
    line-height: 1.35;
}
.pswdo-iif-option input { margin-top: 0.15rem; }
.pswdo-pif-editor .pswdo-eclip-grid {
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    align-items: stretch;
    gap: 0.9rem 1rem;
}
.pswdo-pif-editor fieldset,
.pswdo-pif-editor .pswdo-eclip-grid > *,
.pswdo-pif-editor .pswdo-iif-options > * {
    min-width: 0;
}
.pswdo-pif-editor .pswdo-eclip-grid > div {
    display: flex;
    flex-direction: column;
}
.pswdo-pif-editor .pswdo-eclip-group {
    margin-bottom: 1.5rem;
    padding: 1.1rem;
    border: 1px solid #dbe3ee;
    border-radius: 10px;
    background: #fff;
}
.pswdo-pif-editor .pswdo-eclip-group > h3 {
    margin: -1.1rem -1.1rem 1rem;
    padding: 0.85rem 1.1rem;
    border-bottom: 1px solid #dbe3ee;
    border-radius: 10px 10px 0 0;
    background: #f8fafc;
}
.pswdo-pif-editor h4,
.pswdo-pif-editor h5 {
    margin-bottom: 0.65rem;
    color: #1e293b;
    line-height: 1.5;
}
.pswdo-pif-editor .pswdo-eclip-label {
    margin-bottom: 0.4rem;
    line-height: 1.5;
}
.pswdo-pif-editor .form-control,
.pswdo-pif-editor select.form-control {
    width: 100%;
    min-height: 2.75rem;
    padding: 0.5rem 0.7rem;
    border-color: #cbd5e1;
    border-radius: 7px;
    line-height: 1.5;
}
.pswdo-pif-editor .pswdo-iif-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    align-items: stretch;
    gap: 0.55rem;
    padding: 0.65rem;
}
.pswdo-pif-editor .pswdo-iif-option {
    display: grid;
    grid-template-columns: 1.05rem minmax(0, 1fr);
    align-items: start;
    min-height: 2.15rem;
    gap: 0.5rem;
    padding: 0.4rem 0.5rem;
    border: 1px solid #dbe3ee;
    border-radius: 7px;
    background: #fff;
    cursor: pointer;
    line-height: 1.5;
    overflow-wrap: anywhere;
}
.pswdo-pif-editor .pswdo-iif-option input[type="radio"],
.pswdo-pif-editor .pswdo-iif-option input[type="checkbox"] {
    flex: 0 0 auto;
    width: 1rem;
    height: 1rem;
    margin: 0;
    align-self: start;
    margin-top: 0.2rem;
}
.pswdo-pif-editor .pswdo-pif-question-card,
.pswdo-pif-editor .pswdo-pif-choice-panel,
.pswdo-pif-editor .pswdo-pif-answer-row {
    margin-bottom: 0.9rem;
    padding: 0.85rem;
    border: 1px solid #dbe3ee;
    border-radius: 9px;
    background: #f8fafc;
}
.pswdo-pif-editor .pswdo-pif-question-card > .pswdo-eclip-label,
.pswdo-pif-editor .pswdo-pif-answer-row > .pswdo-eclip-label {
    color: #1e293b;
    font-size: 0.84rem;
}
.pswdo-pif-editor .pswdo-pif-answer-row {
    display: grid;
    grid-template-columns: minmax(150px, 0.8fr) minmax(230px, 1.2fr) minmax(210px, 1fr);
    align-items: start;
    gap: 0.75rem;
}
.pswdo-pif-editor .pswdo-pif-answer-row > div {
    min-width: 0;
}
.pswdo-pif-editor .pswdo-pif-compact-options {
    grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
}
.pswdo-pif-editor .pswdo-pif-choice-panel > strong {
    display: block;
    margin-bottom: 0.55rem;
    color: #334155;
}
.pswdo-pif-table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin: 1.25rem 0 0.65rem;
}
.pswdo-pif-table-heading .btn { flex: 0 0 auto; }
.pswdo-pif-table-wrap table { min-width: 1120px; }
.pswdo-pif-table-wrap th,
.pswdo-pif-table-wrap td {
    vertical-align: middle;
    white-space: normal;
}
.pswdo-pif-table-wrap .form-control {
    min-width: 8.5rem;
    margin: 0;
}
.pswdo-pif-table-wrap th:first-child,
.pswdo-pif-table-wrap td:first-child {
    width: 3rem;
    min-width: 3rem;
    text-align: center;
}
.pswdo-pif-row-action {
    width: 5.5rem;
    min-width: 5.5rem;
    text-align: center;
}
.pswdo-pif-row-action .btn {
    width: 100%;
    white-space: nowrap;
}
.pswdo-pif-code-legends {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
    margin-top: 0.75rem;
    padding: 0.9rem 1rem;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #f8fafc;
    color: #334155;
    font-size: 0.875rem;
    line-height: 1.5;
}
.pswdo-pif-code-legends section {
    min-width: 0;
    padding: 0.75rem;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    background: #fff;
}
.pswdo-pif-code-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.2rem 0.75rem;
    margin-top: 0.4rem;
}
.pswdo-pif-code { font-weight: 800; }
.pswdo-iif-question {
    margin-bottom: 1rem;
    padding: 0.9rem;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #fff;
}
.pswdo-iif-question:last-child { margin-bottom: 0; }
.pswdo-iif-question-title {
    display: block;
    margin-bottom: 0.55rem;
    color: #1e293b;
    font-size: 0.82rem;
    font-weight: 800;
}
.pswdo-iif-grid-three {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
}
.pswdo-endorsement-editor .pswdo-eclip-group {
    margin-bottom: 1.5rem;
    padding: 1.1rem;
    border: 1px solid #dbe3ee;
    border-radius: 10px;
    background: #fff;
}
.pswdo-endorsement-editor .pswdo-eclip-group > h3 {
    margin: -1.1rem -1.1rem 1rem;
    padding: 0.85rem 1.1rem;
    border-bottom: 1px solid #dbe3ee;
    border-radius: 10px 10px 0 0;
    background: #f8fafc;
}
.pswdo-endorsement-editor .form-control {
    width: 100%;
    min-height: 2.7rem;
    padding: 0.5rem 0.7rem;
    border-color: #cbd5e1;
    border-radius: 7px;
}
.pswdo-endorsement-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #dbe3ee;
    border-radius: 9px;
}
.pswdo-endorsement-table {
    width: 100%;
    min-width: 1460px;
    border-collapse: collapse;
}
.pswdo-endorsement-assistance-table { min-width: 900px; }
.pswdo-endorsement-table th,
.pswdo-endorsement-table td {
    padding: 0.65rem;
    border: 1px solid #dbe3ee;
    vertical-align: top;
}
.pswdo-endorsement-table th {
    background: #f8fafc;
    color: #334155;
    font-size: 0.76rem;
    line-height: 1.35;
    text-align: center;
}
.pswdo-endorsement-table td:first-child,
.pswdo-endorsement-table th:first-child {
    width: 3.25rem;
    min-width: 3.25rem;
    text-align: center;
}
.pswdo-endorsement-cell-label {
    display: block;
    margin-bottom: 0.35rem;
    color: #475569;
    font-size: 0.72rem;
    font-weight: 750;
    line-height: 1.35;
}
.pswdo-endorsement-row-action {
    width: 7rem;
    min-width: 7rem;
    vertical-align: middle !important;
}
.pswdo-endorsement-row-action .btn { width: 100%; }
.pswdo-endorsement-row-number {
    color: #334155;
    font-weight: 800;
    vertical-align: middle !important;
}

@media(max-width: 991px) {
    .pswdo-stepper-list {
        flex-direction: column;
        gap: 1.25rem;
    }
    .pswdo-step-item {
        flex-direction: row;
        text-align: left;
        gap: 1rem;
    }
    .pswdo-step-item:not(:last-child)::after {
        display: none;
    }
    .pswdo-eclip-grid,
    .pswdo-iif-grid-three {
        grid-template-columns: 1fr;
    }
    .pswdo-eclip-field-full {
        grid-column: auto;
    }
    .pswdo-pif-code-legends,
    .pswdo-pif-code-grid {
        grid-template-columns: 1fr;
    }
    .pswdo-pif-table-heading {
        align-items: flex-start;
        flex-direction: column;
    }
    .pswdo-pif-editor .pswdo-pif-answer-row {
        grid-template-columns: 1fr;
        align-items: stretch;
    }
    .pswdo-pif-editor .pswdo-iif-options {
        grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
    }
    .pswdo-upload-actions-compact {
        align-items: stretch;
        flex-direction: column;
    }
    .pswdo-upload-actions-compact .pswdo-upload-submit {
        align-self: flex-end;
    }
    .pswdo-endorsement-table {
        min-width: 0;
    }
    .pswdo-endorsement-table thead {
        display: none;
    }
    .pswdo-endorsement-table tbody,
    .pswdo-endorsement-table tr,
    .pswdo-endorsement-table td {
        display: block;
        width: 100%;
    }
    .pswdo-endorsement-table tr {
        padding: 0.8rem;
        border-bottom: 2px solid #cbd5e1;
    }
    .pswdo-endorsement-table tr:last-child { border-bottom: 0; }
    .pswdo-endorsement-table td {
        padding: 0.45rem 0;
        border: 0;
    }
    .pswdo-endorsement-table td:first-child {
        width: 100%;
        padding-bottom: 0.65rem;
        text-align: left;
    }
    .pswdo-endorsement-row-action {
        width: 100%;
        min-width: 0;
    }
    .pswdo-endorsement-row-action .btn { width: auto; }
}
@media(max-width: 575px) {
    .pswdo-pif-editor .pswdo-eclip-group {
        padding: 0.85rem;
    }
    .pswdo-pif-editor .pswdo-eclip-group > h3 {
        margin: -0.85rem -0.85rem 0.9rem;
        padding: 0.8rem 0.85rem;
    }
    .pswdo-pif-editor .pswdo-eclip-grid,
    .pswdo-pif-editor .pswdo-iif-options,
    .pswdo-pif-code-legends,
    .pswdo-pif-code-grid {
        grid-template-columns: 1fr;
    }
    .pswdo-pif-table-heading .btn {
        width: 100%;
    }
    .pswdo-endorsement-editor .pswdo-eclip-group {
        padding: 0.85rem;
    }
    .pswdo-endorsement-editor .pswdo-eclip-group > h3 {
        margin: -0.85rem -0.85rem 0.9rem;
        padding: 0.8rem 0.85rem;
    }
}
</style>
@include('components.processing-workspace.styles')
@endpush

@section('content')
@php
    $fr = $enrollment->surfacedFormerRebel;
    $completedCount = $enrollment->completedDocumentCount();
@endphp
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield pswdo-workspace-container">
    {{-- Header Navigation Bar --}}
    <div class="pswdo-nav-bar">
        <a href="{{ $backUrl ?? route('pswdo.enrollments.show', $enrollment) }}" class="pswdo-back-btn">
            <i class="mdi mdi-arrow-left"></i>
            <span>{{ $backLabel ?? 'Back to Surfaced Former Rebel Profile' }}</span>
        </a>
        @if($isProcessor ?? true)
        <ul class="pswdo-breadcrumb-trail">
            <li><a href="{{ route('pswdo.dashboard') }}">Provincial Social Welfare and Development Office</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li><a href="{{ route('pswdo.enrollments.index') }}">Former Rebels for Enrollment</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li><a href="{{ route('pswdo.enrollments.show', $enrollment) }}">{{ $fr->reference_number }}</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li class="active">Workspace</li>
        </ul>
        @endif
    </div>

    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title mb-1">{{ $fr->reference_number }} &mdash; {{ $fr->display_name }}</h1>
            <p class="sa-hero-subtitle">Only final completed and signed PDFs prepared outside SHIELD are accepted.</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-status-pill {{ $enrollment->isCompleted() ? 'approved' : 'submitted' }}">
                <span class="sa-status-dot"></span>
                <span>{{ $enrollment->isCompleted() ? 'Completed' : 'Intake In Progress' }}</span>
            </span>
            <span class="sa-header-chip">
                <i class="mdi mdi-file-document-box-check-outline"></i>
                <strong>{{ $completedCount }} / 4</strong>
                <span>Documents</span>
            </span>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success d-flex align-items-center mb-4" style="border-radius: 12px; font-weight: 600; gap: 0.65rem; box-shadow: 0 2px 8px rgba(16, 185, 129, 0.12);">
            <i class="mdi mdi-check-circle-outline font-size-20"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-4" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(239, 68, 68, 0.12);">
            <div class="font-weight-bold mb-1 d-flex align-items-center" style="gap: 0.4rem;">
                <i class="mdi mdi-alert-circle-outline font-size-18"></i> Please address the following issues:
            </div>
            <ul class="mb-0 pl-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="process-workspace-grid">
    <main class="process-workspace-main">
    @if($selectedDocument)
        <section class="pswdo-doc-section-card" aria-label="Selected Provincial Social Welfare and Development Office document">
            <div class="pswdo-doc-head">
                <div class="pswdo-doc-head-title">
                    <div class="pswdo-doc-head-icon" style="background:#ecfdf5;color:#059669;"><i class="mdi mdi-file-check-outline"></i></div>
                    <div>
                        <span style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em;">Confirmed Final</span>
                        <div style="font-size:1rem;font-weight:800;color:#0f172a;">{{ $selectedDocument->document_type->workspaceLabel() }}</div>
                    </div>
                </div>
            </div>
            <div class="pswdo-doc-body">
                <iframe title="{{ $selectedDocument->document_type->workspaceLabel() }}" src="{{ $documentPreviewUrl }}" style="width:100%;min-height:72vh;border:1px solid #e2e8f0;border-radius:10px;background:#fff;"></iframe>
            </div>
        </section>
    @else
    {{-- Visual Flow Stepper --}}
    <div class="pswdo-stepper-box">
        <ol class="pswdo-stepper-list" aria-label="Provincial Social Welfare and Development Office enrollment progress">
            @foreach($types as $position => $type)
                @php
                    $done = $enrollment->hasDocument($type);
                    $isActive = ! $done && ($position === 0 || $enrollment->hasDocument($types[$position - 1]));
                @endphp
                <li class="pswdo-step-item {{ $done ? 'is-done' : ($isActive ? 'is-active' : '') }} {{ $activeType === $type ? 'is-selected' : '' }}">
                    <span class="pswdo-step-bubble">
                        {!! $done ? '<i class="mdi mdi-check"></i>' : $position + 1 !!}
                    </span>
                    <a class="pswdo-step-link" href="{{ route('pswdo.enrollments.workspace', ['pswdoEnrollment' => $enrollment, 'document_type' => $type->value]) }}">
                        <strong class="pswdo-step-label">{{ $type->workspaceLabel() }}</strong>
                        <div class="pswdo-step-tag">{{ $done ? 'Completed' : ($isActive ? 'Action Required' : 'Pending') }}</div>
                    </a>
                </li>
            @endforeach
            <li class="pswdo-step-item {{ $enrollment->isCompleted() ? 'is-done' : '' }}">
                <span class="pswdo-step-bubble">
                    {!! $enrollment->isCompleted() ? '<i class="mdi mdi-check"></i>' : '5' !!}
                </span>
                <div>
                    <strong class="pswdo-step-label">Completed</strong>
                    <div class="pswdo-step-tag">{{ $enrollment->isCompleted() ? 'Completed / Complete' : 'Pending' }}</div>
                </div>
            </li>
        </ol>
    </div>

    {{-- Document Cards --}}
    @foreach($types as $index => $type)
        @continue($type !== $activeType)
        @php
            $document = $activeDocument;
            $locked = $type->isEndorsementLetter()
                && ! collect(\App\Enums\PswdoEnrollmentDocumentType::prerequisites())
                    ->every(fn ($required) => $enrollment->hasDocument($required));
            $structuredDraftType = in_array($type, [
                \App\Enums\PswdoEnrollmentDocumentType::EclipEnrollmentForm,
                \App\Enums\PswdoEnrollmentDocumentType::InitialInterviewForm,
                \App\Enums\PswdoEnrollmentDocumentType::ProfilingInterviewForm,
                \App\Enums\PswdoEnrollmentDocumentType::EndorsementLetter,
            ], true);
        @endphp
        <section id="{{ $type->value }}" class="pswdo-doc-section-card {{ $structuredDraftType ? 'pswdo-final-upload-card' : '' }}">
            <div class="pswdo-doc-head">
                <div class="pswdo-doc-head-title">
                    <div class="pswdo-doc-head-icon" style="background: {{ $document ? '#ecfdf5' : ($locked ? '#f1f5f9' : '#eef4fc') }}; color: {{ $document ? '#059669' : ($locked ? '#94a3b8' : '#002858') }};">
                        <i class="mdi {{ $document ? 'mdi-file-check-outline' : ($locked ? 'mdi-lock-outline' : 'mdi-file-upload-outline') }}"></i>
                    </div>
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.05em;">Final-file processing</span>
                        <div style="font-size: 1rem; font-weight: 800; color: #0f172a;">{{ $document ? 'Uploaded Final '.$type->workspaceLabel() : 'Upload Final '.$type->workspaceLabel() }}</div>
                    </div>
                </div>
                <div>
                    @if($document)
                        <span class="pswdo-badge-soft badge-green" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; border-radius: 9999px;">
                            <i class="mdi mdi-check-circle-outline"></i> Completed
                        </span>
                    @elseif($locked)
                        <span class="pswdo-badge-soft badge-gray" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; border-radius: 9999px;">
                            <i class="mdi mdi-lock-outline"></i> Locked
                        </span>
                    @else
                        <span class="pswdo-badge-soft badge-amber" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; border-radius: 9999px;">
                            <i class="mdi mdi-clock-alert-outline"></i> Action Required
                        </span>
                    @endif
                </div>
            </div>

            <div class="pswdo-doc-body">
                @if($document)
                    <div class="pswdo-file-box">
                        <div class="d-flex align-items-center" style="gap: 0.9rem; min-width: 0;">
                            <div style="width: 44px; height: 44px; border-radius: 12px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.45rem; flex-shrink: 0; box-shadow: 0 2px 6px rgba(16, 185, 129, 0.15);">
                                <i class="mdi mdi-file-pdf-box"></i>
                            </div>
                            <div style="min-width: 0;">
                                <div class="font-weight-bold text-truncate" style="color: #0f172a; font-size: 0.925rem;">
                                    {{ $document->original_filename }}
                                </div>
                                <div class="text-muted small" style="margin-top: 2px;">
                                    Uploaded {{ $document->uploaded_at->format('M d, Y h:i A') }} by <span class="font-weight-bold" style="color: #475569;">{{ $document->uploader?->name ?? 'User unavailable' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center flex-shrink-0" style="gap: 0.6rem;">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('pswdo.enrollments.documents.preview', [$enrollment, $document]) }}" style="font-weight: 750; border-radius: 8px; padding: 0.45rem 1rem;">
                                <i class="mdi mdi-eye-outline mr-1"></i> View Uploaded File
                            </a>
                        </div>
                    </div>
                @elseif($locked)
                    <div class="pswdo-lock-banner">
                        <div class="pswdo-lock-icon-wrap">
                            <i class="mdi mdi-lock-outline"></i>
                        </div>
                        <div>
                            <strong style="color: #1f2937; font-size: 0.9rem; display: block; margin-bottom: 0.2rem;">Document Locked</strong>
                            <span>The Endorsement Letter is locked until the Enhanced Comprehensive Local Integration Program Enrollment Form, Initial Interview Form, and Profiling Interview Form are completed.</span>
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('pswdo.enrollments.documents.store', [$enrollment, $type->value]) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="lock_version" value="{{ $enrollment->lock_version }}">
                        
                        {{-- Custom Upload Zone --}}
                        <div class="pswdo-upload-zone {{ $structuredDraftType ? 'pswdo-upload-zone-compact' : '' }}" id="dropzone-{{ $type->value }}">
                            <input id="document-{{ $type->value }}" class="pswdo-file-input" type="file" name="document" accept="application/pdf,.pdf" required onchange="handleFileSelected(this, '{{ $type->value }}')">
                            <div class="pswdo-upload-zone-content d-flex flex-column align-items-center justify-content-center">
                                <div class="pswdo-upload-icon" style="width: 48px; height: 48px; border-radius: 50%; background: #eef4fc; color: #0b4da2; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 0.65rem;">
                                    <i class="mdi mdi-cloud-upload-outline"></i>
                                </div>
                                <div>
                                    <div class="pswdo-upload-title font-weight-bold" style="color: #0f172a; font-size: 0.95rem; margin-bottom: 0.2rem;" id="filename-display-{{ $type->value }}">
                                        Choose or drag final signed PDF here
                                    </div>
                                    <div class="text-muted small">PDF only, maximum 20 MB</div>
                                </div>
                            </div>
                        </div>

                        <div class="{{ $structuredDraftType ? 'pswdo-upload-actions-compact' : '' }}">
                            <div class="pswdo-upload-confirmations mb-3">
                                @unless($structuredDraftType)
                                    <div class="small font-weight-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.05em; font-size: 0.72rem;">
                                        Mandatory Verification Checklist
                                    </div>
                                @endunless

                                <label class="pswdo-verify-card" for="type-{{ $type->value }}">
                                    <input id="type-{{ $type->value }}" class="form-check-input" type="checkbox" name="correct_document_type_confirmed" value="1" required onchange="toggleVerifyCard(this)">
                                    <span class="pswdo-verify-label">I confirm this is the correct <strong>{{ $type->workspaceLabel() }}</strong>.</span>
                                </label>

                                <label class="pswdo-verify-card" for="fr-{{ $type->value }}">
                                    <input id="fr-{{ $type->value }}" class="form-check-input" type="checkbox" name="belongs_to_fr_confirmed" value="1" required onchange="toggleVerifyCard(this)">
                                    <span class="pswdo-verify-label">I confirm this document belongs to <strong>{{ $fr->reference_number }} &mdash; {{ $fr->display_name }}</strong>.</span>
                                </label>

                                <label class="pswdo-verify-card" for="final-{{ $type->value }}">
                                    <input id="final-{{ $type->value }}" class="form-check-input" type="checkbox" name="final_signed_confirmed" value="1" required onchange="toggleVerifyCard(this)">
                                    <span class="pswdo-verify-label">I confirm this is the final completed and signed document. SHIELD does not validate handwritten signatures.</span>
                                </label>
                            </div>

                            <button class="pswdo-upload-submit btn" type="submit">
                                <i class="mdi mdi-upload mr-1"></i> Upload Final
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </section>

        @if($type === \App\Enums\PswdoEnrollmentDocumentType::EclipEnrollmentForm)
            <section class="pswdo-eclip-toolbar" aria-label="Enhanced Comprehensive Local Integration Program drafting controls">
                <div class="pswdo-save-state {{ $eclipReadOnly ? '' : 'saved' }}" id="pswdoEclipSaveState" aria-live="polite">
                    <i class="mdi {{ $eclipReadOnly ? 'mdi-lock-outline' : 'mdi-cloud-check' }}" id="pswdoEclipSaveIcon"></i>
                    <span id="pswdoEclipSaveText">{{ $eclipReadOnly ? 'Completed / Read-only' : 'All changes saved' }}</span>
                </div>
                <a id="pswdoEclipPreview"
                   class="btn btn-outline-primary btn-sm {{ $eclipDraft ? '' : 'disabled' }}"
                   href="{{ route('pswdo.enrollments.eclip-draft.preview', $enrollment) }}"
                   target="_blank" rel="noopener"
                   @unless($eclipDraft) aria-disabled="true" tabindex="-1" @endunless>
                    <i class="mdi mdi-eye-outline mr-1"></i> Preview Draft
                </a>
            </section>

            <section class="pswdo-doc-section-card" aria-label="Enhanced Comprehensive Local Integration Program Enrollment Form drafting area">
                <div class="pswdo-doc-head">
                    <div class="pswdo-doc-head-title">
                        <div class="pswdo-doc-head-icon" style="background:#eef4fc;color:#002858;"><i class="mdi mdi-file-document-edit-outline"></i></div>
                        <div>
                            <span style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em;">Structured official draft</span>
                            <div style="font-size:1rem;font-weight:800;color:#0f172a;">{{ $type->workspaceLabel() }}</div>
                        </div>
                    </div>
                </div>
                <div class="pswdo-doc-body">
                    <form id="pswdoEclipDraftForm"
                          data-editable="{{ $canEditEclipDraft ? 'true' : 'false' }}"
                          @if($canEditEclipDraft) method="POST" action="{{ route('pswdo.enrollments.eclip-draft.update', $enrollment) }}" @endif>
                        @if($canEditEclipDraft)
                            @csrf
                            @method('PUT')
                            <input id="pswdoEclipRevision" type="hidden" name="revision" value="{{ $eclipDraft?->revision ?? 0 }}">
                        @else
                            <fieldset disabled aria-label="Completed Enhanced Comprehensive Local Integration Program Enrollment Form draft">
                        @endif

                        <div class="pswdo-eclip-group">
                            <h3>Person and Certification Information</h3>
                            <div class="pswdo-eclip-grid">
                                @foreach([
                                    'last_name' => ['Last Name', 'text', 100],
                                    'first_name' => ['First Name', 'text', 100],
                                    'middle_name' => ['Middle Name', 'text', 100],
                                    'address' => ['Address', 'text', 1000],
                                    'reintegration_monitoring_number' => ['Reintegration Monitoring (RM) No.', 'text', 100],
                                    'japic_validation_date' => ['Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee validation/authentication date', 'date', null],
                                ] as $field => [$label, $inputType, $max])
                                    <div class="{{ $field === 'address' ? 'pswdo-eclip-field-full' : '' }}">
                                        <label class="pswdo-eclip-label" for="eclip-{{ $field }}">{{ $label }}</label>
                                        <input class="form-control" id="eclip-{{ $field }}" type="{{ $inputType }}" name="draft[{{ $field }}]"
                                               value="{{ old('draft.'.$field, $eclipPayload[$field]) }}"
                                               @if($max) maxlength="{{ $max }}" @endif
                                               @if(in_array($field, ['last_name', 'first_name', 'address'], true)) required @endif>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="pswdo-eclip-group">
                            <h3>Other Agencies Involved</h3>
                            <div class="pswdo-eclip-grid">
                                <div>
                                    <label class="pswdo-eclip-label" for="eclip-cso">Civil Society Organization; please specify</label>
                                    <input class="form-control" id="eclip-cso" name="draft[civil_society_organization]" maxlength="500" value="{{ old('draft.civil_society_organization', $eclipPayload['civil_society_organization']) }}">
                                </div>
                                <div>
                                    <label class="pswdo-eclip-label" for="eclip-government-agency">Other government agency; please specify</label>
                                    <input class="form-control" id="eclip-government-agency" name="draft[other_government_agency]" maxlength="500" value="{{ old('draft.other_government_agency', $eclipPayload['other_government_agency']) }}">
                                </div>
                                <div class="pswdo-eclip-field-full">
                                    <label class="pswdo-eclip-label" for="eclip-remarks">Remarks, if any</label>
                                    <textarea class="form-control" id="eclip-remarks" name="draft[remarks]" rows="3" maxlength="4000">{{ old('draft.remarks', $eclipPayload['remarks']) }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="pswdo-eclip-group">
                            <h3>Firearm Details</h3>
                            <div class="pswdo-eclip-grid">
                                @foreach([
                                    'firearm_type' => ['Type of Firearm/s', 500],
                                    'caliber' => ['Caliber', 255],
                                    'make' => ['Make', 255],
                                    'serial_number' => ['Serial Number', 255],
                                ] as $field => [$label, $max])
                                    <div>
                                        <label class="pswdo-eclip-label" for="eclip-{{ $field }}">{{ $label }}</label>
                                        <input class="form-control" id="eclip-{{ $field }}" name="draft[{{ $field }}]" maxlength="{{ $max }}" value="{{ old('draft.'.$field, $eclipPayload[$field]) }}">
                                    </div>
                                @endforeach
                                <div class="pswdo-eclip-field-full">
                                    <label class="pswdo-eclip-label" for="eclip-firearm-remarks">Remarks</label>
                                    <textarea class="form-control" id="eclip-firearm-remarks" name="draft[firearm_remarks]" rows="2" maxlength="1000">{{ old('draft.firearm_remarks', $eclipPayload['firearm_remarks']) }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="pswdo-eclip-group">
                            <h3>Issuance Information</h3>
                            <div class="pswdo-eclip-grid">
                                <div>
                                    <label class="pswdo-eclip-label" for="eclip-date-of-issuance">Date of Issuance</label>
                                    <input class="form-control" id="eclip-date-of-issuance" type="date" name="draft[date_of_issuance]" value="{{ old('draft.date_of_issuance', $eclipPayload['date_of_issuance']) }}">
                                </div>
                                <div>
                                    <label class="pswdo-eclip-label" for="eclip-place-of-issuance">Place of Issuance</label>
                                    <input class="form-control" id="eclip-place-of-issuance" name="draft[place_of_issuance]" maxlength="500" value="{{ old('draft.place_of_issuance', $eclipPayload['place_of_issuance']) }}">
                                </div>
                            </div>
                        </div>

                        @unless($canEditEclipDraft)
                            </fieldset>
                        @else
                            <div class="text-right">
                                <button class="btn btn-primary" type="submit"><i class="mdi mdi-content-save mr-1"></i> Save Draft</button>
                            </div>
                        @endunless
                    </form>
                </div>
            </section>
        @elseif($type === \App\Enums\PswdoEnrollmentDocumentType::InitialInterviewForm)
            @php
                $iifValue = fn(string $field, mixed $default = '') => old('draft.'.$field, $initialInterviewPayload[$field] ?? $default);
                $iifArray = fn(string $field) => (array) old('draft.'.$field, old('complete_iif') ? [] : ($initialInterviewPayload[$field] ?? []));
                $yesNoOptions = ['yes' => 'Yes', 'no' => 'No'];
                $frequencyOptions = ['never' => 'Never', 'rarely' => 'Rarely', 'sometimes' => 'Sometimes', 'often' => 'Often', 'always' => 'Always'];
            @endphp
            @if(session('iif_preview_notice'))
                <div class="alert alert-warning" role="status">{{ session('iif_preview_notice') }}</div>
            @endif
            <section class="pswdo-eclip-toolbar" aria-label="Initial Interview Form drafting controls">
                <div class="pswdo-save-state {{ $initialInterviewReadOnly ? '' : 'saved' }}" id="pswdoIifSaveState" aria-live="polite">
                    <i class="mdi {{ $initialInterviewReadOnly ? 'mdi-lock-outline' : 'mdi-cloud-check' }}" id="pswdoIifSaveIcon"></i>
                    <span id="pswdoIifSaveText">{{ $initialInterviewReadOnly ? 'Completed / Read-only' : 'All changes saved' }}</span>
                </div>
                <a id="pswdoIifPreview"
                   class="btn btn-outline-primary btn-sm {{ $initialInterviewDraft ? '' : 'disabled' }}"
                   href="{{ route('pswdo.enrollments.initial-interview-draft.preview', $enrollment) }}"
                   @unless($initialInterviewDraft) aria-disabled="true" tabindex="-1" @endunless>
                    <i class="mdi mdi-eye-outline mr-1"></i> Preview Draft
                </a>
            </section>

            <section class="pswdo-doc-section-card" aria-label="Initial Interview Form drafting area">
                <div class="pswdo-doc-head">
                    <div class="pswdo-doc-head-title">
                        <div class="pswdo-doc-head-icon" style="background:#eef4fc;color:#002858;"><i class="mdi mdi-file-document-edit-outline"></i></div>
                        <div>
                            <div style="font-size:1rem;font-weight:800;color:#0f172a;">Initial Interview Form (35 minutes)</div>
                            <p class="mb-0">(May be conducted together with Needs Assessment tool)</p>
                        </div>
                    </div>
                </div>
                <div class="pswdo-doc-body">
                    <form id="pswdoIifDraftForm"
                          data-editable="{{ $canEditInitialInterviewDraft ? 'true' : 'false' }}"
                          @if($canEditInitialInterviewDraft) method="POST" action="{{ route('pswdo.enrollments.initial-interview-draft.update', $enrollment) }}" @endif>
                        @if($canEditInitialInterviewDraft)
                            @csrf
                            @method('PUT')
                            <input id="pswdoIifRevision" type="hidden" name="revision" value="{{ $initialInterviewDraft?->revision ?? 0 }}">
                            <input type="hidden" name="complete_iif" value="1">
                        @else
                            <fieldset disabled aria-label="Completed Initial Interview Form draft">
                        @endif

                        <div class="pswdo-eclip-group">
                            <div class="pswdo-eclip-grid">
                                @foreach([
                                    'as_of_date' => ['As of', 'date', 0],
                                    'interviewer_name' => ['Name of Interviewer', 'text', 500],
                                    'interviewer_office_designation' => ['Office and Designation', 'text', 500],
                                    'interview_date' => ['Date of Interview', 'date', 0],
                                    'submission_date' => ['Date of Submission', 'date', 0],
                                ] as $field => [$label, $inputType, $max])
                                    <div class="{{ in_array($field, ['interviewer_office_designation', 'conducting_entity', 'encoder_office_designation'], true) ? 'pswdo-eclip-field-full' : '' }}">
                                        <label class="pswdo-eclip-label" for="iif-{{ $field }}">{{ $label }}</label>
                                        <input class="form-control" id="iif-{{ $field }}" type="{{ $inputType }}" name="draft[{{ $field }}]" value="{{ $iifValue($field) }}" @if($max) maxlength="{{ $max }}" @endif @if($field === 'interviewer_name') placeholder="Last Name, First Name, Middle Name" aria-describedby="iif-interviewer-name-format" @endif>
                                        @if($field === 'interviewer_name')
                                            <small id="iif-interviewer-name-format" class="d-block text-muted mt-1">(Last Name, First Name, Middle Name)</small>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-3">This initial interview is being conducted by the
                                <input class="form-control my-1" aria-label="This initial interview is being conducted by the" name="draft[conducting_entity]" maxlength="500" value="{{ $iifValue('conducting_entity') }}">
                                to determine the urgent needs of Former Rebels (FRs) and Former Violent Extremists (FVEs) as requirement for ECLIP enrollment and immediate assistance.</p>
                            <p>You will be asked to answer several questions. These will include details about yourself and your family. Your participation in this interview is voluntary. Should you decide to participate in this interview, please know that you have the right to withdraw at any time during its conduct. Please feel free to ask questions before and during the interview. At the end of this interview, you will be asked to validate and confirm your responses to the questions. All information obtained will be kept strictly confidential.</p>
                            <p>Thank you.</p>
                            <div class="pswdo-eclip-grid mt-3">
                                <div>
                                    <label for="iif-encoder_name" class="pswdo-eclip-label">Name of Encoder</label>
                                    <input class="form-control" id="iif-encoder_name" name="draft[encoder_name]" maxlength="500" value="{{ $iifValue('encoder_name') }}" placeholder="Last Name, First Name, Middle Name" aria-describedby="iif-encoder-name-format">
                                    <small id="iif-encoder-name-format" class="d-block text-muted mt-1">(Last Name, First Name, Middle Name)</small>
                                </div>
                                <label>Office and Designation<input class="form-control" name="draft[encoder_office_designation]" maxlength="500" value="{{ $iifValue('encoder_office_designation') }}"></label>
                                <label>Date Encoded<input class="form-control" type="date" name="draft[date_encoded]" value="{{ $iifValue('date_encoded') }}"></label>
                            </div>
                        </div>

                        <div class="pswdo-eclip-group">
                            <h3>PART I: PROFILE OF RESPONDENT (3 minutes)</h3>
                            <fieldset class="mb-3">
                                <legend class="pswdo-eclip-label">1. Full Name</legend>
                                <div class="pswdo-iif-grid-three">
                                @foreach(['last_name' => 'Last Name', 'first_name' => 'First Name', 'middle_name' => 'Middle Name'] as $field => $label)
                                    <div>
                                        <label class="pswdo-eclip-label" for="iif-{{ $field }}">{{ $label }}</label>
                                        <input class="form-control" id="iif-{{ $field }}" name="draft[{{ $field }}]" maxlength="100" value="{{ $iifValue($field) }}">
                                    </div>
                                @endforeach
                                </div>
                            </fieldset>
                            <div class="pswdo-eclip-grid">
                                <div>
                                    <label class="pswdo-eclip-label" for="iif-alias">2. Alias</label>
                                    <input class="form-control" id="iif-alias" name="draft[alias]" maxlength="500" value="{{ $iifValue('alias') }}">
                                </div>
                                <fieldset>
                                    <legend class="pswdo-eclip-label">3. Sex</legend>
                                    <div class="pswdo-iif-options">
                                        @foreach(['male' => 'Male', 'female' => 'Female'] as $value => $label)
                                            <label class="pswdo-iif-option"><input type="radio" name="draft[sex]" value="{{ $value }}" @checked($iifValue('sex') === $value)> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <div>
                                    <label class="pswdo-eclip-label" for="iif-birthdate">4. Birthdate</label>
                                    <input class="form-control" id="iif-birthdate" type="date" name="draft[birthdate]" value="{{ $iifValue('birthdate') }}">
                                </div>
                                <div>
                                    <label class="pswdo-eclip-label" for="iif-birthplace">5. Place of birth</label>
                                    <input class="form-control" id="iif-birthplace" name="draft[birthplace]" maxlength="1000" value="{{ $iifValue('birthplace') }}">
                                </div>
                                <fieldset class="pswdo-eclip-field-full">
                                    <legend class="pswdo-eclip-label">6. Civil Status</legend>
                                    <div class="pswdo-iif-options">
                                        @foreach(['single' => 'Single', 'married' => 'Married', 'widow_widower' => 'Widow/Widower', 'separated' => 'Separated', 'common_law_partner' => 'Common Law/Partner', 'others' => 'Others'] as $value => $label)
                                            <label class="pswdo-iif-option"><input type="radio" name="draft[civil_status]" value="{{ $value }}" @checked($iifValue('civil_status') === $value)> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                    <label class="d-block mt-2">Others:<input class="form-control" name="draft[civil_status_other]" maxlength="500" value="{{ $iifValue('civil_status_other') }}"></label>
                                </fieldset>
                                <fieldset>
                                    <legend class="pswdo-eclip-label">7. Do you belong to a tribal group? (Katutubo/Tribo)</legend>
                                    <div class="pswdo-iif-options">
                                        @foreach($yesNoOptions as $value => $label)
                                            <label class="pswdo-iif-option"><input type="radio" name="draft[tribal_group]" value="{{ $value }}" @checked($iifValue('tribal_group') === $value)> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                    <label class="d-block mt-2">Yes, please specify (main group):<input class="form-control" name="draft[tribal_group_name]" maxlength="500" value="{{ $iifValue('tribal_group_name') }}"></label>
                                </fieldset>
                                <div>
                                    <label class="pswdo-eclip-label" for="iif-religion">8. Religion</label>
                                    <input class="form-control" id="iif-religion" name="draft[religion]" maxlength="500" value="{{ $iifValue('religion') }}">
                                </div>
                            </div>
                        </div>

                        <div class="pswdo-eclip-group">
                            <h3>PART II: HISTORY IN THE ARMED MOVEMENT (12 minutes)</h3>
                            <div class="pswdo-eclip-grid">
                                <div>
                                    <label class="pswdo-eclip-label" for="iif-movement-years">9. Total number of years in the movement</label>
                                    <input class="form-control" id="iif-movement-years" type="number" min="0" max="100" name="draft[movement_years]" value="{{ $iifValue('movement_years') }}">
                                </div>
                                <div>
                                    <label class="pswdo-eclip-label" for="iif-entry-age">10. Age at entry in the movement</label>
                                    <input class="form-control" id="iif-entry-age" type="number" min="0" max="120" name="draft[entry_age]" value="{{ $iifValue('entry_age') }}">
                                </div>
                                @foreach([
                                    'reasons_joining' => '11. What are your reasons for joining the movement?',
                                    'reasons_staying' => '12. What are your reasons for staying in the movement?',
                                    'position_before_leaving' => '13. What was your position in the movement before you left?',
                                    'unit_before_leaving' => '14. What was your unit in the movement before you left?',
                                    'areas_of_operation' => '15. What were the covered geographical areas of operation of your unit?',
                                ] as $field => $label)
                                    <div class="{{ in_array($field, ['reasons_joining', 'reasons_staying', 'areas_of_operation'], true) ? 'pswdo-eclip-field-full' : '' }}">
                                        <label class="pswdo-eclip-label" for="iif-{{ $field }}">{{ $label }}</label>
                                        @if(in_array($field, ['reasons_joining', 'reasons_staying', 'areas_of_operation'], true))
                                            <textarea class="form-control" id="iif-{{ $field }}" name="draft[{{ $field }}]" rows="3" maxlength="4000">{{ $iifValue($field) }}</textarea>
                                        @else
                                            <input class="form-control" id="iif-{{ $field }}" name="draft[{{ $field }}]" maxlength="500" value="{{ $iifValue($field) }}">
                                        @endif
                                    </div>
                                @endforeach
                                <div class="pswdo-eclip-field-full pswdo-iif-question">
                                    <span class="pswdo-iif-question-title">16. Did you experience any unfair, unequal, or inhumane treatment while you were in the movement?</span>
                                    <label class="pswdo-eclip-label" for="iif-unfair-treatment-details">If yes, detail experience/s:</label>
                                    <textarea class="form-control" id="iif-unfair-treatment-details" name="draft[unfair_treatment_details]" rows="3" maxlength="4000">{{ $iifValue('unfair_treatment_details') }}</textarea>
                                </div>
                                <div class="pswdo-eclip-field-full">
                                    <label class="pswdo-eclip-label" for="iif-reasons-leaving">17. What are your reasons for leaving the movement?</label>
                                    <textarea class="form-control" id="iif-reasons-leaving" name="draft[reasons_leaving]" rows="3" maxlength="4000">{{ $iifValue('reasons_leaving') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="pswdo-eclip-group">
                            <h3>PART III: SECURITY ASSESSMENT (10 minutes)</h3>
                            @foreach([
                                'firearms' => ['18. Did you have firearms when you were in the movement?', '(please accomplish Firearms Inventory Form)'],
                                'explosives' => ['19. Did you have explosives when you were in the movement?', '(please accomplish Explosives Inventory Form)'],
                            ] as $prefix => [$question, $note])
                                <div class="pswdo-iif-question">
                                    <span class="pswdo-iif-question-title">{{ $question }} <em>{{ $note }}</em></span>
                                    <div class="pswdo-iif-options mb-2">
                                        @foreach($yesNoOptions as $value => $label)
                                            <label class="pswdo-iif-option"><input type="radio" name="draft[{{ $prefix }}_had]" value="{{ $value }}" @checked($iifValue($prefix.'_had') === $value)> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                    <span class="pswdo-eclip-label">If Yes, did you bring it/them when you left the movement?</span>
                                    <div class="pswdo-iif-options mb-2">
                                        @foreach($yesNoOptions as $value => $label)
                                            <label class="pswdo-iif-option"><input type="radio" name="draft[{{ $prefix }}_brought]" value="{{ $value }}" @checked($iifValue($prefix.'_brought') === $value)> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                    <span class="pswdo-eclip-label">If Yes, have you turned it/them in?</span>
                                    <div class="pswdo-iif-options mb-2">
                                        @foreach($yesNoOptions as $value => $label)
                                            <label class="pswdo-iif-option"><input type="radio" name="draft[{{ $prefix }}_turned_in]" value="{{ $value }}" @checked($iifValue($prefix.'_turned_in') === $value)> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                    <div class="pswdo-eclip-grid">
                                        <div><label class="pswdo-eclip-label">If yes, to who?</label><input class="form-control" name="draft[{{ $prefix }}_turned_in_to]" maxlength="500" value="{{ $iifValue($prefix.'_turned_in_to') }}"></div>
                                        <div><label class="pswdo-eclip-label">If no, why?</label><textarea class="form-control" aria-label="If no, why?" name="draft[{{ $prefix }}_not_turned_in_reason]" maxlength="4000" rows="2">{{ $iifValue($prefix.'_not_turned_in_reason') }}</textarea></div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="pswdo-iif-question">
                                <span class="pswdo-iif-question-title">20. Where are you currently staying?</span>
                                <div class="pswdo-eclip-grid">
                                    @foreach([
                                        'current_street' => 'No. & Street', 'current_sitio' => 'Sitio', 'current_barangay' => 'Barangay',
                                        'current_municipality_city' => 'Municipality/City', 'current_province' => 'Province',
                                        'current_psgc_barangay_code' => 'Philippine Standard Geographic Code (PSGC) - Barangay Code',
                                    ] as $field => $label)
                                        <div class="{{ $field === 'current_psgc_barangay_code' ? 'pswdo-eclip-field-full' : '' }}"><label class="pswdo-eclip-label">{{ $label }}</label><input class="form-control" name="draft[{{ $field }}]" maxlength="500" value="{{ $iifValue($field) }}"></div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="pswdo-iif-question">
                                <span class="pswdo-iif-question-title">21. How long have you been staying in this location?</span>
                                <div class="pswdo-eclip-grid"><div><label class="pswdo-eclip-label">Years</label><input class="form-control" type="number" min="0" max="100" name="draft[stay_years]" value="{{ $iifValue('stay_years') }}"></div><div><label class="pswdo-eclip-label">Months</label><input class="form-control" type="number" min="0" max="11" name="draft[stay_months]" value="{{ $iifValue('stay_months') }}"></div></div>
                            </div>
                            <div class="pswdo-iif-question">
                                <span class="pswdo-iif-question-title">22. Where does your family reside?</span>
                                <div class="pswdo-eclip-grid">
                                    @foreach(['family_street' => 'No. & Street', 'family_sitio' => 'Sitio', 'family_barangay' => 'Barangay', 'family_municipality_city' => 'Municipality/City', 'family_province' => 'Province', 'family_contact_information' => 'Contact Information'] as $field => $label)
                                        <div><label class="pswdo-eclip-label">{{ $label }}</label><input class="form-control" name="draft[{{ $field }}]" maxlength="500" value="{{ $iifValue($field) }}"></div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="pswdo-iif-question">
                                <span class="pswdo-iif-question-title">23. Contact person (in case of emergency)</span>
                                <div class="pswdo-eclip-grid">
                                    @foreach(['emergency_contact_name' => 'Name', 'emergency_contact_relationship' => 'Relationship', 'emergency_contact_information' => 'Contact Information', 'emergency_contact_address' => 'Address'] as $field => $label)
                                        <div class="{{ $field === 'emergency_contact_address' ? 'pswdo-eclip-field-full' : '' }}"><label class="pswdo-eclip-label">{{ $label }}</label><input class="form-control" name="draft[{{ $field }}]" maxlength="1000" value="{{ $iifValue($field) }}"></div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="pswdo-iif-question">
                                <span class="pswdo-iif-question-title">24. If you are not currently living with your family, to what extent are the following reasons true?</span>
                                <div class="pswdo-iif-options">
                                    @foreach(['unsafe_living_there' => 'I do not feel safe living there.', 'endanger_family' => 'My presence at home might endanger my family.', 'lack_basic_needs' => 'We do not have access to basic needs there.', 'no_transport' => 'I have no means of traveling back to my primary address.', 'family_conflict' => 'I am not on good terms with my family.', 'others' => 'Others'] as $value => $label)
                                        <label class="pswdo-iif-option"><input type="checkbox" name="draft[current_separation_reasons][]" value="{{ $value }}" @checked(in_array($value, $iifArray('current_separation_reasons'), true))> {{ $label }}</label>
                                    @endforeach
                                </div>
                                <input class="form-control mt-2" name="draft[current_separation_other]" maxlength="500" value="{{ $iifValue('current_separation_other') }}" placeholder="Others specification">
                            </div>
                            <div class="pswdo-iif-question">
                                <span class="pswdo-iif-question-title">25. Do you have plans of relocating in the future?</span>
                                <div class="pswdo-iif-options mb-2">@foreach($yesNoOptions as $value => $label)<label class="pswdo-iif-option"><input type="radio" name="draft[relocate_plans]" value="{{ $value }}" @checked($iifValue('relocate_plans') === $value)> {{ $label }}</label>@endforeach</div>
                                <span class="pswdo-eclip-label">a. Within the same municipality?</span>
                                <div class="pswdo-iif-options mb-2">@foreach($yesNoOptions as $value => $label)<label class="pswdo-iif-option"><input type="radio" name="draft[relocate_same_municipality]" value="{{ $value }}" @checked($iifValue('relocate_same_municipality') === $value)> {{ $label }}</label>@endforeach</div>
                                <input class="form-control mb-2" name="draft[relocate_where]" maxlength="500" value="{{ $iifValue('relocate_where') }}" placeholder="If No, where?">
                                <span class="pswdo-eclip-label">b. Please check all the reasons that apply why you intend to relocate in the future:</span>
                                <div class="pswdo-iif-options">
                                    @foreach(['lack_security' => 'Lack of security', 'no_livelihood' => 'No livelihood opportunity', 'hazardous_location' => 'Hazardous location (i.e., flood-prone, landslide risk, etc.)', 'poor_living_conditions' => 'Poor living conditions', 'others' => 'Others'] as $value => $label)
                                        <label class="pswdo-iif-option"><input type="checkbox" name="draft[relocation_reasons][]" value="{{ $value }}" @checked(in_array($value, $iifArray('relocation_reasons'), true))> {{ $label }}</label>
                                    @endforeach
                                </div>
                                <input class="form-control mt-2" name="draft[relocation_other]" maxlength="500" value="{{ $iifValue('relocation_other') }}" placeholder="Others specification">
                            </div>

                            @foreach([
                                ['number' => 26, 'field' => 'respondent_safety', 'question' => 'How safe do you feel at your present address?', 'family' => false, 'threat' => ['field' => 'respondent_threat_sources', 'other' => 'respondent_threat_other', 'question' => 'If there is a threat to your life, what is/are the source/s of threat?']],
                                ['number' => 28, 'field' => 'family_safety', 'question' => 'How safe is your family in their present address?', 'family' => true, 'threat' => ['field' => 'family_threat_sources', 'other' => 'family_threat_other', 'question' => "If there is threat to your family's life, what is/are the source/s of threat?"]],
                            ] as $safety)
                                <div class="pswdo-iif-question">
                                    <span class="pswdo-iif-question-title">{{ $safety['number'] }}. {{ $safety['question'] }}</span>
                                    <div class="pswdo-iif-options">
                                        @foreach([
                                            'high_threat' => $safety['family'] ? 'A high threat, fear for their lives' : 'A high threat, fear for life',
                                            'considerable_threat' => 'A considerable threat, limited movement in the community',
                                            'threat_avoid_areas' => 'With threat, avoid certain areas',
                                            'little_threat' => 'Little threat, but can freely move around',
                                            'no_threat' => 'No threat and can freely move around',
                                        ] as $value => $label)
                                            <label class="pswdo-iif-option"><input type="radio" name="draft[{{ $safety['field'] }}]" value="{{ $value }}" @checked($iifValue($safety['field']) === $value)> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                </div>
                                @php $threat = $safety['threat']; @endphp
                                <div class="pswdo-iif-question">
                                    <span class="pswdo-iif-question-title">{{ $safety['number'] + 1 }}. {{ $threat['question'] }}</span>
                                    <div class="pswdo-iif-options">
                                        @foreach(['former_comrades' => 'Former Comrades', 'mass_base_members' => 'Mass Base members', 'private_armed_groups' => 'Private Armed Groups', 'criminal_groups' => 'Criminal Groups', 'neighbors' => 'Neighbors', 'adjacent_communities' => 'Adjacent Communities', 'others' => 'Others'] as $value => $label)
                                            <label class="pswdo-iif-option"><input type="checkbox" name="draft[{{ $threat['field'] }}][]" value="{{ $value }}" @checked(in_array($value, $iifArray($threat['field']), true))> {{ $label }}</label>
                                        @endforeach
                                    </div>
                                    <input class="form-control mt-2" name="draft[{{ $threat['other'] }}]" maxlength="500" value="{{ $iifValue($threat['other']) }}" placeholder="Others specification">
                                </div>
                            @endforeach
                        </div>

                        <div class="pswdo-eclip-group">
                            <h3>PART IV: IMMEDIATE NEEDS ASSESSMENT (10 minutes)</h3>
                            <div class="pswdo-iif-question">
                                <p class="pswdo-iif-question-title" id="iif-disabilities-title">30. Do you have any of the following disabilities?</p>
                                <div class="table-responsive"><table class="table table-bordered iif-assessment" aria-labelledby="iif-disabilities-title"><tbody>
                                @foreach([
                                    'visual_impairment' => 'Visual Impairment (Partial or Full)',
                                    'hearing_impairment' => 'Hearing Impairment (Slight or Full)',
                                    'speech_impairment' => 'Speech Impairment (Slight or Full)',
                                    'physical_disabilities' => 'Physical Disabilities',
                                    'other_disabilities' => 'Other Disabilities',
                                ] as $field => $label)
                                    <tr>
                                        <th scope="row" id="iif-{{ $field }}-label">{{ $label }}</th>
                                        <td>
                                            <fieldset class="pswdo-iif-options" aria-labelledby="iif-{{ $field }}-label">@foreach(array_reverse($yesNoOptions, true) as $value => $optionLabel)<label class="pswdo-iif-option"><input type="radio" name="draft[{{ $field }}]" value="{{ $value }}" @checked($iifValue($field) === $value)> {{ $optionLabel }}</label>@endforeach</fieldset>
                                            <label class="d-block mt-1">If yes, please specify:{{ $field === 'visual_impairment' ? ' (one or both eyes)' : ($field === 'hearing_impairment' ? ' (one or both ears)' : '') }}<input class="form-control" name="draft[{{ $field }}_details]" maxlength="500" value="{{ $iifValue($field.'_details') }}"></label>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody></table></div>
                            </div>

                            <div class="pswdo-iif-question">
                                <p class="pswdo-iif-question-title" id="iif-assistance-title">31. Have you received any of the following assistance?</p>
                                <div class="table-responsive"><table class="table table-bordered iif-assessment" aria-labelledby="iif-assistance-title"><tbody>
                                <tr>
                                    <th scope="row" id="iif-medical-label">Medical Care</th>
                                    <td>
                                        <fieldset class="pswdo-iif-options mb-2" aria-labelledby="iif-medical-label">@foreach(array_reverse($yesNoOptions, true) as $value => $label)<label class="pswdo-iif-option"><input type="radio" name="draft[medical_received]" value="{{ $value }}" @checked($iifValue('medical_received') === $value)> {{ $label }}</label>@endforeach</fieldset>
                                        <label class="d-block">If yes, please specify how many times in past 3 months:<input class="form-control" type="number" min="0" max="999" name="draft[medical_times]" value="{{ $iifValue('medical_times') }}"></label>
                                        <label class="d-block">For what condition/s:<textarea class="form-control" name="draft[medical_conditions]" rows="2" maxlength="4000">{{ $iifValue('medical_conditions') }}</textarea></label>
                                    </td>
                                </tr>
                                @foreach([
                                    'board_lodging' => 'Board and Lodging', 'food' => 'Food', 'transport' => 'Transportation', 'psychosocial' => 'Psychosocial Debriefing',
                                ] as $prefix => $label)
                                    <tr>
                                        <th scope="row" id="iif-{{ $prefix }}-label">{{ $label }}</th>
                                        <td>
                                            <fieldset class="pswdo-iif-options mb-2" aria-labelledby="iif-{{ $prefix }}-label">@foreach(array_reverse($yesNoOptions, true) as $value => $optionLabel)<label class="pswdo-iif-option"><input type="radio" name="draft[{{ $prefix }}_received]" value="{{ $value }}" @checked($iifValue($prefix.'_received') === $value)> {{ $optionLabel }}</label>@endforeach</fieldset>
                                            <fieldset><legend class="pswdo-eclip-label">If yes, please specify:</legend><div class="pswdo-iif-options">@foreach(['lgu' => 'Local Government Unit', 'afp_pnp' => 'Armed Forces of the Philippines / Philippine National Police', 'others' => 'Others'] as $value => $sourceLabel)<label class="pswdo-iif-option"><input type="checkbox" name="draft[{{ $prefix }}_sources][]" value="{{ $value }}" @checked(in_array($value, $iifArray($prefix.'_sources'), true))> {{ $sourceLabel }}</label>@endforeach</div>
                                            <label class="d-block mt-1">Others:<input class="form-control" name="draft[{{ $prefix }}_other]" maxlength="500" value="{{ $iifValue($prefix.'_other') }}"></label></fieldset>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr><th scope="row"><label for="iif-assistance-other">Others:</label></th><td><textarea class="form-control" id="iif-assistance-other" name="draft[assistance_other]" rows="2" maxlength="4000">{{ $iifValue('assistance_other') }}</textarea></td></tr>
                                </tbody></table></div>
                            </div>

                            <div class="pswdo-iif-question">
                                <p class="pswdo-iif-question-title" id="iif-frequency-title">32. Have you been experiencing the following in the past 3 months?</p>
                                <p id="iif-frequency-instruction">(If yes, please put a check below the frequency of the indicated response)</p>
                                <div class="table-responsive">
                                    <table class="table table-bordered iif-frequency" aria-labelledby="iif-frequency-title" aria-describedby="iif-frequency-instruction">
                                        <colgroup>
                                            <col class="iif-symptom-column">
                                            <col span="5">
                                        </colgroup>
                                        <thead><tr><th scope="col">Symptoms</th>@foreach($frequencyOptions as $optionLabel)<th scope="col">{{ $optionLabel }}</th>@endforeach</tr></thead>
                                        <tbody>
                                        @foreach([
                                            'difficulty_sleeping' => 'Difficulty Sleeping / Bad dreams',
                                            'anxiety' => 'Anxiety',
                                            'addictive_substances' => 'Consumption of addictive substances, alcoholic beverages, or cigarettes',
                                            'difficulty_concentrating' => 'Difficulty concentrating and/or absent-mindedness',
                                            'disengaged_environment' => 'Disengaged from environment',
                                            'panic_attacks' => 'Panic Attacks',
                                            'avoidance_people_places' => 'Avoidance of certain people or places',
                                            'trusting_others' => 'Difficulty trusting others',
                                            'remembering_violent_incidents' => 'Remembering violent incidents',
                                            'violent_thoughts' => 'Violent thoughts',
                                            'irritability_anger' => 'Constant Irritability or Anger',
                                            'feelings_guilt' => 'Feelings of guilt',
                                        ] as $field => $label)
                                            <tr>
                                                <th scope="row">
                                                    {{ $label }}
                                                    @if($field === 'avoidance_people_places' || $field === 'trusting_others')
                                                        @php $who = $field === 'avoidance_people_places' ? 'avoidance_who' : 'trusting_who'; @endphp
                                                        <label class="d-block mt-1">Who <input class="form-control" name="draft[{{ $who }}]" maxlength="500" value="{{ $iifValue($who) }}"></label>
                                                    @endif
                                                </th>
                                                @foreach($frequencyOptions as $value => $optionLabel)
                                                    <td><input type="radio" name="draft[{{ $field }}]" value="{{ $value }}" aria-label="{{ $label }}: {{ $optionLabel }}" @checked($iifValue($field) === $value)></td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        @unless($canEditInitialInterviewDraft)
                            </fieldset>
                        @else
                            <div class="text-right">
                                <button class="btn btn-primary" type="submit"><i class="mdi mdi-content-save mr-1"></i> Save as Draft</button>
                            </div>
                        @endunless
                    </form>
                </div>
            </section>
        @elseif($type === \App\Enums\PswdoEnrollmentDocumentType::ProfilingInterviewForm)
            <section class="pswdo-eclip-toolbar" aria-label="Profiling Interview Form drafting controls">
                <div class="pswdo-save-state {{ $profilingInterviewReadOnly ? '' : 'saved' }}" id="pswdoPifSaveState" aria-live="polite">
                    <i class="mdi {{ $profilingInterviewReadOnly ? 'mdi-lock-outline' : 'mdi-cloud-check' }}" id="pswdoPifSaveIcon"></i>
                    <span id="pswdoPifSaveText">{{ $profilingInterviewReadOnly ? 'Completed / Read-only' : 'All changes saved' }}</span>
                </div>
                <a id="pswdoPifPreview"
                   class="btn btn-outline-primary btn-sm {{ $profilingInterviewDraft ? '' : 'disabled' }}"
                   href="{{ route('pswdo.enrollments.profiling-interview-draft.preview', $enrollment) }}"
                   target="_blank" rel="noopener"
                   @unless($profilingInterviewDraft) aria-disabled="true" tabindex="-1" @endunless>
                    <i class="mdi mdi-eye-outline mr-1"></i> Preview Draft
                </a>
            </section>

            <section class="pswdo-doc-section-card" aria-label="Profiling Interview Form drafting area">
                <div class="pswdo-doc-head">
                    <div class="pswdo-doc-head-title">
                        <div class="pswdo-doc-head-icon" style="background:#eef4fc;color:#002858;"><i class="mdi mdi-file-document-edit-outline"></i></div>
                        <div>
                            <span style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em;">Structured official draft</span>
                            <div style="font-size:1rem;font-weight:800;color:#0f172a;">Profiling Interview Form (45 minutes)</div>
                        </div>
                    </div>
                </div>
                <div class="pswdo-doc-body">
                    @include('pswdo.enrollments.partials.profiling-interview-editor', [
                        'payload' => $profilingInterviewPayload,
                        'draft' => $profilingInterviewDraft,
                        'readOnly' => $profilingInterviewReadOnly,
                        'canEdit' => $canEditProfilingInterviewDraft,
                        'updateUrl' => $profilingInterviewUpdateUrl,
                    ])
                </div>
            </section>
        @elseif($type === \App\Enums\PswdoEnrollmentDocumentType::EndorsementLetter)
            <section class="pswdo-eclip-toolbar" aria-label="Endorsement Letter drafting controls">
                <div class="pswdo-save-state {{ $endorsementLetterReadOnly ? '' : 'saved' }}" id="pswdoEndorsementSaveState" aria-live="polite">
                    <i class="mdi {{ $endorsementLetterReadOnly ? 'mdi-lock-outline' : 'mdi-cloud-check' }}" id="pswdoEndorsementSaveIcon"></i>
                    <span id="pswdoEndorsementSaveText">{{ $endorsementLetterReadOnly ? 'Completed / Read-only' : 'All changes saved' }}</span>
                </div>
                <a id="pswdoEndorsementPreview"
                   class="btn btn-outline-primary btn-sm {{ $endorsementLetterDraft ? '' : 'disabled' }}"
                   href="{{ route('pswdo.enrollments.endorsement-letter-draft.preview', $enrollment) }}"
                   target="_blank" rel="noopener"
                   @unless($endorsementLetterDraft) aria-disabled="true" tabindex="-1" @endunless>
                    <i class="mdi mdi-eye-outline mr-1"></i> Preview Draft
                </a>
            </section>

            <section class="pswdo-doc-section-card" aria-label="Endorsement Letter drafting area">
                <div class="pswdo-doc-head">
                    <div class="pswdo-doc-head-title">
                        <div class="pswdo-doc-head-icon" style="background:#eef4fc;color:#002858;"><i class="mdi mdi-file-document-edit-outline"></i></div>
                        <div>
                            <span style="font-size:.72rem;font-weight:800;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em;">Structured official draft</span>
                            <div style="font-size:1rem;font-weight:800;color:#0f172a;">Endorsement Letter</div>
                        </div>
                    </div>
                </div>
                <div class="pswdo-doc-body">
                    @include('pswdo.enrollments.partials.endorsement-letter-editor', [
                        'payload' => $endorsementLetterPayload,
                        'draft' => $endorsementLetterDraft,
                        'readOnly' => $endorsementLetterReadOnly,
                        'canEdit' => $canEditEndorsementLetterDraft,
                        'updateUrl' => $endorsementLetterUpdateUrl,
                    ])
                </div>
            </section>
        @endif
    @endforeach
    @endif
    </main>
    @include('components.processing-workspace.sidebar', ['sidebarId' => 'pswdo', 'comments' => $enrollment->comments, 'events' => $workspaceEvents, 'commentAction' => route('pswdo.enrollments.comments.store', $enrollment), 'canComment' => $canComment])
    </div>
</div>

<script>
function handleFileSelected(input, type) {
    const display = document.getElementById('filename-display-' + type);
    if (input.files && input.files[0]) {
        display.innerHTML = '<span class="text-primary"><i class="mdi mdi-file-pdf-box mr-1"></i> ' + input.files[0].name + '</span>';
        input.parentElement.style.borderColor = '#10b981';
        input.parentElement.style.background = '#ecfdf5';
    }
}

function toggleVerifyCard(checkbox) {
    const card = checkbox.closest('.pswdo-verify-card');
    if (checkbox.checked) {
        card.classList.add('checked');
    } else {
        card.classList.remove('checked');
    }
}

function wirePswdoDraftForm(config) {
    const form = document.getElementById(config.formId);
    if (!form || form.dataset.editable !== 'true') return;

    const revision = document.getElementById(config.revisionId);
    const state = document.getElementById(config.stateId);
    const stateIcon = document.getElementById(config.iconId);
    const stateText = document.getElementById(config.textId);
    const preview = document.getElementById(config.previewId);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';

    let feedbackBox = form.querySelector('[data-pswdo-draft-feedback]');
    if (!feedbackBox) {
        feedbackBox = document.createElement('div');
        feedbackBox.setAttribute('data-pswdo-draft-feedback', '1');
        feedbackBox.setAttribute('role', 'status');
        feedbackBox.setAttribute('aria-live', 'polite');
        feedbackBox.hidden = true;
        feedbackBox.className = 'alert py-2 px-3 small mb-3';
        if (submitBtn && submitBtn.parentElement) {
            submitBtn.parentElement.insertBefore(feedbackBox, submitBtn);
        } else {
            form.appendChild(feedbackBox);
        }
    }

    let timer = null;
    let activeSave = null;
    let changeVersion = 0;
    let dirty = @json(session()->hasOldInput('draft'));
    let hasSavedDraft = preview.getAttribute('aria-disabled') !== 'true';

    const showFeedback = (kind, message) => {
        if (!feedbackBox) return;
        if (!message) {
            feedbackBox.hidden = true;
            feedbackBox.textContent = '';
            return;
        }
        feedbackBox.className = 'alert py-2 px-3 small mb-3 ' + (kind === 'error' ? 'alert-danger' : 'alert-success');
        feedbackBox.textContent = message;
        feedbackBox.hidden = false;
    };

    const setState = (name, text) => {
        state.className = 'pswdo-save-state ' + name;
        stateText.textContent = text;
        stateIcon.className = name === 'saving'
            ? 'mdi mdi-loading mdi-spin'
            : (name === 'unsaved' ? 'mdi mdi-clock-alert-outline' : 'mdi mdi-cloud-check');
    };
    const setPreviewAvailable = available => {
        preview.classList.toggle('disabled', !available);
        if (available) {
            preview.removeAttribute('aria-disabled');
            preview.removeAttribute('tabindex');
        } else {
            preview.setAttribute('aria-disabled', 'true');
            preview.setAttribute('tabindex', '-1');
        }
    };
    const queueSave = () => {
        if (config.manualOnly) return;
        clearTimeout(timer);
        timer = setTimeout(() => void save(false), 1200);
    };
    const persist = async (isManual = false) => {
        const savingVersion = changeVersion;
        setState('saving', 'Saving...');
        if (isManual) showFeedback('', '');
        if (config.manualOnly) showFieldErrors({});
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                if (config.manualOnly && data.errors) showFieldErrors(data.errors);
                const firstErr = data && data.errors
                    ? Object.values(data.errors).flat()[0]
                    : (data && data.message ? data.message : config.errorMessage);
                const error = new Error(firstErr || config.errorMessage);
                error.status = response.status;
                throw error;
            }
            if (!Number.isInteger(Number(data.revision))) throw new Error(config.errorMessage);
            revision.value = String(data.revision);
            hasSavedDraft = true;
            dirty = changeVersion !== savingVersion;
            setState(dirty ? 'unsaved' : 'saved', dirty ? 'Changes not saved' : 'All changes saved');
            setPreviewAvailable(true);
            if (isManual && !dirty) {
                showFeedback('success', 'Draft saved (Revision ' + data.revision + '). You can now preview or download the draft.');
            } else if (!dirty) {
                showFeedback('', '');
            }
            return true;
        } catch (error) {
            dirty = true;
            const msg = error.status === 409
                ? 'Draft changed elsewhere. Reload to continue.'
                : (error.message || 'Could not save changes');
            setState('unsaved', error.status === 409 ? 'Draft changed elsewhere. Reload to continue.' : 'Could not save changes');
            showFeedback('error', msg);
            setPreviewAvailable(hasSavedDraft);
            return false;
        }
    };
    const showFieldErrors = errors => {
        form.querySelectorAll('[data-iif-error]').forEach(error => error.remove());
        form.querySelectorAll('[data-iif-invalid]').forEach(input => {
            input.removeAttribute('data-iif-invalid');
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
        });
        Object.entries(errors).forEach(([key, messages], index) => {
            const match = key.match(/^draft\.([^.]+)/);
            if (!match) return;
            const inputs = Array.from(form.elements).filter(input => [`draft[${match[1]}]`, `draft[${match[1]}][]`].includes(input.name));
            if (!inputs.length) return;
            const error = document.createElement('div');
            error.id = 'iif-error-' + index;
            error.className = 'text-danger small mt-1';
            error.dataset.iifError = '';
            error.textContent = messages[0];
            const input = inputs.at(-1);
            const anchor = input.closest('label, .pswdo-iif-options') || input;
            anchor.after(error);
            inputs.forEach(field => {
                field.dataset.iifInvalid = '';
                field.setAttribute('aria-invalid', 'true');
                field.setAttribute('aria-describedby', error.id);
            });
        });
    };
    const save = async (force = false) => {
        clearTimeout(timer);
        if (activeSave) {
            const activeSaveSucceeded = await activeSave;
            if (!activeSaveSucceeded) return false;
            return (dirty || force) ? save(force) : true;
        }
        if (!dirty && !force) return true;
        if (!form.reportValidity()) {
            setState('unsaved', 'Please complete required fields');
            showFeedback('error', 'Please fill in all required fields before saving the draft.');
            return false;
        }

        activeSave = persist(force);
        const saved = await activeSave;
        activeSave = null;

        return saved && dirty && !config.manualOnly ? save(false) : saved;
    };
    const changed = () => {
        changeVersion += 1;
        dirty = true;
        setState('unsaved', 'Changes not saved');
        setPreviewAvailable(hasSavedDraft);
        queueSave();
    };

    if (dirty) {
        setState('unsaved', 'Changes not saved');
        setPreviewAvailable(false);
    }
    if (config.manualOnly) showFieldErrors(@json($errors->getMessages()));
    form.addEventListener('input', changed);
    form.addEventListener('change', changed);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        clearTimeout(timer);
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin mr-1"></i> Saving...';
        }
        try {
            await save(true);
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
        }
    });
    preview.addEventListener('click', async event => {
        if (config.manualOnly && (dirty || activeSave)) {
            event.preventDefault();
            showFeedback('error', 'Save as Draft before opening Preview Draft.');
            return;
        }
        if (preview.getAttribute('aria-disabled') === 'true') {
            event.preventDefault();
            return;
        }
        if (!dirty && !activeSave) return;

        event.preventDefault();
        const previewWindow = window.open('', preview.target || '_blank');
        if (previewWindow) previewWindow.opener = null;
        const saved = await save(false);
        if (!saved || dirty) {
            if (previewWindow) previewWindow.close();
            return;
        }
        if (previewWindow) {
            previewWindow.location.replace(preview.href);
        } else {
            window.location.assign(preview.href);
        }
    });
    window.addEventListener('beforeunload', event => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
}

function wirePifDynamicRows() {
    const form = document.getElementById('pswdoPifDraftForm');
    if (!form || form.dataset.editable !== 'true') return;

    const clearRow = row => {
        row.querySelectorAll('[data-pif-saved-option]').forEach(option => option.remove());
        row.querySelectorAll('input, select, textarea').forEach(field => {
            if (field instanceof HTMLInputElement && ['checkbox', 'radio'].includes(field.type)) {
                field.checked = false;
            } else if (field instanceof HTMLSelectElement && field.multiple) {
                Array.from(field.options).forEach(option => { option.selected = false; });
            } else {
                field.value = '';
            }
        });
    };
    const reindex = table => {
        const collection = table.dataset.pifDynamicTable;
        table.querySelectorAll('[data-pif-row]').forEach((row, index) => {
            row.dataset.rowIndex = String(index);
            row.querySelector('[data-pif-row-number]').textContent = String(index + 1);
            row.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace(
                    new RegExp(`^draft\\[${collection}\\]\\[\\d+\\]`),
                    `draft[${collection}][${index}]`,
                );
                if (field.hasAttribute('aria-label')) {
                    field.setAttribute('aria-label', field.getAttribute('aria-label').replace(/row \d+/i, `row ${index + 1}`));
                }
            });
            const remove = row.querySelector('[data-pif-remove-row]');
            if (remove) remove.setAttribute('aria-label', `Remove ${collection === 'children' ? 'child' : 'family member'} row ${index + 1}`);
        });
    };
    const changed = () => form.dispatchEvent(new Event('input', { bubbles: true }));

    form.querySelectorAll('[data-pif-dynamic-table]').forEach(table => {
        const rows = table.querySelector('[data-pif-rows]');
        const add = form.querySelector(`[data-pif-add-row="${table.dataset.pifDynamicTable}"]`);
        add?.addEventListener('click', () => {
            const source = rows.querySelector('[data-pif-row]');
            const row = source.cloneNode(true);
            clearRow(row);
            rows.appendChild(row);
            reindex(table);
            changed();
            row.querySelector('input, select, textarea')?.focus();
        });
        table.addEventListener('click', event => {
            const remove = event.target.closest('[data-pif-remove-row]');
            if (!remove) return;
            const row = remove.closest('[data-pif-row]');
            if (rows.querySelectorAll('[data-pif-row]').length === 1) {
                clearRow(row);
            } else {
                row.remove();
            }
            reindex(table);
            changed();
        });
        reindex(table);
    });
}

function wireEndorsementDynamicRows() {
    const form = document.getElementById('pswdoEndorsementDraftForm');
    if (!form || form.dataset.editable !== 'true') return;

    const clearRow = row => {
        row.querySelectorAll('input, textarea').forEach(field => { field.value = ''; });
    };
    const changed = () => form.dispatchEvent(new Event('input', { bubbles: true }));

    form.querySelectorAll('[data-endorsement-dynamic-table]').forEach(table => {
        const collection = table.dataset.endorsementDynamicTable;
        const minimumRows = Number.parseInt(table.dataset.minRows || '1', 10);
        const rows = table.querySelector('[data-endorsement-rows]');
        const add = form.querySelector(`[data-endorsement-add-row="${collection}"]`);
        if (!rows || !add) return;

        const reindex = () => {
            rows.querySelectorAll('[data-endorsement-row]').forEach((row, index) => {
                const number = row.querySelector('[data-endorsement-row-number]');
                if (number) number.textContent = String(index + 1);
                row.querySelectorAll('[name]').forEach(field => {
                    field.name = field.name.replace(
                        new RegExp(`^draft\\[${collection}\\]\\[\\d+\\]`),
                        `draft[${collection}][${index}]`,
                    );
                });
                row.querySelectorAll('[id]').forEach(field => {
                    field.id = field.id.replace(/-\d+$/, `-${index}`);
                });
                row.querySelectorAll('label[for]').forEach(label => {
                    label.htmlFor = label.htmlFor.replace(/-\d+$/, `-${index}`);
                });
                const remove = row.querySelector('[data-endorsement-remove-row]');
                const rowType = collection === 'beneficiaries' ? 'beneficiary' : 'assistance';
                remove?.setAttribute('aria-label', `Remove ${rowType} row ${index + 1}`);
            });
        };

        add.addEventListener('click', () => {
            const source = rows.querySelector('[data-endorsement-row]');
            const row = source.cloneNode(true);
            clearRow(row);
            rows.appendChild(row);
            reindex();
            changed();
            row.querySelector('input, textarea')?.focus();
        });
        table.addEventListener('click', event => {
            const remove = event.target.closest('[data-endorsement-remove-row]');
            if (!remove) return;
            const row = remove.closest('[data-endorsement-row]');
            if (rows.querySelectorAll('[data-endorsement-row]').length <= minimumRows) {
                clearRow(row);
            } else {
                row.remove();
            }
            reindex();
            changed();
        });
        reindex();
    });
}

wirePswdoDraftForm({
    formId: 'pswdoEclipDraftForm',
    revisionId: 'pswdoEclipRevision',
    stateId: 'pswdoEclipSaveState',
    iconId: 'pswdoEclipSaveIcon',
    textId: 'pswdoEclipSaveText',
    previewId: 'pswdoEclipPreview',
    errorMessage: 'Enhanced Comprehensive Local Integration Program draft save failed.',
});
wirePswdoDraftForm({
    formId: 'pswdoIifDraftForm',
    revisionId: 'pswdoIifRevision',
    stateId: 'pswdoIifSaveState',
    iconId: 'pswdoIifSaveIcon',
    textId: 'pswdoIifSaveText',
    previewId: 'pswdoIifPreview',
    manualOnly: true,
    errorMessage: 'Initial Interview Form draft save failed.',
});
wirePswdoDraftForm({
    formId: 'pswdoPifDraftForm',
    revisionId: 'pswdoPifRevision',
    stateId: 'pswdoPifSaveState',
    iconId: 'pswdoPifSaveIcon',
    textId: 'pswdoPifSaveText',
    previewId: 'pswdoPifPreview',
    errorMessage: 'Profiling Interview Form draft save failed.',
});
wirePswdoDraftForm({
    formId: 'pswdoEndorsementDraftForm',
    revisionId: 'pswdoEndorsementRevision',
    stateId: 'pswdoEndorsementSaveState',
    iconId: 'pswdoEndorsementSaveIcon',
    textId: 'pswdoEndorsementSaveText',
    previewId: 'pswdoEndorsementPreview',
    errorMessage: 'Endorsement Letter draft save failed.',
});
wirePifDynamicRows();
wireEndorsementDynamicRows();
</script>
@endsection
