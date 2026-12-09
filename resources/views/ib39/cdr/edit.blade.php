@extends('layouts.skydash-v')
@section('title', $readOnly ? 'View CDR' : 'Edit CDR Draft')
@section('heading', $readOnly ? 'Custodial Debriefing Report' : 'Edit Custodial Debriefing Report Draft')

@push('styles')
<style>
    .cdr-editor-container {
        width: 100%;
        max-width: 100%;
        padding-bottom: 2.5rem;
    }
    .module-nav-top {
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
    .module-back-link {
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
    .module-back-link:hover {
        background: #eef4fc;
        border-color: rgba(11, 77, 162, 0.35);
        color: #002858;
        transform: translateX(-2px);
    }
    .module-back-link i {
        font-size: 1.15rem;
    }
    .module-breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.78rem;
        color: #64748b;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .module-breadcrumb li a {
        color: #475569;
        text-decoration: none;
        font-weight: 600;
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

    .editor-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
        color: #0f172a;
        overflow: hidden;
        padding: 1.35rem 1.75rem;
        position: relative;
        margin-bottom: 1.35rem;
    }
    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1.25rem;
        position: relative;
        z-index: 1;
    }
    .hero-main {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        min-width: 0;
    }
    .hero-icon-box {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        flex: 0 0 54px;
        border-radius: 14px;
        background: #eef4fc;
        border: 1.5px solid rgba(11, 77, 162, 0.2);
        color: #002858;
        font-size: 1.55rem;
        box-shadow: 0 2px 8px rgba(0, 40, 88, 0.08);
    }
    .hero-eyebrow {
        color: #d98200;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .editor-hero h1 {
        color: #0f172a;
        font-size: 1.4rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        margin-bottom: 0.25rem;
        line-height: 1.2;
    }
    .editor-hero p {
        color: #475569;
        font-size: 0.84rem;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .hero-status-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #fffbeb;
        border: 1px solid rgba(217, 130, 0, 0.28);
        color: #b45309;
        padding: 0.28rem 0.8rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 750;
    }

    .editor-card {
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
        background: #ffffff;
        overflow: hidden;
        margin-bottom: 1.35rem;
        padding: 0;
    }
    .editor-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1.1rem 1.45rem;
        border-bottom: 1px solid #cbd5e1;
        background: #f8fafc;
    }
    .editor-card-header h2, .editor-card-header legend {
        color: #0f172a;
        font-size: 0.95rem;
        font-weight: 800;
        margin: 0;
        padding: 0;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        border: 0;
        float: none;
        width: auto;
    }
    .editor-card-header h2 i, .editor-card-header legend i {
        color: #0b4da2;
        font-size: 1.2rem;
    }
    .editor-card-body {
        padding: 1.5rem;
    }

    .form-group-modern {
        margin-bottom: 1.25rem;
    }
    .form-group-modern label {
        color: #475569;
        font-size: 0.72rem;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 0.4rem;
        display: block;
    }
    .form-control-modern {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        color: #0f172a;
        font-size: 0.875rem;
        font-weight: 500;
        min-height: 42px;
        padding: 0.55rem 0.85rem;
        transition: all 0.16s ease;
        width: 100%;
    }
    .form-control-modern:disabled,
    .form-control-modern[readonly] {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
        opacity: 1;
    }
    .form-control-modern:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14);
        outline: 0;
    }
    .cdr-editor-container .btn-primary {
        background: linear-gradient(135deg, #002858, #0b4da2) !important;
        border: none !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 9px;
    }
    .cdr-editor-container .btn-outline-primary {
        background: #ffffff !important;
        border: 1.5px solid #0b4da2 !important;
        color: #002858 !important;
        font-weight: 700;
        border-radius: 9px;
    }
    .cdr-editor-container .btn-outline-primary:hover {
        background: #eef4fc !important;
    }
    select.form-control-modern {
        cursor: pointer;
    }

    .format-toolbar {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        margin-bottom: 0.45rem;
        background: #f8fafc;
        padding: 0.4rem 0.6rem;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    .format-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.3rem 0.6rem;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .format-btn:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
    }

    .photo-upload-container {
        display: flex;
        align-items: center;
        gap: 1.75rem;
        flex-wrap: wrap;
        background: #fafbfc;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.5rem;
    }
    .photo-preview-box {
        width: 150px;
        height: 150px;
        border-radius: 14px;
        border: 2px dashed #cbd5e1;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex: 0 0 150px;
        position: relative;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
        transition: border-color 0.2s ease;
    }
    .photo-preview-box.has-photo {
        border: 2px solid #e2e8f0;
    }
    .photo-preview {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .photo-preview-placeholder {
        text-align: center;
        color: #94a3b8;
        padding: 0.5rem;
    }
    .photo-preview-placeholder i {
        font-size: 2.4rem;
        display: block;
        margin-bottom: 0.25rem;
        color: #cbd5e1;
    }
    .photo-badge-overlay {
        position: absolute;
        bottom: 6px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(30, 27, 75, 0.85);
        backdrop-filter: blur(4px);
        color: #fff;
        font-size: 0.65rem;
        font-weight: 750;
        padding: 0.2rem 0.6rem;
        border-radius: 12px;
        white-space: nowrap;
        pointer-events: none;
    }
    .photo-upload-controls {
        flex: 1;
        min-width: 260px;
    }
    .photo-upload-title {
        color: #0f172a;
        font-size: 1rem;
        font-weight: 750;
        margin-bottom: 0.35rem;
    }
    .photo-specs-list {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-bottom: 1.25rem;
    }
    .photo-spec-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 650;
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
    }
    .photo-spec-pill i {
        font-size: 0.9rem;
        color: #64748b;
    }
    .photo-actions-row {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        flex-wrap: wrap;
    }
    .btn-choose-photo {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: #fff;
        border: 1.5px solid #0b4da2;
        color: #002858;
        font-size: 0.84rem;
        font-weight: 700;
        padding: 0.65rem 1.35rem;
        border-radius: 10px;
        cursor: pointer;
        margin: 0;
        transition: all 0.18s ease;
        box-shadow: 0 2px 6px rgba(0, 40, 88, 0.08);
    }
    .btn-choose-photo:hover {
        background: #eef4fc;
        color: #002858;
        border-color: #002858;
    }
    .selected-photo-feedback {
        display: none;
        align-items: center;
        gap: 0.45rem;
        color: #15803d;
        font-size: 0.78rem;
        font-weight: 700;
        margin-top: 0.65rem;
    }
    .selected-photo-feedback.is-uploading {
        color: #0b4da2;
    }
    .selected-photo-feedback.is-error {
        color: #dc2626;
    }
    .selected-photo-feedback i {
        font-size: 1rem;
    }

    /* Photo Crop & Resize Modal */
    .photo-crop-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.68);
        backdrop-filter: blur(4px);
        z-index: 1060;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .photo-crop-modal-backdrop.is-open {
        display: flex;
    }
    .photo-crop-modal {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 540px;
        max-height: 92vh;
        overflow-y: auto;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
        border: 1px solid #e2e8f0;
    }
    .photo-crop-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1.1rem 1.35rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 16px 16px 0 0;
    }
    .photo-crop-modal-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        color: #002858;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    .photo-crop-modal-subtitle {
        margin: 0.2rem 0 0;
        font-size: 0.76rem;
        color: #64748b;
    }
    .photo-crop-close-btn {
        background: transparent;
        border: 0;
        color: #64748b;
        font-size: 1.35rem;
        line-height: 1;
        padding: 0.15rem 0.35rem;
        border-radius: 8px;
        cursor: pointer;
    }
    .photo-crop-close-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .photo-crop-modal-body {
        padding: 1.15rem 1.35rem;
    }
    .photo-crop-stage {
        background: #0f172a;
        border-radius: 12px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: grab;
        touch-action: none;
        user-select: none;
        margin-bottom: 1rem;
        border: 1px solid #1e293b;
    }
    .photo-crop-stage.is-dragging {
        cursor: grabbing;
    }
    .photo-crop-stage canvas {
        display: block;
        width: 100%;
        height: auto;
        max-width: 460px;
    }
    .photo-crop-control-row {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-wrap: wrap;
        margin-bottom: 0.85rem;
    }
    .photo-crop-control-label {
        font-size: 0.72rem;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        min-width: 58px;
    }
    .photo-crop-zoom-slider {
        flex: 1;
        min-width: 120px;
        accent-color: #0b4da2;
        cursor: pointer;
    }
    .photo-crop-mini-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.32rem 0.6rem;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .photo-crop-mini-btn:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
    }
    .photo-crop-mini-btn.is-active {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
    }
    .photo-crop-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.65rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.6rem 0.85rem;
    }
    .photo-crop-resize-select {
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        padding: 0.28rem 0.55rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: #1e293b;
        background: #ffffff;
    }
    .photo-crop-dimensions {
        font-size: 0.75rem;
        font-weight: 700;
        color: #475569;
    }
    .photo-crop-error {
        display: none;
        align-items: center;
        gap: 0.45rem;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        border-radius: 9px;
        padding: 0.55rem 0.8rem;
        font-size: 0.78rem;
        font-weight: 650;
        margin-top: 0.85rem;
    }
    .photo-crop-modal-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.65rem;
        padding: 0.95rem 1.35rem;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 0 0 16px 16px;
    }
    .photo-crop-btn-cancel {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-size: 0.82rem;
        font-weight: 700;
        padding: 0.55rem 1.05rem;
        border-radius: 9px;
        cursor: pointer;
    }
    .photo-crop-btn-cancel:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .photo-crop-btn-confirm {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: linear-gradient(135deg, #002858 0%, #0b4da2 100%);
        border: 0;
        color: #ffffff;
        font-size: 0.82rem;
        font-weight: 700;
        padding: 0.58rem 1.2rem;
        border-radius: 9px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 40, 88, 0.25);
    }
    .photo-crop-btn-confirm:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }

    .repeat-table-wrapper {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 1rem;
    }
    .repeat-table-modern {
        margin: 0;
        width: 100%;
    }
    .repeat-table-modern thead th {
        background: #f8fafc;
        border: 0;
        border-bottom: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 750;
        letter-spacing: 0.04em;
        padding: 0.85rem 1rem;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .repeat-table-modern tbody td {
        border-color: #f1f5f9;
        padding: 0.75rem 0.85rem;
        vertical-align: middle;
    }
    .repeat-table-modern tbody td textarea {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.82rem;
        padding: 0.45rem 0.65rem;
        resize: vertical;
    }
    .repeat-table-modern tbody td textarea:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 2px rgba(11, 77, 162, 0.14);
        outline: 0;
    }

    .btn-add-table-row {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #f8fbff;
        border: 1.5px dashed #0b4da2;
        color: #002858;
        font-size: 0.8125rem;
        font-weight: 750;
        padding: 0.55rem 1.25rem;
        border-radius: 9px;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .btn-add-table-row:hover {
        background: #eef4fc;
    }
    .btn-remove-table-row {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #e11d48;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.4rem 0.75rem;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-remove-table-row:hover {
        background: #ffe4e6;
        color: #be123c;
    }

    .autosave-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
        font-size: 0.78rem;
        font-weight: 650;
        padding: 0.35rem 0.9rem;
        border-radius: 9999px;
        transition: all 0.2s ease;
    }
    .autosave-status-pill.saving {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }
    .autosave-status-pill.unsaved {
        background: #fff7ed;
        border-color: #fed7aa;
        color: #9a3412;
    }
    .autosave-status-pill.saved {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }
    .spin-icon {
        display: inline-block;
        animation: autosave-spin 1s linear infinite;
    }
    @keyframes autosave-spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .cdr-step-nav-bar {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        padding: 1.1rem 1.3rem;
        margin-bottom: 1.35rem;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
    }
    .cdr-step-pills {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.55rem;
    }
    .cdr-step-pill {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.65rem 0.85rem;
        background: #f8fafc;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.18s ease;
        text-align: left;
        outline: none !important;
        width: 100%;
    }
    .cdr-step-pill:hover {
        background: #eef4fc;
        border-color: rgba(11, 77, 162, 0.32);
        color: #002858;
        transform: translateY(-1px);
    }
    .cdr-step-pill.active {
        background: linear-gradient(135deg, #002858 0%, #0b4da2 100%);
        border-color: #002858;
        color: #ffffff !important;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.38);
    }
    .cdr-step-pill .step-num {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        flex: 0 0 22px;
        border-radius: 6px;
        background: #e2e8f0;
        color: #475569;
        font-size: 0.7rem;
        font-weight: 800;
        transition: all 0.2s ease;
    }
    .cdr-step-pill.active .step-num {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }
    .cdr-step-pill .step-text {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .editor-action-footer {
        position: sticky;
        bottom: 1.5rem;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        padding: 1.15rem 1.75rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        z-index: 10;
        margin-top: 2rem;
    }
    .btn-step-nav {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        font-size: 0.825rem;
        font-weight: 750;
        padding: 0.65rem 1.25rem;
        border-radius: 9px;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-step-prev {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
    }
    .btn-step-prev:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .btn-step-next {
        background: linear-gradient(135deg, #002858, #0b4da2);
        border: none;
        color: #ffffff;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.38);
    }
    .btn-step-next:hover {
        filter: brightness(1.07);
        color: #ffffff;
        box-shadow: 0 6px 16px -6px rgba(0, 40, 88, 0.45);
    }

    .btn-save-draft {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: #10b981;
        border: 1px solid #10b981;
        color: #fff;
        font-size: 0.84rem;
        font-weight: 750;
        padding: 0.65rem 1.5rem;
        border-radius: 9px;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.25);
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .btn-save-draft:hover {
        background: #059669;
        border-color: #059669;
        color: #fff;
        box-shadow: 0 6px 18px rgba(5, 150, 105, 0.3);
        transform: translateY(-1px);
    }

    .cdr-workspace-grid {
        display: grid;
        grid-template-columns: minmax(0, 3fr) minmax(280px, 1fr);
        gap: 1.5rem;
        align-items: start;
    }
    .cdr-drafting-main {
        min-width: 0;
    }
    .cdr-uploaded-preview {
        width: 100%;
        min-height: 70vh;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
    }
    .cdr-uploaded-preview-image {
        display: block;
        width: 100%;
        height: auto;
        max-height: 80vh;
        object-fit: contain;
    }
    .cdr-final-actions {
        align-items: center;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        box-shadow: 0 4px 14px -6px rgba(15, 23, 42, 0.06);
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem;
        justify-content: space-between;
        margin-bottom: 1rem;
        padding: 1rem 1.25rem;
    }
    .cdr-final-actions-info {
        display: flex;
        align-items: center;
        gap: 0.8rem;
    }
    .cdr-final-actions-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .cdr-final-upload-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
        margin: 0;
    }
    .cdr-final-file-input {
        width: auto;
        max-width: 275px;
        height: 38px;
        padding: 0 0.75rem 0 0;
        font-size: 0.8125rem;
        font-weight: 500;
        color: #475569;
        background: #f8fafc;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        line-height: 35px;
        overflow: hidden;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
    }
    .cdr-final-file-input:hover {
        border-color: #94a3b8;
        background: #ffffff;
    }
    .cdr-final-file-input:focus {
        outline: none;
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.12);
        background: #ffffff;
    }
    .cdr-final-file-input::file-selector-button {
        height: 100%;
        margin: 0 0.7rem 0 0;
        padding: 0 0.85rem;
        border: 0;
        border-right: 1.5px solid #cbd5e1;
        background: #eef4fc;
        color: #002858;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        transition: background-color 0.16s ease, color 0.16s ease;
    }
    .cdr-final-file-input::file-selector-button:hover {
        background: #dce8fa;
        color: #001d42;
    }
    .cdr-final-confirm-label {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        height: 38px;
        padding: 0 0.8rem;
        margin: 0;
        border-radius: 9px;
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        font-size: 0.8125rem;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        transition: border-color 0.16s ease, background-color 0.16s ease, color 0.16s ease;
    }
    .cdr-final-confirm-label:hover {
        border-color: #cbd5e1;
        background: #f1f5f9;
    }
    .cdr-final-confirm-label:has(input:checked) {
        background: #eef4fc;
        border-color: rgba(11, 77, 162, 0.35);
        color: #002858;
    }
    .cdr-final-confirm-label input[type="checkbox"] {
        width: 15px;
        height: 15px;
        margin: 0;
        accent-color: #002858;
        cursor: pointer;
    }
    .cdr-final-upload-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        height: 38px;
        padding: 0 1.05rem;
        border-radius: 9px;
        font-size: 0.825rem;
        font-weight: 700;
        white-space: nowrap;
        background: linear-gradient(135deg, #002858 0%, #0b4da2 100%);
        border: 1px solid #002858;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(0, 40, 88, 0.18);
        transition: transform 0.14s ease, box-shadow 0.14s ease, filter 0.14s ease;
    }
    .cdr-final-upload-btn:hover {
        filter: brightness(1.06);
        box-shadow: 0 4px 10px rgba(0, 40, 88, 0.24);
        transform: translateY(-1px);
        color: #ffffff;
    }
    .cdr-final-upload-btn:active {
        transform: translateY(0);
    }
    .cdr-draft-toolbar {
        align-items: center;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        display: flex;
        justify-content: space-between;
        margin-bottom: 1.15rem;
        padding: 0.85rem 1.25rem;
    }
    .cdr-hero-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 0.95rem;
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 750;
        letter-spacing: 0.02em;
    }
    .cdr-hero-status-pill.is-completed {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid rgba(5, 150, 105, 0.28);
    }
    .cdr-hero-status-pill.is-ongoing {
        background: #eef4fc;
        color: #002858;
        border: 1px solid rgba(11, 77, 162, 0.24);
    }
    .cdr-hero-status-pill.is-pending {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid rgba(217, 130, 0, 0.28);
    }
    .cdr-wizard-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        border: 1px solid rgba(11, 77, 162, 0.22);
        font-weight: 800;
        font-size: 0.72rem;
        padding: 0.28rem 0.65rem;
        border-radius: 7px;
        letter-spacing: 0.04em;
    }
    .cdr-toggle-all-btn {
        background: #ffffff !important;
        border: 1.5px solid #cbd5e1 !important;
        color: #002858 !important;
        border-radius: 9px !important;
        font-size: 0.78rem !important;
        font-weight: 700 !important;
        padding: 0.38rem 0.85rem !important;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        transition: all 0.16s ease;
    }
    .cdr-toggle-all-btn:hover {
        background: #eef4fc !important;
        border-color: #0b4da2 !important;
        color: #002858 !important;
    }
    @media(max-width:1199px){
        .cdr-workspace-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media(max-width:991px){
        .cdr-step-pills {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media(max-width:767px){
        .cdr-step-pills {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .editor-hero {
            padding: 1.25rem;
        }
        .hero-top-row {
            flex-direction: column;
            align-items: flex-start;
        }
        .cdr-draft-toolbar {
            align-items: stretch;
            flex-direction: column;
            gap: .75rem;
        }
        .editor-card-body {
            padding: 1.25rem;
        }
        .editor-action-footer {
            flex-direction: column;
            align-items: stretch;
        }
        .btn-save-draft, .btn-step-nav {
            width: 100%;
        }
    }
</style>
@include('components.processing-workspace.styles')
@endpush


@section('content')
<div class="cdr-editor-container">
    {{-- Top Navigation & History --}}
    <div class="module-nav-top">
        <a href="{{ $backUrl ?? (($viewerPreview ?? false) ? url()->previous() : route('ib39.fr-profiles.show', $cdr->surfacedFormerRebel)) }}" class="module-back-link">
            <i class="mdi mdi-arrow-left"></i>
            <span>{{ $backLabel ?? (($viewerPreview ?? false) ? 'Back' : 'Back to FR Profile') }}</span>
        </a>
        @unless($viewerPreview ?? false)
        <ol class="module-breadcrumb" aria-label="Breadcrumb">
            <li><a href="{{ route('ib39.dashboard') }}">Dashboard</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li><a href="{{ route('ib39.fr-profiles.index') }}">FR Profiles</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li><a href="{{ route('ib39.fr-profiles.show', $cdr->surfacedFormerRebel) }}">{{ $cdr->surfacedFormerRebel->reference_number }}</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li class="active" aria-current="page">CDR Drafting Workspace</li>
        </ol>
        @endunless
    </div>

    @if(session('status'))
        <div class="alert alert-success d-flex align-items-center mb-4" role="status">
            <i class="mdi mdi-check-circle-outline mr-2 font-weight-bold"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-4" role="alert">
            <div class="d-flex align-items-center mb-1">
                <i class="mdi mdi-alert-circle-outline mr-2 font-weight-bold font-size-lg"></i>
                <span class="font-weight-bold">Please check the highlighted errors:</span>
            </div>
            <ul class="mb-0 pl-4 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Modern Hero Banner --}}
    @php
        $heroStatusClass = match($cdr->status) {
            \App\Enums\Ib39CdrStatus::Completed => 'is-completed',
            \App\Enums\Ib39CdrStatus::Ongoing => 'is-ongoing',
            default => 'is-pending',
        };
    @endphp
    <header class="editor-hero">
        <div class="hero-top-row">
            <div class="hero-main">
                <div class="hero-icon-box">
                    <i class="mdi mdi-file-document-edit-outline" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="hero-eyebrow mb-1">Custodial Debriefing Report</div>
                    <h1 class="mb-1">{{ $cdr->surfacedFormerRebel->reference_number }} &mdash; {{ $cdr->surfacedFormerRebel->display_name }}</h1>
                    <p>
                        <span>Status: <strong style="color: #002858;">{{ $cdr->status->value }}</strong></span>
                    </p>
                </div>
            </div>
            <div>
                <span class="cdr-hero-status-pill {{ $heroStatusClass }}">
                    <i class="mdi {{ $cdr->status === \App\Enums\Ib39CdrStatus::Completed ? 'mdi-check-circle-outline' : 'mdi-clock-outline' }}"></i>
                    <span>{{ $cdr->status->value }}</span>
                </span>
            </div>
        </div>
    </header>

    @php
        $photoSlot = $cdr->photos->first(fn ($photo) => $photo->photo_type === \App\Enums\Ib39CdrPhotoType::FrPhoto);
        $stepMap = [
            'cover' => 1,
            'fr-photo' => 1,
            'personal' => 1,
            'physical' => 1,
            'parents_family' => 2,
            'siblings' => 2,
            'children' => 2,
            'government_relatives' => 2,
            'ugm_relatives' => 2,
            'neutralization' => 3,
            'entry_background' => 3,
            'party_member_courses' => 3,
            'npa_member_courses' => 3,
            'mass_activist_courses' => 3,
            'violent_activities' => 3,
            'non_violent_activities' => 3,
            'order_of_battle' => 4,
            'composition' => 4,
            'disposition' => 4,
            'strength_firearms' => 4,
            'training' => 4,
            'logistics' => 4,
            'strategy_tactics' => 4,
            'combat_effectiveness' => 4,
            'plans' => 4,
            'personalities' => 5,
            'posting_areas' => 5,
            'mass_contacts' => 5,
            'supply_routes' => 5,
            'npa_active' => 5,
            'other_information' => 5,
            'chronology' => 6,
            'assessment' => 6,
            'recommendation' => 6,
            'signatories' => 6,
        ];
    @endphp

    <div class="cdr-workspace-grid">
        <main class="cdr-drafting-main">

    @if($viewerPreview ?? false)
        <section class="cdr-final-actions" aria-label="Official CDR preview">
            <div>
                <strong class="d-block text-dark">{{ $uploadedFinalPreviewUrl ? 'Final CDR' : 'CDR Document Preview' }}</strong>
                @unless($uploadedFinalPreviewUrl)
                    <small class="text-muted">Official formatted CDR content · read only</small>
                @endunless
            </div>
        </section>
        @if($uploadedFinalPreviewUrl)
            @if(!$cdr->finalDocument || $cdr->finalDocument->mime_type === 'application/pdf' || $cdr->finalDocument->source_type === \App\Enums\Ib39CdrDocumentSource::Generated)
                <iframe class="cdr-uploaded-preview" src="{{ $uploadedFinalPreviewUrl }}#toolbar=0&amp;navpanes=0" title="Final CDR" loading="lazy"></iframe>
            @else
                <div class="cdr-uploaded-preview">
                    <img class="cdr-uploaded-preview-image" src="{{ $uploadedFinalPreviewUrl }}" alt="Final CDR">
                </div>
            @endif
        @else
            <p class="text-muted">The completed CDR has no saved final document. Please report this record.</p>
        @endif
    @else

    <section class="cdr-final-actions" aria-label="Final CDR document actions">
        <div class="cdr-final-actions-info">
            <div class="cdr-final-actions-icon" style="background: {{ $cdr->finalDocument ? '#ecfdf5' : '#eef4fc' }}; color: {{ $cdr->finalDocument ? '#059669' : '#002858' }}; border: 1px solid {{ $cdr->finalDocument ? 'rgba(5, 150, 105, 0.22)' : 'rgba(11, 77, 162, 0.2)' }};">
                <i class="mdi {{ $cdr->finalDocument ? 'mdi-file-check-outline' : 'mdi-file-upload-outline' }}"></i>
            </div>
            <div>
                <strong class="d-block text-dark" style="font-size: 0.94rem;">{{ $cdr->finalDocument ? 'Uploaded Final CDR' : 'Upload CDR' }}</strong>
                <small class="text-muted">
                    @if($cdr->finalDocument)
                        Current file: <strong>{{ $cdr->finalDocument->original_filename }}</strong> · Uploaded files cannot be edited, but you can upload a new file.
                    @else
                        Upload the final CDR file when it is ready to mark this CDR as Completed.
                    @endif
                </small>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($cdr->finalDocument)
                <a class="btn btn-primary btn-sm" style="height: 38px; display: inline-flex; align-items: center; border-radius: 9px; padding: 0 0.95rem; font-weight: 700;" href="{{ route('ib39.cdr.documents.preview', $cdr) }}" target="_blank" rel="noopener"><i class="mdi mdi-eye mr-1"></i> {{ $cdr->finalDocument->source_type === \App\Enums\Ib39CdrDocumentSource::Uploaded ? 'View Uploaded CDR' : 'View Completed CDR' }}</a>
            @endif
            @can('uploadFinal', $cdr)
                <form method="POST" action="{{ route('ib39.cdr.documents.upload', $cdr) }}" enctype="multipart/form-data" class="cdr-final-upload-form">
                    @csrf
                    <input class="cdr-final-file-input" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                    <label class="cdr-final-confirm-label">
                        <input type="checkbox" name="confirmed" value="1" required>
                        <span>{{ $cdr->finalDocument ? 'Confirm new final CDR' : 'Confirm final CDR' }}</span>
                    </label>
                    <button class="btn cdr-final-upload-btn" type="submit">
                        <i class="mdi mdi-upload"></i> {{ $cdr->finalDocument ? 'Upload New File' : 'Upload CDR' }}
                    </button>
                </form>
            @endcan
        </div>
    </section>

    <section class="cdr-draft-toolbar" aria-label="CDR drafting controls">
        @if($readOnly)
            <div class="autosave-status-pill saved">
                <i class="mdi mdi-lock-outline"></i>
                <span>Completed / Read-only</span>
            </div>
        @else
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="autosave-status-pill saved" id="autoSaveIndicator" aria-live="polite">
                    <i class="mdi mdi-cloud-check" id="autoSaveIcon"></i>
                    <span id="autoSaveText">All changes saved</span>
                </div>
                @if($cdr->status === \App\Enums\Ib39CdrStatus::Completed)
                    <span class="badge badge-success px-2 py-1" style="font-size: 0.76rem; font-weight: 700; border-radius: 999px;">
                        <i class="mdi mdi-check-circle-outline mr-1"></i> Completed · Editable by 39th IB
                    </span>
                @endif
            </div>
        @endif
        <a class="btn btn-outline-primary btn-sm" href="{{ route('ib39.cdr.preview', $cdr) }}" target="_blank" rel="noopener">
            <i class="mdi mdi-eye mr-1"></i> Preview Draft
        </a>
    </section>

    {{-- Interactive Step-by-Step Wizard Navigator --}}
    <div class="cdr-step-nav-bar" id="cdrStepNav">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="cdr-wizard-badge">
                    <i class="mdi mdi-format-list-checks"></i> GUIDED DRAFT WIZARD
                </span>
                <span class="small font-weight-bold" style="color: #334155;" id="currentStepLabelDisplay">Step 1 of 6: Cover & Personal Data</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm cdr-toggle-all-btn" id="btnToggleAllSections">
                    <i class="mdi mdi-view-agenda"></i> <span>Show All Sections</span>
                </button>
            </div>
        </div>
        <div class="cdr-step-pills" role="tablist">
            <button type="button" class="cdr-step-pill active" data-step-target="1">
                <span class="step-num">1</span>
                <span class="step-text">Cover & Personal</span>
            </button>
            <button type="button" class="cdr-step-pill" data-step-target="2">
                <span class="step-num">2</span>
                <span class="step-text">Family & Relatives</span>
            </button>
            <button type="button" class="cdr-step-pill" data-step-target="3">
                <span class="step-num">3</span>
                <span class="step-text">Affiliations</span>
            </button>
            <button type="button" class="cdr-step-pill" data-step-target="4">
                <span class="step-num">4</span>
                <span class="step-text">Order of Battle</span>
            </button>
            <button type="button" class="cdr-step-pill" data-step-target="5">
                <span class="step-num">5</span>
                <span class="step-text">Networks & Contacts</span>
            </button>
            <button type="button" class="cdr-step-pill" data-step-target="6">
                <span class="step-num">6</span>
                <span class="step-text">Assessment & Sign</span>
            </button>
        </div>
    </div>

    {{-- FR Photo Separate Form --}}
    @unless($readOnly)
        <form id="fr-photo-upload" method="POST" enctype="multipart/form-data" action="{{ route('ib39.cdr.photos.store', $cdr) }}">
            @csrf
        </form>
    @endunless

    {{-- Main CDR Structured Draft Form --}}
    <form @unless($readOnly) method="POST" action="{{ route('ib39.cdr.update', $cdr) }}" @endunless id="cdrDraftForm" data-read-only="{{ $readOnly ? 'true' : 'false' }}">
        @unless($readOnly)
        @csrf
        @method('PUT')
        @endunless
        @if($readOnly)<fieldset class="cdr-read-only-fields" disabled aria-label="Completed CDR content">@endif

        @foreach($orderedBlocks as [$kind, $key])
            @if($kind === 'section')
                @php $section = $sections[$key]; @endphp
                <fieldset data-section="{{ $key }}" data-step="{{ $stepMap[$key] ?? 1 }}" class="editor-card">
                    <div class="editor-card-header">
                        <legend>
                            <i class="mdi mdi-file-document-box-outline"></i>
                            <span>{{ $section['label'] }}</span>
                        </legend>
                    </div>
                    @if($section['fields'])
                    <div class="editor-card-body">
                            <div class="row">
                                @foreach($section['fields'] as $fieldKey => $field)
                                    <div class="col-md-6 mb-3" @if(in_array($fieldKey, ['significant_information', 'white_area_information', 'projected_enemy_operations'])) data-text-detail="{{ $fieldKey }}" @endif>
                                        <div class="form-group-modern mb-0">
                                            <label for="cdr-{{ $fieldKey }}">{{ $field['label'] }}</label>

                                            @if($field['type'] === 'yes_na_text')
                                                <select id="cdr-{{ $fieldKey }}" class="form-control-modern" name="content[{{ $fieldKey }}]" data-text-status>
                                                    <option value="">Select</option>
                                                    <option value="yes" @selected(data_get($draft, $fieldKey) === 'yes')>Yes</option>
                                                    <option value="na" @selected(data_get($draft, $fieldKey) === 'na')>N/A</option>
                                                </select>
                                            @elseif(($field['type'] ?? '') === 'select' || (!empty($field['options']) && ($field['type'] ?? '') !== 'datalist'))
                                                @php
                                                    $val = data_get($draft, $fieldKey);
                                                    $options = $field['options'] ?? [];
                                                @endphp
                                                <select id="cdr-{{ $fieldKey }}" class="form-control-modern" name="content[{{ $fieldKey }}]">
                                                    <option value="">-- Select {{ $field['label'] }} --</option>
                                                    @if($val && !in_array($val, $options))
                                                        <option value="{{ $val }}" selected>{{ $val }} (Current)</option>
                                                    @endif
                                                    @foreach($options as $option)
                                                        <option value="{{ $option }}" @selected($val === $option)>{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            @elseif(($field['type'] ?? '') === 'datalist')
                                                @php
                                                    $val = data_get($draft, $fieldKey);
                                                    $options = $field['options'] ?? [];
                                                @endphp
                                                <input id="cdr-{{ $fieldKey }}" list="list-{{ $fieldKey }}" class="form-control-modern" type="text" maxlength="{{ $field['max'] }}" name="content[{{ $fieldKey }}]" value="{{ $val }}" placeholder="Select or type {{ strtolower($field['label']) }}...">
                                                <datalist id="list-{{ $fieldKey }}">
                                                    @foreach($options as $option)
                                                        <option value="{{ $option }}">
                                                    @endforeach
                                                </datalist>
                                            @elseif(in_array($field['type'], ['textarea', 'narrative']))
                                                @if($field['type'] === 'narrative' && ! $readOnly)
                                                    <div class="format-toolbar">
                                                        <button type="button" class="format-btn" data-format="bold">
                                                            <i class="mdi mdi-format-bold"></i> Bold
                                                        </button>
                                                        <button type="button" class="format-btn" data-format="bullet">
                                                            <i class="mdi mdi-format-list-bulleted"></i> Bullet
                                                        </button>
                                                        <small class="text-muted ml-auto font-size-xs">Only **bold**, bullets, and line breaks are rendered.</small>
                                                    </div>
                                                @endif
                                                <textarea id="cdr-{{ $fieldKey }}" class="form-control-modern" rows="4" maxlength="{{ $field['max'] }}" name="content[{{ $fieldKey }}]">{{ data_get($draft, $fieldKey) }}</textarea>
                                            @else
                                                <input id="cdr-{{ $fieldKey }}" class="form-control-modern" type="{{ $field['type'] === 'date' ? 'date' : 'text' }}" maxlength="{{ $field['max'] }}" name="content[{{ $fieldKey }}]" value="{{ data_get($draft, $fieldKey) }}">
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                    </div>
                    @endif
                </fieldset>

                @if($key === 'cover')
                    <fieldset data-section="fr-photo" data-step="1" class="editor-card">
                        <div class="editor-card-header">
                            <legend>
                                <i class="mdi mdi-camera"></i>
                                <span>FR Photo</span>
                            </legend>
                        </div>
                        <div class="editor-card-body">
                            <input form="fr-photo-upload" type="hidden" name="photo_type" value="fr_photo">
                            <div class="photo-upload-container">
                                <div class="photo-preview-box {{ $photoSlot?->currentVersion ? 'has-photo' : '' }}" id="frPhotoBox">
                                    @if($photoSlot?->currentVersion)
                                        <img class="photo-preview" id="frPhotoImg" alt="Current FR Photo" src="{{ route('ib39.cdr.photos.show', $photoSlot->currentVersion) }}">
                                        <span class="photo-badge-overlay"><i class="mdi mdi-check"></i> Current Photo</span>
                                    @else
                                        <div class="photo-preview-placeholder" id="frPhotoPlaceholder">
                                            <i class="mdi mdi-account-box"></i>
                                            <span class="font-size-xs font-weight-bold d-block">No photo uploaded</span>
                                        </div>
                                        <img class="photo-preview d-none" id="frPhotoImg" alt="Selected FR Photo">
                                    @endif
                                </div>
                                <div class="photo-upload-controls">
                                    <h3 class="photo-upload-title">Custodial Debriefing Photograph</h3>
                                    <div class="photo-specs-list">
                                        <span class="photo-spec-pill"><i class="mdi mdi-image"></i> JPEG or PNG</span>
                                        <span class="photo-spec-pill"><i class="mdi mdi-file-image"></i> Maximum 5 MB</span>
                                        <span class="photo-spec-pill"><i class="mdi mdi-shield-check"></i> Official Record</span>
                                    </div>

                                    @unless($readOnly)
                                    <div class="photo-actions-row">
                                        <input form="fr-photo-upload" id="fr-photo" type="file" name="photo" accept="image/jpeg,image/png" required class="d-none" onchange="persistSelectedPhoto(this)">
                                        <label for="fr-photo" class="btn-choose-photo">
                                            <i class="mdi mdi-image-plus"></i>
                                            <span id="btnChoosePhotoText">{{ $photoSlot?->currentVersion ? 'Choose Replacement Image...' : 'Choose Photo File...' }}</span>
                                        </label>
                                    </div>
                                    @endunless

                                    <div id="photoSelectionFeedback" class="selected-photo-feedback">
                                        <i class="mdi mdi-check-circle"></i>
                                        <span id="photoSelectionFilename"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </fieldset>
                @endif
            @else
                @php
                    $section = $repeatableSections[$key];
                    $rows = data_get($draft, $key, []);
                    $rows = count($rows) ? $rows : [[]];
                    $statusKey = $section['status_key'] ?? null;
                @endphp
                <fieldset data-repeatable="{{ $key }}" data-step="{{ $stepMap[$key] ?? 1 }}" class="editor-card">
                    <div class="editor-card-header">
                        <legend>
                            <i class="mdi mdi-table"></i>
                            <span>{{ $section['label'] }}</span>
                        </legend>
                    </div>
                    <div class="editor-card-body">
                        @if($statusKey)
                            <div class="form-group-modern mb-3" style="max-width: 320px;">
                                <label for="cdr-{{ $statusKey }}">Applicability</label>
                                <select id="cdr-{{ $statusKey }}" class="form-control-modern" name="content[{{ $statusKey }}]" data-applicability>
                                    <option value="">Select</option>
                                    <option value="yes" @selected(data_get($draft, $statusKey) === 'yes')>Yes</option>
                                    <option value="na" @selected(data_get($draft, $statusKey) === 'na')>N/A</option>
                                </select>
                            </div>
                        @endif

                        <div data-table-details>
                            <div class="repeat-table-wrapper table-responsive">
                                <table class="table repeat-table-modern">
                                    <thead>
                                        <tr>
                                            @foreach($section['columns'] as $label)
                                                <th>{{ $label }}</th>
                                            @endforeach
                                            @unless($readOnly)<th style="width: 90px; text-align: center;">Action</th>@endunless
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rows as $i => $row)
                                            <tr>
                                                @foreach($section['columns'] as $column => $label)
                                                    <td>
                                                        @if($key === 'parents_family' && $column === 'relation')
                                                            @php
                                                                $relVal = data_get($row, $column);
                                                                $relOptions = ['Father', 'Mother', 'Husband', 'Wife', 'Spouse', 'Live-in Partner', 'Son', 'Daughter', 'Brother', 'Sister', 'Guardian', 'Other'];
                                                            @endphp
                                                            <select class="form-control" name="content[{{ $key }}][{{ $i }}][{{ $column }}]" style="font-size: .8rem; padding: .35rem .5rem; border-radius: 7px; border: 1.5px solid #d8e0ea;">
                                                                <option value="">-- Relation --</option>
                                                                @if($relVal && !in_array($relVal, $relOptions))
                                                                    <option value="{{ $relVal }}" selected>{{ $relVal }}</option>
                                                                @endif
                                                                @foreach($relOptions as $opt)
                                                                    <option value="{{ $opt }}" @selected($relVal === $opt)>{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        @elseif($key === 'mass_contacts' && $column === 'status')
                                                            @php
                                                                $stVal = data_get($row, $column);
                                                                $stOptions = ['Active', 'Inactive', 'Surrendered', 'Neutralized', 'Under Surveillance', 'Deceased'];
                                                            @endphp
                                                            <select class="form-control" name="content[{{ $key }}][{{ $i }}][{{ $column }}]" style="font-size: .8rem; padding: .35rem .5rem; border-radius: 7px; border: 1.5px solid #d8e0ea;">
                                                                <option value="">-- Status --</option>
                                                                @if($stVal && !in_array($stVal, $stOptions))
                                                                    <option value="{{ $stVal }}" selected>{{ $stVal }}</option>
                                                                @endif
                                                                @foreach($stOptions as $opt)
                                                                    <option value="{{ $opt }}" @selected($stVal === $opt)>{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        @else
                                                            <textarea class="form-control" rows="2" maxlength="10000" name="content[{{ $key }}][{{ $i }}][{{ $column }}]">{{ data_get($row, $column) }}</textarea>
                                                        @endif
                                                    </td>
                                                @endforeach
                                                @unless($readOnly)<td style="text-align: center;">
                                                    <button type="button" class="btn-remove-table-row" data-remove-row>
                                                        <i class="mdi mdi-delete-outline"></i> Remove
                                                    </button>
                                                </td>@endunless
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @unless($readOnly)<button type="button" class="btn-add-table-row" data-add-row>
                                <i class="mdi mdi-plus-circle-outline"></i>
                                <span>Add row to {{ $section['label'] }}</span>
                            </button>@endunless
                        </div>
                    </div>
                </fieldset>
            @endif
        @endforeach
        @if($readOnly)</fieldset>@endif

        @unless($readOnly)
        {{-- Bottom Floating Action Bar --}}
        <div class="editor-action-footer">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn-step-nav btn-step-prev" id="btnPrevStep" style="display: none;">
                    <i class="mdi mdi-arrow-left"></i> <span>Previous Step</span>
                </button>
                <button type="button" class="btn-step-nav btn-step-next" id="btnNextStep">
                    <span>Next Step</span> <i class="mdi mdi-arrow-right"></i>
                </button>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button class="btn-save-draft" type="submit" id="btnManualSaveDraft" name="save_intent" value="manual">
                    <i class="mdi mdi-content-save"></i>
                    <span>Save Draft</span>
                </button>
            </div>
        </div>
        @endunless
    </form>
    @endif
        </main>

        @include('components.processing-workspace.sidebar', ['sidebarId' => 'cdr', 'comments' => $cdr->comments, 'events' => $workspaceEvents, 'commentAction' => route('cdr.comments.store', $cdr), 'canComment' => Gate::allows('comment', $cdr)])
    </div>
</div>

@unless(($viewerPreview ?? false) || $readOnly)
<div id="photoCropModalBackdrop" class="photo-crop-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="photoCropModalTitle" aria-hidden="true">
    <div class="photo-crop-modal">
        <div class="photo-crop-modal-header">
            <div>
                <h2 id="photoCropModalTitle" class="photo-crop-modal-title">
                    <i class="mdi mdi-crop"></i>
                    <span>Crop &amp; Resize Photograph</span>
                </h2>
                <p class="photo-crop-modal-subtitle">Drag to reposition and adjust zoom or size before uploading.</p>
            </div>
            <button type="button" class="photo-crop-close-btn" id="btnClosePhotoCrop" aria-label="Close crop dialog">&times;</button>
        </div>
        <div class="photo-crop-modal-body">
            <div class="photo-crop-stage" id="photoCropStage">
                <canvas id="photoCropCanvas" width="460" height="340"></canvas>
            </div>

            <div class="photo-crop-control-row">
                <span class="photo-crop-control-label">Zoom</span>
                <button type="button" class="photo-crop-mini-btn" id="btnCropZoomOut" title="Zoom out" aria-label="Zoom out"><i class="mdi mdi-minus"></i></button>
                <input type="range" id="photoCropZoom" class="photo-crop-zoom-slider" min="1" max="3" step="0.01" value="1" aria-label="Zoom level">
                <button type="button" class="photo-crop-mini-btn" id="btnCropZoomIn" title="Zoom in" aria-label="Zoom in"><i class="mdi mdi-plus"></i></button>
                <span id="photoCropZoomLabel" style="font-size: 0.75rem; font-weight: 700; color: #334155; min-width: 40px; text-align: right;">100%</span>
                <button type="button" class="photo-crop-mini-btn" id="btnCropRotate" title="Rotate 90 degrees"><i class="mdi mdi-rotate-right"></i> Rotate</button>
                <button type="button" class="photo-crop-mini-btn" id="btnCropReset" title="Reset crop"><i class="mdi mdi-refresh"></i> Reset</button>
            </div>

            <div class="photo-crop-control-row">
                <span class="photo-crop-control-label">Aspect</span>
                <button type="button" class="photo-crop-mini-btn is-active" data-crop-aspect="5:6">5:6 CDR ID</button>
                <button type="button" class="photo-crop-mini-btn" data-crop-aspect="1:1">1:1 Square</button>
                <button type="button" class="photo-crop-mini-btn" data-crop-aspect="3:4">3:4 Portrait</button>
                <button type="button" class="photo-crop-mini-btn" data-crop-aspect="original">Original</button>
            </div>

            <div class="photo-crop-meta-row">
                <div class="d-flex align-items-center gap-2">
                    <label for="photoCropSize" class="photo-crop-control-label mb-0" style="min-width: auto;">Resize</label>
                    <select id="photoCropSize" class="photo-crop-resize-select">
                        <option value="400">Compact (400 px)</option>
                        <option value="600" selected>Standard (600 px)</option>
                        <option value="900">High (900 px)</option>
                    </select>
                </div>
                <span id="photoCropDimensions" class="photo-crop-dimensions">500 &times; 600 px</span>
            </div>

            <div id="photoCropError" class="photo-crop-error" role="alert">
                <i class="mdi mdi-alert-circle"></i>
                <span id="photoCropErrorText"></span>
            </div>
        </div>
        <div class="photo-crop-modal-footer">
            <button type="button" class="photo-crop-btn-cancel" id="btnCancelPhotoCrop">Cancel</button>
            <button type="button" class="photo-crop-btn-confirm" id="btnConfirmPhotoCrop">
                <i class="mdi mdi-cloud-upload-outline"></i>
                <span>Crop &amp; Upload Photo</span>
            </button>
        </div>
    </div>
</div>
@endunless
@endsection

@push('scripts')
<script>
document.querySelectorAll('.process-comment-list').forEach(function(thread) {
    thread.scrollTop = thread.scrollHeight;
});

@unless($viewerPreview ?? false)

/* ==========================================================================
   Step-by-Step Wizard Navigation Controller
   ========================================================================== */
var currentStep = 1;
var totalSteps = 6;
var isAllSectionsMode = false;
var stepLabels = {
    1: 'Cover & Personal Data',
    2: 'Family & Relatives',
    3: 'Affiliations & Neutralization',
    4: 'Order of Battle & Firepower',
    5: 'Networks & Contacts',
    6: 'Assessment & Signatures'
};

var stepFieldsets = document.querySelectorAll('fieldset[data-step]');
var stepPills = document.querySelectorAll('.cdr-step-pill');
var currentStepLabelDisplay = document.getElementById('currentStepLabelDisplay');
var btnPrevStep = document.getElementById('btnPrevStep');
var btnNextStep = document.getElementById('btnNextStep');
var btnToggleAll = document.getElementById('btnToggleAllSections');

function goToStep(step, smoothScroll) {
    if (step < 1 || step > totalSteps) return;
    
    if (isAllSectionsMode) {
        isAllSectionsMode = false;
        if (btnToggleAll) {
            btnToggleAll.innerHTML = '<i class="mdi mdi-view-agenda me-1"></i> <span>Show All Sections</span>';
            btnToggleAll.classList.remove('btn-secondary');
            btnToggleAll.classList.add('btn-outline-secondary');
        }
    }

    currentStep = step;

    // Show only the fieldsets for this step
    stepFieldsets.forEach(function(fs) {
        var fsStep = parseInt(fs.getAttribute('data-step') || '1', 10);
        if (fsStep === currentStep) {
            fs.style.display = '';
        } else {
            fs.style.display = 'none';
        }
    });

    // Update active state on stepper pills
    stepPills.forEach(function(pill) {
        var target = parseInt(pill.getAttribute('data-step-target') || '1', 10);
        if (target === currentStep) {
            pill.classList.add('active');
        } else {
            pill.classList.remove('active');
        }
    });

    // Update Step label
    if (currentStepLabelDisplay) {
        currentStepLabelDisplay.textContent = 'Step ' + currentStep + ' of ' + totalSteps + ': ' + (stepLabels[currentStep] || '');
    }

    // Update navigation buttons
    if (btnPrevStep) {
        btnPrevStep.style.display = (currentStep === 1) ? 'none' : 'inline-flex';
    }
    if (btnNextStep) {
        if (currentStep === totalSteps) {
            btnNextStep.style.display = 'none';
        } else {
            btnNextStep.style.display = 'inline-flex';
            btnNextStep.innerHTML = '<span>Next Step</span> <i class="mdi mdi-arrow-right"></i>';
        }
    }

    if (smoothScroll) {
        var navBar = document.getElementById('cdrStepNav');
        if (navBar) {
            var navPos = navBar.getBoundingClientRect().top + window.scrollY - 80;
            if (window.scrollY > navPos) {
                window.scrollTo({ top: navPos, behavior: 'smooth' });
            }
        }
    }
}

function toggleAllSections() {
    isAllSectionsMode = !isAllSectionsMode;

    if (isAllSectionsMode) {
        stepFieldsets.forEach(function(fs) {
            fs.style.display = '';
        });
        stepPills.forEach(function(pill) {
            pill.classList.remove('active');
        });
        if (btnToggleAll) {
            btnToggleAll.innerHTML = '<i class="mdi mdi-format-list-checks me-1"></i> <span>Show Step-by-Step</span>';
            btnToggleAll.classList.remove('btn-outline-secondary');
            btnToggleAll.classList.add('btn-secondary');
        }
        if (currentStepLabelDisplay) {
            currentStepLabelDisplay.textContent = 'Showing All 35 Sections (Continuous View)';
        }
        if (btnPrevStep) btnPrevStep.style.display = 'none';
        if (btnNextStep) btnNextStep.style.display = 'none';
    } else {
        if (btnToggleAll) {
            btnToggleAll.innerHTML = '<i class="mdi mdi-view-agenda me-1"></i> <span>Show All Sections</span>';
            btnToggleAll.classList.remove('btn-secondary');
            btnToggleAll.classList.add('btn-outline-secondary');
        }
        goToStep(currentStep, false);
    }
}

// Bind step navigation events
stepPills.forEach(function(pill) {
    pill.addEventListener('click', function() {
        var stepTarget = parseInt(this.getAttribute('data-step-target') || '1', 10);
        goToStep(stepTarget, true);
    });
});

if (btnPrevStep) {
    btnPrevStep.addEventListener('click', function() {
        goToStep(currentStep - 1, true);
    });
}

if (btnNextStep) {
    btnNextStep.addEventListener('click', function() {
        goToStep(currentStep + 1, true);
    });
}

if (btnToggleAll) {
    btnToggleAll.addEventListener('click', function() {
        toggleAllSections();
    });
}

// Initialize on Step 1
goToStep(1, false);

document.querySelectorAll('[data-repeatable]').forEach(function(s){
    function ix(){
        s.querySelectorAll('tbody tr').forEach(function(r,i){
            r.querySelectorAll('textarea, input, select').forEach(function(f){
                f.name=f.name.replace(/\[\d+\]/,'['+i+']');
            });
        });
    }
    var addBtn = s.querySelector('[data-add-row]');
    if (addBtn) {
        addBtn.onclick=function(){
            var b=s.querySelector('tbody');
            if(b.rows.length>={{ \App\Support\Ib39CdrFormSchema::MAX_ROWS }}) return;
            var r=b.rows[0].cloneNode(true);
            r.querySelectorAll('textarea, input, select').forEach(function(f){f.value='';});
            b.appendChild(r);
            ix();
            scheduleAutoSave();
        };
    }
    s.onclick=function(e){
        var removeBtn = e.target.closest('[data-remove-row]');
        if(!removeBtn) return;
        var b=s.querySelector('tbody');
        if(b.rows.length>1){
            removeBtn.closest('tr').remove();
            ix();
            scheduleAutoSave();
        } else {
            b.querySelectorAll('textarea, input, select').forEach(function(f){f.value='';});
            scheduleAutoSave();
        }
    };
    var a=s.querySelector('[data-applicability]');
    if(a){
        function toggle(){
            var off=a.value==='na', d=s.querySelector('[data-table-details]');
            d.hidden=off;
            d.querySelectorAll('textarea, input, select, button').forEach(function(f){f.disabled=off;});
        }
        a.onchange=function(){
            toggle();
            scheduleAutoSave();
        };
        toggle();
    }
});

document.querySelectorAll('[data-text-status]').forEach(function(s){
    var stem=s.id.replace('cdr-','').replace('_status',''), d=document.querySelector('[data-text-detail="'+stem+'"]');
    if(!d) return;
    function toggle(){
        var off=s.value==='na';
        d.hidden=off;
        d.querySelectorAll('textarea').forEach(function(f){f.disabled=off;});
    }
    s.onchange=function(){
        toggle();
        scheduleAutoSave();
    };
    toggle();
});

document.querySelectorAll('[data-format]').forEach(function(b){
    b.onclick=function(){
        var a=b.closest('.form-group-modern, .mb-3').querySelector('textarea');
        if(!a) return;
        var x=a.selectionStart, y=a.selectionEnd, t=a.value.slice(x,y);
        a.setRangeText(b.dataset.format==='bold'?'**'+t+'**':(x&&a.value[x-1]!=='\n'?'\n':'')+'- '+t,x,y,'end');
        a.focus();
        scheduleAutoSave();
    };
});

var photoCropper = (function() {
    var backdrop = document.getElementById('photoCropModalBackdrop');
    var stage = document.getElementById('photoCropStage');
    var canvas = document.getElementById('photoCropCanvas');
    var zoomSlider = document.getElementById('photoCropZoom');
    var zoomLabel = document.getElementById('photoCropZoomLabel');
    var sizeSelect = document.getElementById('photoCropSize');
    var dimensionsLabel = document.getElementById('photoCropDimensions');
    var errorBox = document.getElementById('photoCropError');
    var errorText = document.getElementById('photoCropErrorText');
    var btnClose = document.getElementById('btnClosePhotoCrop');
    var btnCancel = document.getElementById('btnCancelPhotoCrop');
    var btnConfirm = document.getElementById('btnConfirmPhotoCrop');
    var btnZoomIn = document.getElementById('btnCropZoomIn');
    var btnZoomOut = document.getElementById('btnCropZoomOut');
    var btnRotate = document.getElementById('btnCropRotate');
    var btnReset = document.getElementById('btnCropReset');
    var aspectButtons = backdrop ? backdrop.querySelectorAll('[data-crop-aspect]') : [];

    var STAGE_W = 460;
    var STAGE_H = 340;
    var STAGE_PAD = 22;

    var state = {
        input: null,
        file: null,
        sourceUrl: null,
        image: null,
        aspectKey: '5:6',
        targetSize: 600,
        zoom: 1,
        rotation: 0,
        offsetX: 0,
        offsetY: 0,
        dragging: false,
        dragStartX: 0,
        dragStartY: 0,
        dragOriginX: 0,
        dragOriginY: 0,
        uploading: false
    };

    function getRotatedDimensions() {
        if (!state.image) return { w: 1, h: 1 };
        var swapped = (state.rotation % 180) !== 0;
        return {
            w: swapped ? state.image.naturalHeight : state.image.naturalWidth,
            h: swapped ? state.image.naturalWidth : state.image.naturalHeight
        };
    }

    function getAspectRatio() {
        if (state.aspectKey === '1:1') return 1;
        if (state.aspectKey === '3:4') return 3 / 4;
        if (state.aspectKey === 'original') {
            var dims = getRotatedDimensions();
            return dims.w / dims.h;
        }
        return 5 / 6;
    }

    function getCropBox() {
        var aspect = getAspectRatio();
        var maxW = STAGE_W - STAGE_PAD * 2;
        var maxH = STAGE_H - STAGE_PAD * 2;
        var cropW, cropH;
        if (maxW / maxH > aspect) {
            cropH = maxH;
            cropW = Math.round(cropH * aspect);
        } else {
            cropW = maxW;
            cropH = Math.round(cropW / aspect);
        }
        return {
            x: (STAGE_W - cropW) / 2,
            y: (STAGE_H - cropH) / 2,
            w: cropW,
            h: cropH
        };
    }

    function getOutputDimensions() {
        var aspect = getAspectRatio();
        var maxSide = parseInt(state.targetSize, 10) || 600;
        var outW, outH;
        if (aspect >= 1) {
            outW = maxSide;
            outH = Math.max(1, Math.round(maxSide / aspect));
        } else {
            outH = maxSide;
            outW = Math.max(1, Math.round(maxSide * aspect));
        }
        return { w: outW, h: outH };
    }

    function getScale(cropBox) {
        var dims = getRotatedDimensions();
        var baseScale = Math.max(cropBox.w / dims.w, cropBox.h / dims.h);
        return baseScale * state.zoom;
    }

    function clampOffsets(cropBox, scale) {
        var dims = getRotatedDimensions();
        var dispW = dims.w * scale;
        var dispH = dims.h * scale;
        var maxX = Math.max(0, (dispW - cropBox.w) / 2);
        var maxY = Math.max(0, (dispH - cropBox.h) / 2);
        state.offsetX = Math.max(-maxX, Math.min(maxX, state.offsetX));
        state.offsetY = Math.max(-maxY, Math.min(maxY, state.offsetY));
    }

    function showCropError(message) {
        if (!errorBox || !errorText) return;
        if (!message) {
            errorBox.style.display = 'none';
            errorText.textContent = '';
            return;
        }
        errorText.textContent = message;
        errorBox.style.display = 'flex';
    }

    function render() {
        if (!canvas || !state.image) return;
        var dpr = window.devicePixelRatio || 1;
        if (canvas.width !== STAGE_W * dpr || canvas.height !== STAGE_H * dpr) {
            canvas.width = STAGE_W * dpr;
            canvas.height = STAGE_H * dpr;
        }

        var ctx = canvas.getContext('2d');
        ctx.save();
        ctx.scale(dpr, dpr);

        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, STAGE_W, STAGE_H);

        var crop = getCropBox();
        var scale = getScale(crop);
        clampOffsets(crop, scale);

        ctx.save();
        ctx.translate(STAGE_W / 2 + state.offsetX, STAGE_H / 2 + state.offsetY);
        ctx.rotate((state.rotation * Math.PI) / 180);
        ctx.scale(scale, scale);
        ctx.drawImage(state.image, -state.image.naturalWidth / 2, -state.image.naturalHeight / 2);
        ctx.restore();

        // Darkened mask outside crop frame
        ctx.fillStyle = 'rgba(15, 23, 42, 0.62)';
        ctx.fillRect(0, 0, STAGE_W, crop.y);
        ctx.fillRect(0, crop.y + crop.h, STAGE_W, STAGE_H - (crop.y + crop.h));
        ctx.fillRect(0, crop.y, crop.x, crop.h);
        ctx.fillRect(crop.x + crop.w, crop.y, STAGE_W - (crop.x + crop.w), crop.h);

        // Rule-of-thirds guides
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.28)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(crop.x + crop.w / 3, crop.y);
        ctx.lineTo(crop.x + crop.w / 3, crop.y + crop.h);
        ctx.moveTo(crop.x + (crop.w * 2) / 3, crop.y);
        ctx.lineTo(crop.x + (crop.w * 2) / 3, crop.y + crop.h);
        ctx.moveTo(crop.x, crop.y + crop.h / 3);
        ctx.lineTo(crop.x + crop.w, crop.y + crop.h / 3);
        ctx.moveTo(crop.x, crop.y + (crop.h * 2) / 3);
        ctx.lineTo(crop.x + crop.w, crop.y + (crop.h * 2) / 3);
        ctx.stroke();

        // Crop frame border
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 2;
        ctx.strokeRect(crop.x, crop.y, crop.w, crop.h);

        // Corner accents
        var corner = 14;
        ctx.strokeStyle = '#60a5fa';
        ctx.lineWidth = 3;
        ctx.beginPath();
        // Top-left
        ctx.moveTo(crop.x, crop.y + corner); ctx.lineTo(crop.x, crop.y); ctx.lineTo(crop.x + corner, crop.y);
        // Top-right
        ctx.moveTo(crop.x + crop.w - corner, crop.y); ctx.lineTo(crop.x + crop.w, crop.y); ctx.lineTo(crop.x + crop.w, crop.y + corner);
        // Bottom-left
        ctx.moveTo(crop.x, crop.y + crop.h - corner); ctx.lineTo(crop.x, crop.y + crop.h); ctx.lineTo(crop.x + corner, crop.y + crop.h);
        // Bottom-right
        ctx.moveTo(crop.x + crop.w - corner, crop.y + crop.h); ctx.lineTo(crop.x + crop.w, crop.y + crop.h); ctx.lineTo(crop.x + crop.w, crop.y + crop.h - corner);
        ctx.stroke();

        ctx.restore();

        if (zoomSlider) zoomSlider.value = String(state.zoom);
        if (zoomLabel) zoomLabel.textContent = Math.round(state.zoom * 100) + '%';
        if (dimensionsLabel) {
            var out = getOutputDimensions();
            var fmt = (state.file && state.file.type === 'image/png') ? 'PNG' : 'JPEG';
            dimensionsLabel.textContent = out.w + ' \u00d7 ' + out.h + ' px \u00b7 ' + fmt;
        }
    }

    function setZoom(nextZoom) {
        state.zoom = Math.max(1, Math.min(3, Math.round(nextZoom * 100) / 100));
        render();
    }

    function resetTransform() {
        state.zoom = 1;
        state.rotation = 0;
        state.offsetX = 0;
        state.offsetY = 0;
        render();
    }

    function close(clearInput) {
        if (!backdrop) return;
        backdrop.classList.remove('is-open');
        backdrop.setAttribute('aria-hidden', 'true');
        showCropError('');
        if (state.sourceUrl) {
            URL.revokeObjectURL(state.sourceUrl);
            state.sourceUrl = null;
        }
        if (clearInput && state.input) {
            state.input.value = '';
        }
        state.image = null;
        state.file = null;
        state.uploading = false;
        if (btnConfirm) {
            btnConfirm.disabled = false;
            btnConfirm.innerHTML = '<i class="mdi mdi-cloud-upload-outline"></i><span>Crop &amp; Upload Photo</span>';
        }
        if (btnCancel) btnCancel.disabled = false;
    }

    function exportCroppedFile() {
        return new Promise(function(resolve, reject) {
            if (!state.image || !state.file) {
                reject(new Error('No image loaded for cropping.'));
                return;
            }
            var crop = getCropBox();
            var scale = getScale(crop);
            clampOffsets(crop, scale);
            var out = getOutputDimensions();
            var exportRatio = out.w / crop.w;

            var outCanvas = document.createElement('canvas');
            outCanvas.width = out.w;
            outCanvas.height = out.h;
            var octx = outCanvas.getContext('2d');

            octx.fillStyle = '#ffffff';
            octx.fillRect(0, 0, out.w, out.h);
            octx.translate(out.w / 2 + state.offsetX * exportRatio, out.h / 2 + state.offsetY * exportRatio);
            octx.rotate((state.rotation * Math.PI) / 180);
            octx.scale(scale * exportRatio, scale * exportRatio);
            octx.drawImage(state.image, -state.image.naturalWidth / 2, -state.image.naturalHeight / 2);

            var preferredMime = state.file.type === 'image/png' ? 'image/png' : 'image/jpeg';
            var baseName = (state.file.name || 'fr-photo').replace(/\.[^.]+$/, '');

            function finalizeBlob(blob, mime) {
                if (!blob) {
                    reject(new Error('Could not generate cropped image.'));
                    return;
                }
                var ext = mime === 'image/png' ? '.png' : '.jpg';
                resolve(new File([blob], baseName + ext, { type: mime }));
            }

            outCanvas.toBlob(function(blob) {
                // Keep output safely within 5 MB server limit if PNG is unexpectedly large
                if (preferredMime === 'image/png' && blob && blob.size > 4.8 * 1024 * 1024) {
                    outCanvas.toBlob(function(jpegBlob) {
                        finalizeBlob(jpegBlob, 'image/jpeg');
                    }, 'image/jpeg', 0.92);
                    return;
                }
                finalizeBlob(blob, preferredMime);
            }, preferredMime, preferredMime === 'image/jpeg' ? 0.92 : undefined);
        });
    }

    function open(input, file) {
        if (!backdrop || !canvas) {
            uploadPreparedPhoto(file, input);
            return;
        }
        state.input = input;
        state.file = file;
        state.zoom = 1;
        state.rotation = 0;
        state.offsetX = 0;
        state.offsetY = 0;
        state.uploading = false;
        showCropError('');

        if (state.sourceUrl) {
            URL.revokeObjectURL(state.sourceUrl);
        }
        state.sourceUrl = URL.createObjectURL(file);

        var loadedImg = new Image();
        loadedImg.onload = function() {
            state.image = loadedImg;
            backdrop.classList.add('is-open');
            backdrop.setAttribute('aria-hidden', 'false');
            render();
        };
        loadedImg.onerror = function() {
            URL.revokeObjectURL(state.sourceUrl);
            state.sourceUrl = null;
            if (input) input.value = '';
            showInlinePhotoError('The selected file could not be read as a valid image.');
        };
        loadedImg.src = state.sourceUrl;
    }

    if (stage && canvas) {
        stage.addEventListener('pointerdown', function(e) {
            if (!state.image || state.uploading) return;
            state.dragging = true;
            state.dragStartX = e.clientX;
            state.dragStartY = e.clientY;
            state.dragOriginX = state.offsetX;
            state.dragOriginY = state.offsetY;
            stage.classList.add('is-dragging');
            if (typeof stage.setPointerCapture === 'function') {
                stage.setPointerCapture(e.pointerId);
            }
        });

        stage.addEventListener('pointermove', function(e) {
            if (!state.dragging) return;
            var rect = canvas.getBoundingClientRect();
            var ratioX = rect.width ? (STAGE_W / rect.width) : 1;
            var ratioY = rect.height ? (STAGE_H / rect.height) : 1;
            state.offsetX = state.dragOriginX + (e.clientX - state.dragStartX) * ratioX;
            state.offsetY = state.dragOriginY + (e.clientY - state.dragStartY) * ratioY;
            render();
        });

        var endDrag = function() {
            if (!state.dragging) return;
            state.dragging = false;
            stage.classList.remove('is-dragging');
        };
        stage.addEventListener('pointerup', endDrag);
        stage.addEventListener('pointercancel', endDrag);

        stage.addEventListener('wheel', function(e) {
            if (!state.image || state.uploading) return;
            e.preventDefault();
            var delta = e.deltaY < 0 ? 0.1 : -0.1;
            setZoom(state.zoom + delta);
        }, { passive: false });
    }

    if (zoomSlider) {
        zoomSlider.addEventListener('input', function() {
            setZoom(parseFloat(zoomSlider.value));
        });
    }
    if (btnZoomIn) {
        btnZoomIn.addEventListener('click', function() { setZoom(state.zoom + 0.15); });
    }
    if (btnZoomOut) {
        btnZoomOut.addEventListener('click', function() { setZoom(state.zoom - 0.15); });
    }
    if (btnRotate) {
        btnRotate.addEventListener('click', function() {
            state.rotation = (state.rotation + 90) % 360;
            state.offsetX = 0;
            state.offsetY = 0;
            render();
        });
    }
    if (btnReset) {
        btnReset.addEventListener('click', resetTransform);
    }

    aspectButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            state.aspectKey = btn.getAttribute('data-crop-aspect') || '5:6';
            aspectButtons.forEach(function(b) { b.classList.toggle('is-active', b === btn); });
            state.offsetX = 0;
            state.offsetY = 0;
            render();
        });
    });

    if (sizeSelect) {
        sizeSelect.addEventListener('change', function() {
            state.targetSize = parseInt(sizeSelect.value, 10) || 600;
            render();
        });
    }

    if (btnClose) btnClose.addEventListener('click', function() { if (!state.uploading) close(true); });
    if (btnCancel) btnCancel.addEventListener('click', function() { if (!state.uploading) close(true); });
    if (backdrop) {
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop && !state.uploading) close(true);
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && backdrop && backdrop.classList.contains('is-open') && !state.uploading) {
            close(true);
        }
    });

    if (btnConfirm) {
        btnConfirm.addEventListener('click', function() {
            if (state.uploading) return;
            state.uploading = true;
            showCropError('');
            btnConfirm.disabled = true;
            btnConfirm.innerHTML = '<i class="mdi mdi-loading spin-icon"></i><span>Uploading...</span>';
            if (btnCancel) btnCancel.disabled = true;

            var targetInput = state.input;
            exportCroppedFile()
                .then(function(croppedFile) {
                    return uploadPreparedPhoto(croppedFile, targetInput);
                })
                .then(function(data) {
                    close(true);
                    showPhotoUploadSuccessAlert(data && data.message ? data.message : 'Photograph successfully uploaded.');
                })
                .catch(function(err) {
                    state.uploading = false;
                    btnConfirm.disabled = false;
                    btnConfirm.innerHTML = '<i class="mdi mdi-cloud-upload-outline"></i><span>Crop &amp; Upload Photo</span>';
                    if (btnCancel) btnCancel.disabled = false;
                    showCropError((err && err.message) ? err.message : 'Failed to upload photograph. Please try again.');
                });
        });
    }

    return { open: open, close: close };
})();

