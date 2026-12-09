{{-- Logout Confirmation Modal --}}
<style>
    html.shield-scroll-lock,
    body.shield-scroll-lock {
        overflow: hidden !important;
        touch-action: none;
    }

    .shield-logout-backdrop {
        position: fixed;
        inset: 0;
        z-index: 2050;
        background: rgba(8, 18, 36, 0.52);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
        overscroll-behavior: contain;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.18s ease, visibility 0.18s ease;
    }

    .shield-logout-backdrop.is-open {
        opacity: 1;
        visibility: visible;
    }

    .shield-logout-dialog {
        width: 100%;
        max-width: 400px;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 24px 48px -12px rgba(8, 18, 36, 0.28);
        overflow: hidden;
        transform: translateY(8px) scale(0.98);
        transition: transform 0.18s ease;
    }

    .shield-logout-backdrop.is-open .shield-logout-dialog {
        transform: translateY(0) scale(1);
    }

    .shield-logout-body {
        padding: 1.65rem 1.5rem 1.35rem;
        text-align: center;
    }

    .shield-logout-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #be123c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.55rem;
        margin-bottom: 1rem;
    }

    .shield-logout-title {
        font-size: 1.12rem;
        font-weight: 800;
        color: #002858;
        margin: 0 0 0.4rem;
        letter-spacing: -0.015em;
    }

    .shield-logout-text {
        font-size: 0.85rem;
        color: #64748b;
        margin: 0;
        line-height: 1.5;
    }

    .shield-logout-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.6rem;
        padding: 0.95rem 1.35rem;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }

    .shield-logout-btn {
        flex: 1;
        height: 40px;
        border-radius: 10px;
        font-size: 0.84rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        transition: all 0.15s ease;
    }

    .shield-logout-btn.is-cancel {
        background: #ffffff;
        color: #334155;
        border: 1.5px solid #cbd5e1;
    }

    .shield-logout-btn.is-cancel:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .shield-logout-btn.is-confirm {
        background: #be123c;
        color: #ffffff;
        border: 1.5px solid #be123c;
    }

    .shield-logout-btn.is-confirm:hover {
        background: #9f1239;
        border-color: #9f1239;
    }
</style>

<div id="shieldLogoutModal"
     class="shield-logout-backdrop"
     role="alertdialog"
     aria-modal="true"
     aria-labelledby="shieldLogoutTitle"
     aria-describedby="shieldLogoutDesc"
     aria-hidden="true">
    <div class="shield-logout-dialog">
        <div class="shield-logout-body">
            <div class="shield-logout-icon">
                <i class="mdi mdi-power"></i>
            </div>
            <h2 id="shieldLogoutTitle" class="shield-logout-title">Sign out of ALLSHIELD?</h2>
            <p id="shieldLogoutDesc" class="shield-logout-text">
                Are you sure you want to log out? You will need to sign in again to access your workspace.
            </p>
        </div>
        <div class="shield-logout-footer">
            <button type="button" class="shield-logout-btn is-cancel" id="shieldLogoutCancel">
                Cancel
            </button>
            <button type="button" class="shield-logout-btn is-confirm" id="shieldLogoutConfirm">
                <i class="mdi mdi-logout"></i>
                <span>Yes, Logout</span>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('shieldLogoutModal');
    var cancelBtn = document.getElementById('shieldLogoutCancel');
    var confirmBtn = document.getElementById('shieldLogoutConfirm');
    var pendingForm = null;

    if (!modal || !cancelBtn || !confirmBtn) return;

    function openModal(form) {
        pendingForm = form;
        Array.prototype.slice.call(document.querySelectorAll('[data-topbar-dropdown]')).forEach(function (root) {
            root.classList.remove('show');
            var trigger = root.querySelector('[data-topbar-trigger]');
            var menu = root.querySelector('[data-topbar-menu]');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
            if (menu) menu.classList.remove('show');
        });
        var scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
        if (scrollbarWidth > 0) {
            document.body.style.paddingRight = scrollbarWidth + 'px';
        }
        document.documentElement.classList.add('shield-scroll-lock');
        document.body.classList.add('shield-scroll-lock');
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        cancelBtn.focus();
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.documentElement.classList.remove('shield-scroll-lock');
        document.body.classList.remove('shield-scroll-lock');
        document.body.style.paddingRight = '';
        pendingForm = null;
    }

    Array.prototype.slice.call(document.querySelectorAll('form[data-logout-form]')).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.logoutConfirmed === '1') return;
            event.preventDefault();
            openModal(form);
        });
    });

    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });

    confirmBtn.addEventListener('click', function () {
        if (!pendingForm) return;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i><span>Logging out...</span>';
        pendingForm.dataset.logoutConfirmed = '1';
        pendingForm.submit();
    });

    window.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });
});
</script>
