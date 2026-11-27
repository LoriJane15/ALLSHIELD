<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Login — SHIELD</title>
    <link rel="stylesheet" href="{{ asset('assets/vendors/feather/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/ti-icons/css/themify-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/vertical-layout-light/style.css') }}">
    <link rel="shortcut icon" href="{{ asset('landing/img/allshield_crest_center.png') }}" />
    <style>
        .back-to-landing {
            color: #6c757d;
            font-size: 0.9rem;
            transition: all 0.2s ease-in-out;
            text-decoration: none;
        }
        .back-to-landing:hover {
            color: #4B49AC;
            text-decoration: none;
            transform: translateX(-3px);
        }
        .password-toggle-btn {
            cursor: pointer;
            user-select: none;
        }
        .password-toggle-btn:hover i {
            color: #4B49AC !important;
        }
    </style>
</head>

<body class="sidebar-icon-only">
    <x-system-loader :min-display-ms="350" />
    <div class="container-scroller">
        <div class="container-fluid page-body-wrapper full-page-wrapper">
            <div class="content-wrapper d-flex align-items-stretch auth auth-img-bg">
                <div class="row flex-grow">
                    <div class="col-lg-6 d-flex align-items-center justify-content-center">
                        <div class="auth-form-transparent text-left p-3">
                            <div class="mb-4">
                                <a href="{{ route('landing') }}" class="back-to-landing d-inline-flex align-items-center font-weight-medium">
                                    <i class="ti-arrow-left mr-2 font-weight-bold"></i> Back to Landing Page
                                </a>
                            </div>

                            <div class="brand-logo">
                                <img src="{{ asset('landing/img/allshield_logo_horizontal.png') }}" alt="ALLSHIELD" style="width: 210px; max-width: 100%; height: auto;">
                            </div>
                            <h2 class="font-weight-bold">Login<span class="text-warning">.</span></h2>
                            <h5 class="font-weight-light">Happy to see you again!</h5>

                            @if (session('status'))
                                <div class="alert alert-info">{{ session('status') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger">{{ $errors->first() }}</div>
                            @endif

                            <form class="pt-3" method="POST" action="{{ route('login') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend bg-transparent">
                                            <span class="input-group-text bg-transparent border-right-0">
                                                <i class="ti-user text-primary"></i>
                                            </span>
                                        </div>
                                        <input type="text" class="form-control form-control-lg border-left-0"
                                               id="username" name="username" value="{{ old('username') }}"
                                               placeholder="username" required autofocus autocomplete="username">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="password">Password</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend bg-transparent">
                                            <span class="input-group-text bg-transparent border-right-0">
                                                <i class="ti-lock text-primary"></i>
                                            </span>
                                        </div>
                                        <input type="password" class="form-control form-control-lg border-left-0 border-right-0"
                                               id="password" name="password" placeholder="password"
                                               required autocomplete="current-password">
                                        <div class="input-group-append bg-transparent">
                                            <span class="input-group-text bg-transparent border-left-0 password-toggle-btn"
                                                  id="togglePassword" role="button" tabindex="0" title="Show/Hide password">
                                                <i class="fa fa-eye text-primary" id="togglePasswordIcon"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="my-2 d-flex justify-content-between align-items-center">
                                    <div class="form-check">
                                        <label class="form-check-label text-muted">
                                            <input type="checkbox" class="form-check-input" name="remember"> Keep me signed in
                                        </label>
                                    </div>
                                    <a href="#" class="auth-link text-black">Forgot password?</a>
                                </div>
                                <div class="my-2">
                                    <button type="submit" class="btn btn-block btn-primary btn-lg font-weight-medium auth-form-btn">LOGIN</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="col-lg-6 login-half-bg d-flex flex-row">
                        <p class="text-white font-weight-medium text-center flex-grow align-self-end">
                            Copyright &copy; {{ date('Y') }} All rights reserved.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/vendors/js/vendor.bundle.base.js') }}"></script>
    <script src="{{ asset('assets/js/off-canvas.js') }}"></script>
    <script src="{{ asset('assets/js/hoverable-collapse.js') }}"></script>
    <script src="{{ asset('assets/js/template.js') }}"></script>
    <script src="{{ asset('assets/js/settings.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const togglePasswordIcon = document.getElementById('togglePasswordIcon');

            if (togglePassword && passwordInput && togglePasswordIcon) {
                function togglePasswordVisibility() {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    togglePasswordIcon.classList.toggle('fa-eye', !isPassword);
                    togglePasswordIcon.classList.toggle('fa-eye-slash', isPassword);
                }

                togglePassword.addEventListener('click', togglePasswordVisibility);
                togglePassword.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        togglePasswordVisibility();
                    }
                });
            }
        });
    </script>
</body>

</html>