function showInlinePhotoError(message) {
    var feedback = document.getElementById('photoSelectionFeedback');
    var feedbackIcon = feedback ? feedback.querySelector('i') : null;
    var filenameSpan = document.getElementById('photoSelectionFilename');
    if (feedback) {
        feedback.classList.remove('is-uploading');
        feedback.classList.add('is-error');
        feedback.style.display = 'inline-flex';
    }
    if (feedbackIcon) feedbackIcon.className = 'mdi mdi-alert-circle';
    if (filenameSpan) filenameSpan.textContent = message;
}

function showPhotoUploadSuccessAlert(message) {
    if (typeof window.swal === 'function') {
        window.swal({
            title: 'Photo Uploaded!',
            text: message || 'CDR photograph has been successfully uploaded.',
            icon: 'success',
            button: {
                text: 'OK',
                className: 'btn btn-primary'
            },
            timer: 3000
        });
    }
}

function uploadPreparedPhoto(file, input) {
    var sizeKb = Math.max(1, Math.round(file.size / 1024));
    var feedback = document.getElementById('photoSelectionFeedback');
    var feedbackIcon = feedback ? feedback.querySelector('i') : null;
    var filenameSpan = document.getElementById('photoSelectionFilename');
    var chooseText = document.getElementById('btnChoosePhotoText');
    var placeholder = document.getElementById('frPhotoPlaceholder');
    var img = document.getElementById('frPhotoImg');
    var box = document.getElementById('frPhotoBox');
    var photoForm = (input && input.form) || document.getElementById('fr-photo-upload');

    var previousSrc = img ? img.getAttribute('src') : null;
    var hadPhoto = box ? box.classList.contains('has-photo') : false;
    var previousChooseText = chooseText ? chooseText.textContent : '';
    var objectUrl = URL.createObjectURL(file);

    if (feedback) {
        feedback.classList.remove('is-error');
        feedback.classList.add('is-uploading');
        feedback.style.display = 'inline-flex';
    }
    if (feedbackIcon) feedbackIcon.className = 'mdi mdi-loading spin-icon';
    if (filenameSpan) filenameSpan.textContent = file.name + ' (' + sizeKb + ' KB) uploading...';

    if (img) {
        img.src = objectUrl;
        img.classList.remove('d-none');
        if (placeholder) placeholder.classList.add('d-none');
        if (box) box.classList.add('has-photo');
    }

    if (!photoForm) {
        URL.revokeObjectURL(objectUrl);
        return Promise.reject(new Error('Photo upload form is unavailable.'));
    }

    var formData = new FormData(photoForm);
    formData.set('photo', file);
    if (!formData.has('photo_type')) {
        formData.set('photo_type', 'fr_photo');
    }
    var tokenInput = photoForm.querySelector('input[name="_token"]');
    var token = tokenInput ? tokenInput.value : '';

    if (input) input.disabled = true;

    return fetch(photoForm.action, {
        method: 'POST',
        body: formData,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token
        }
    })
    .then(function(res) {
        return res.json().catch(function() { return {}; }).then(function(data) {
            if (!res.ok) {
                var errorMsg = (data.errors && data.errors.photo && data.errors.photo[0])
                    || (data.errors && data.errors.photo_type && data.errors.photo_type[0])
                    || data.message
                    || 'Failed to upload photograph. Please try again.';
                throw new Error(errorMsg);
            }
            return data;
        });
    })
    .then(function(data) {
        if (img && data.preview_url) {
            var serverImg = new Image();
            serverImg.onload = function() {
                img.src = data.preview_url;
                URL.revokeObjectURL(objectUrl);
            };
            serverImg.onerror = function() {
                URL.revokeObjectURL(objectUrl);
            };
            serverImg.src = data.preview_url;
        } else {
            URL.revokeObjectURL(objectUrl);
        }

        if (box && !box.querySelector('.photo-badge-overlay')) {
            var badge = document.createElement('span');
            badge.className = 'photo-badge-overlay';
            badge.innerHTML = '<i class="mdi mdi-check"></i> Current Photo';
            box.appendChild(badge);
        }

        if (chooseText) chooseText.textContent = 'Choose Replacement Image...';
        if (feedback) {
            feedback.classList.remove('is-uploading', 'is-error');
            feedback.style.display = 'inline-flex';
        }
        if (feedbackIcon) feedbackIcon.className = 'mdi mdi-check-circle';
        if (filenameSpan) filenameSpan.textContent = file.name + ' (' + sizeKb + ' KB) successfully uploaded';

        return data;
    })
    .catch(function(err) {
        URL.revokeObjectURL(objectUrl);
        if (img) {
            if (hadPhoto && previousSrc) {
                img.src = previousSrc;
            } else {
                img.removeAttribute('src');
                img.classList.add('d-none');
                if (placeholder) placeholder.classList.remove('d-none');
                if (box) box.classList.remove('has-photo');
            }
        }
        if (chooseText) chooseText.textContent = previousChooseText;
        showInlinePhotoError((err && err.message) ? err.message : 'Failed to upload photograph.');
        throw err;
    })
    .finally(function() {
        if (input) {
            input.disabled = false;
            input.value = '';
        }
    });
}

