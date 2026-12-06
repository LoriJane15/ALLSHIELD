<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Sign in — ALLSHIELD</title>
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">
    <link rel="shortcut icon" href="{{ asset('landing/img/allshield_crest_center.png') }}" />
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #0f172a;
            background: #ffffff;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .auth-layout {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.06fr);
            background: #ffffff;
        }

        /* Left Column: Clean Editorial Form Canvas */
        .auth-pane {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 2rem 3rem;
            background: #ffffff;
        }

        .auth-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.84rem;
            font-weight: 500;
            color: #64748b;
            text-decoration: none;
            transition: color 0.16s ease, transform 0.16s ease;
        }

        .back-link:hover {
            color: #002858;
            transform: translateX(-2px);
        }

        .back-link i {
            font-size: 1rem;
        }

        .auth-center {
            width: 100%;
            max-width: 380px;
            margin: auto;
            padding: 2rem 0;
        }

        .brand-mark {
            display: block;
            width: 172px;
            max-width: 100%;
            height: auto;
            margin-bottom: 2.25rem;
        }

        .auth-heading {
            font-size: 1.85rem;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: #0b1b34;
            margin: 0 0 0.45rem;
            line-height: 1.15;
        }

        .auth-heading .accent-dot {
            color: #d98200;
        }

        .auth-sub {
            font-size: 0.9rem;
            color: #64748b;
            margin: 0 0 2rem;
            line-height: 1.5;
        }

        .auth-notice {
            padding: 0.72rem 0.9rem;
            border-radius: 9px;
            font-size: 0.83rem;
            line-height: 1.45;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .auth-notice.is-info {
            background: #f0f6ff;
            border: 1px solid #cfe0fc;
            color: #1e3a8a;
        }

        .auth-notice.is-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .field {
            margin-bottom: 1.15rem;
        }

        .field label {
            display: block;
            font-size: 0.83rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.42rem;
        }

        .field-control {
            position: relative;
            display: flex;
            align-items: center;
        }

        .field-control input {
            width: 100%;
            height: 44px;
            padding: 0 0.9rem;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #ffffff;
            font-size: 0.92rem;
            color: #0f172a;
            font-family: inherit;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .field-control.has-toggle input {
            padding-right: 2.75rem;
        }

        .field-control input::placeholder {
            color: #94a3b8;
        }

        .field-control input:hover {
            border-color: #94a3b8;
        }

        .field-control input:focus {
            outline: none;
            border-color: #002858;
            box-shadow: 0 0 0 3px rgba(0, 40, 88, 0.1);
        }

        .toggle-pw {
            position: absolute;
            right: 6px;
            width: 34px;
            height: 34px;
            border: none;
            background: transparent;
            color: #64748b;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.08rem;
            cursor: pointer;
            transition: color 0.15s ease, background 0.15s ease;
        }

        .toggle-pw:hover {
            color: #002858;
            background: #f1f5f9;
        }

        .auth-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin: 0.9rem 0 1.5rem;
            font-size: 0.83rem;
        }

        .remember-check {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: #475569;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
        }

        .remember-check input {
            width: 15px;
            height: 15px;
            accent-color: #002858;
            cursor: pointer;
        }

        .forgot-btn {
            background: none;
            border: none;
            padding: 0;
            font-family: inherit;
            font-size: 0.83rem;
            font-weight: 600;
            color: #0b4da2;
            cursor: pointer;
            transition: color 0.15s ease;
        }

        .forgot-btn:hover {
            color: #002858;
            text-decoration: underline;
        }

        .submit-btn {
            width: 100%;
            height: 46px;
            border: none;
            border-radius: 9px;
            background: #002858;
            color: #ffffff;
            font-family: inherit;
            font-size: 0.92rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 1px 2px rgba(0, 24, 56, 0.16), 0 8px 20px -10px rgba(0, 40, 88, 0.55);
            transition: background 0.16s ease, transform 0.14s ease, box-shadow 0.16s ease;
        }

        .submit-btn:hover {
            background: #0b4da2;
            box-shadow: 0 2px 4px rgba(0, 24, 56, 0.18), 0 10px 24px -10px rgba(11, 77, 162, 0.55);
        }

        .submit-btn:active {
            transform: scale(0.99);
        }

        .submit-btn:disabled {
            opacity: 0.78;
            cursor: wait;
        }

        .forgot-note {
            margin-top: 1rem;
            padding: 0.75rem 0.9rem;
            border-radius: 9px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 0.8rem;
            color: #475569;
            line-height: 1.45;
        }

        .auth-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding-top: 1.25rem;
            border-top: 1px solid #f1f5f9;
            font-size: 0.76rem;
            color: #94a3b8;
        }

        /* Right Column: Clean Framed Landscape */
        .visual-pane {
            padding: 14px 14px 14px 0;
            background: #ffffff;
            display: flex;
        }

        .visual-frame {
            position: relative;
            flex: 1;
            border-radius: 18px;
            overflow: hidden;
            background-image: url("{{ asset('assets/images/auth/login-sunrise.jpg') }}?v=2");
            background-size: cover;
            background-position: center top;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 2.5rem;
        }

        .visual-frame::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                to top,
                rgba(8, 18, 36, 0.78) 0%,
                rgba(8, 18, 36, 0.28) 32%,
                rgba(8, 18, 36, 0) 60%
            );
            pointer-events: none;
        }

        .visual-caption {
            position: relative;
            z-index: 2;
            max-width: 480px;
        }

        .visual-rule {
            width: 32px;
            height: 3px;
            border-radius: 999px;
            background: #f59e0b;
            margin-bottom: 0.9rem;
        }

        .visual-quote {
            font-size: 1.18rem;
            font-weight: 600;
            line-height: 1.42;
            letter-spacing: -0.01em;
            color: #ffffff;
            margin: 0 0 0.45rem;
        }

        .visual-meta {
            font-size: 0.8rem;
            color: rgba(241, 245, 249, 0.78);
            margin: 0;
            letter-spacing: 0.01em;
        }

        @media (max-width: 991px) {
            .auth-layout {
                grid-template-columns: 1fr;
            }
            .visual-pane {
                display: none;
            }
            .auth-pane {
                padding: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <x-system-loader :min-display-ms="350" />

    <div class="auth-layout">
        <main class="auth-pane">
            <div class="auth-nav">
                <a href="{{ route('landing') }}" class="back-link">
                    <i class="mdi mdi-arrow-left"></i>
                    <span>Back to landing page</span>
                </a>
            </div>

            <div class="auth-center">
                <img src="{{ asset('landing/img/allshield_logo_horizontal.png') }}" alt="ALLSHIELD" class="brand-mark">

                <h1 class="auth-heading">Sign in<span class="accent-dot">.</span></h1>
                <p class="auth-sub">Enter your account credentials to continue.</p>

                @if (session('status'))
                    <div class="auth-notice is-info" role="status">
                        <i class="mdi mdi-information-outline" style="font-size: 1rem;"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="auth-notice is-error" role="alert">
                        <i class="mdi mdi-alert-circle-outline" style="font-size: 1rem;"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="loginForm">
                    @csrf
                    <div class="field">
                        <label for="username">Username</label>
                        <div class="field-control">
                            <input type="text"
                                   id="username"
                                   name="username"
                                   value="{{ old('username') }}"
                                   placeholder="Enter your username"
                                   required
                                   autofocus
                                   autocomplete="username">
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="field-control has-toggle">
                            <input type="password"
                                   id="password"
                                   name="password"
                                   placeholder="Enter your password"
                                   required
                                   autocomplete="current-password">
                            <button type="button"
                                    class="toggle-pw"
                                    id="togglePassword"
                                    aria-label="Show or hide password"
                                    title="Show/Hide password">
                                <i class="mdi mdi-eye-outline" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="auth-row">
                        <label class="remember-check">
                            <input type="checkbox" name="remember" @checked(old('remember'))>
                            <span>Keep me signed in</span>
                        </label>
                        <button type="button" class="forgot-btn" id="forgotPasswordTrigger">
                            Forgot password?
                        </button>
                    </div>

                    <button type="submit" class="submit-btn" id="loginSubmitBtn">
                        <span>Sign in</span>
                    </button>

                    <div id="forgotHelper" class="forgot-note" hidden>
                        Password resets are managed by your ALLSHIELD System Administrator. Contact your agency focal person for assistance.
                    </div>
                </form>
            </div>

            <footer class="auth-footer">
                <span>Province of Davao del Sur</span>
                <span>&copy; {{ date('Y') }} ALLSHIELD</span>
            </footer>
        </main>

        <aside class="visual-pane" aria-label="ALLSHIELD">
            <div class="visual-frame">
                <div class="visual-caption">
                    <div class="visual-rule"></div>
                    <p class="visual-quote">Strengthening Institutions and Empowering Localities Against Discrimination</p>
                    <p class="visual-meta">Province of Davao del Sur &middot; Official Inter-Agency Information System</p>
                </div>
            </div>
        </aside>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const togglePasswordIcon = document.getElementById('togglePasswordIcon');
            const forgotTrigger = document.getElementById('forgotPasswordTrigger');
            const forgotHelper = document.getElementById('forgotHelper');
            const loginForm = document.getElementById('loginForm');
            const loginSubmitBtn = document.getElementById('loginSubmitBtn');

            if (togglePassword && passwordInput && togglePasswordIcon) {
                togglePassword.addEventListener('click', function () {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    togglePasswordIcon.classList.toggle('mdi-eye-outline', !isPassword);
                    togglePasswordIcon.classList.toggle('mdi-eye-off-outline', isPassword);
                });
            }

            if (forgotTrigger && forgotHelper) {
                forgotTrigger.addEventListener('click', function () {
                    forgotHelper.hidden = !forgotHelper.hidden;
                });
            }

            if (loginForm && loginSubmitBtn) {
                loginForm.addEventListener('submit', function () {
                    loginSubmitBtn.disabled = true;
                    loginSubmitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i><span>Signing in...</span>';
                });
            }
        });
    </script>
</body>

</html>