function persistSelectedPhoto(input) {
    if (!(input.files && input.files[0])) return;

    var file = input.files[0];
    if (file.type && file.type !== 'image/jpeg' && file.type !== 'image/png') {
        showInlinePhotoError('Please select a JPEG or PNG image.');
        input.value = '';
        return;
    }

    photoCropper.open(input, file);
}

/* ==========================================================================
   Auto-Save Draft Engine (Local Storage + Asynchronous Background Sync)
   ========================================================================== */
var isSubmitting = false;
@if($readOnly)
function scheduleAutoSave() {}
function flushDraftBeforeNavigation() { return Promise.resolve(); }
@else
var draftForm = document.getElementById('cdrDraftForm');
var frPhotoForm = document.getElementById('fr-photo-upload');
var isReadOnlyWorkspace = draftForm && draftForm.dataset.readOnly === 'true';
if (isReadOnlyWorkspace) {
    draftForm.querySelectorAll('input, select, textarea, button').forEach(function(control) {
        control.disabled = true;
    });
}
var autoSaveTimer = null;
var isFormDirty = false;
var isAutoSaving = false;
var dirtyVersion = 0;
var activeAutoSavePromise = null;
var cdrStorageKey = 'shield_cdr_backup_{{ $cdr->id }}';

var autoSaveIndicator = document.getElementById('autoSaveIndicator');
var autoSaveIcon = document.getElementById('autoSaveIcon');
var autoSaveText = document.getElementById('autoSaveText');

function setAutoSaveStatus(status, message) {
    if (!autoSaveIndicator) return;
    autoSaveIndicator.classList.remove('saving', 'unsaved', 'saved');

    if (status === 'saving') {
        autoSaveIndicator.classList.add('saving');
        if (autoSaveIcon) autoSaveIcon.className = 'mdi mdi-loading spin-icon';
        if (autoSaveText) autoSaveText.textContent = message || 'Saving draft...';
    } else if (status === 'unsaved') {
        autoSaveIndicator.classList.add('unsaved');
        if (autoSaveIcon) autoSaveIcon.className = 'mdi mdi-clock-alert-outline';
        if (autoSaveText) autoSaveText.textContent = message || 'Unsaved changes';
    } else if (status === 'saved') {
        autoSaveIndicator.classList.add('saved');
        if (autoSaveIcon) autoSaveIcon.className = 'mdi mdi-cloud-check';
        if (autoSaveText) autoSaveText.textContent = message || 'All changes saved';
    } else if (status === 'local') {
        autoSaveIndicator.classList.add('saved');
        if (autoSaveIcon) autoSaveIcon.className = 'mdi mdi-content-save';
        if (autoSaveText) autoSaveText.textContent = message || 'Saved to browser cache';
    }
}

function saveToLocalStorage() {
    try {
        var formData = new FormData(draftForm);
        var obj = {};
        for (var pair of formData.entries()) {
            obj[pair[0]] = pair[1];
        }
        localStorage.setItem(cdrStorageKey, JSON.stringify({
            data: obj,
            timestamp: new Date().toISOString()
        }));
    } catch(e) {}
}

function performAutoSave() {
    if (!isFormDirty || isAutoSaving || !draftForm) return activeAutoSavePromise || Promise.resolve();
    isAutoSaving = true;
    var saveVersion = dirtyVersion;
    setAutoSaveStatus('saving');
    saveToLocalStorage();

    var formData = new FormData(draftForm);
    var tokenInput = draftForm.querySelector('input[name="_token"]');
    var token = tokenInput ? tokenInput.value : '';

    activeAutoSavePromise = fetch(draftForm.action, {
        method: 'POST',
        body: formData,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token
        }
    })
    .then(function(res) {
        if (!res.ok) throw new Error('Auto-save response status ' + res.status);
        return res.json();
    })
    .then(function(data) {
        if (dirtyVersion === saveVersion) {
            isFormDirty = false;
            var timeLabel = data.formatted_time || new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            setAutoSaveStatus('saved', 'Auto-saved at ' + timeLabel);
            try {
                localStorage.removeItem(cdrStorageKey);
            } catch(e) {}
        }
    })
    .catch(function() {
        setAutoSaveStatus('local', 'Saved to browser cache');
    })
    .finally(function() {
        isAutoSaving = false;
        activeAutoSavePromise = null;
    });

    return activeAutoSavePromise;
}

function flushDraftBeforeNavigation() {
    clearTimeout(autoSaveTimer);
    var pending = activeAutoSavePromise ? activeAutoSavePromise : Promise.resolve();
    return pending.then(function() {
        if (isFormDirty) {
            return performAutoSave();
        }
    });
}

function scheduleAutoSave(delay) {
    dirtyVersion += 1;
    isFormDirty = true;
    setAutoSaveStatus('unsaved');
    saveToLocalStorage();
    clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(performAutoSave, delay || 2000);
}

if (draftForm && !isReadOnlyWorkspace) {
    draftForm.addEventListener('input', function(e) {
        if (e.target && e.target.form && e.target.form !== draftForm) return;
        scheduleAutoSave(2000);
    });

    draftForm.addEventListener('change', function(e) {
        if (e.target && e.target.form && e.target.form !== draftForm) return;
        scheduleAutoSave(1000);
    });

    draftForm.addEventListener('submit', function() {
        isSubmitting = true;
        isFormDirty = false;
        clearTimeout(autoSaveTimer);
        try {
            localStorage.removeItem(cdrStorageKey);
        } catch(e) {}
    });
}

if (frPhotoForm) {
    frPhotoForm.addEventListener('submit', function() {
        isSubmitting = true;
        clearTimeout(autoSaveTimer);
    });
}

// Periodic auto-save every 30 seconds if dirty
setInterval(function() {
    if (isFormDirty && !isAutoSaving) {
        performAutoSave();
    }
}, 30000);

// Warn if accidentally navigating away or refreshing with unsaved changes
window.addEventListener('beforeunload', function(e) {
    if (isFormDirty && !isSubmitting) {
        saveToLocalStorage();
        e.preventDefault();
        e.returnValue = 'You have unsaved changes in your CDR draft.';
        return 'You have unsaved changes in your CDR draft.';
    }
});
@endif
@endunless
</script>
@endpush
