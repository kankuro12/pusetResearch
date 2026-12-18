<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Admin Login</title>
    <style>
        :root {
            --paper: #f4f1eb;
            --surface: #fffdf9;
            --muted-surface: #f8f5ef;
            --ink: #1e2823;
            --muted: #5c6a62;
            --line: #dcd6cb;
            --line-strong: #c7c0b3;
            --accent: #9e3f4b;
            --accent-hover: #82323d;
        }
        html, body {
            height: 100%;
            font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            background: var(--paper);
            color: var(--ink);
            -webkit-font-smoothing: antialiased;
            color-scheme: light;
            scrollbar-width: thin;
            scrollbar-color: var(--line-strong) var(--paper);
        }
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb {
            background-color: #c9c2b5;
            border: 2px solid transparent;
            background-clip: padding-box;
            border-radius: 999px;
        }
        ::-webkit-scrollbar-thumb:hover { background-color: #a9a193; background-clip: padding-box; }
        .center-wrap {
            min-height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .card-login {
            width: 100%;
            max-width: 430px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 32px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }
        .brand h3 {
            margin: 0 0 3px;
            font-size: 22px;
            font-weight: 650;
            letter-spacing: -0.02em;
            color: var(--ink);
        }
        .lead {
            color: var(--muted);
            font-size: 14px;
            margin: 0;
        }
        .form-group {
            position: relative;
        }
        .form-control {
            padding: 11px 44px;
            height: auto;
            min-height: 44px;
            border-radius: 9px;
            border: 1px solid var(--line-strong);
            background: var(--surface);
            color: var(--ink);
            font-size: 14px;
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }
        .form-control::placeholder {
            color: #8c968f;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(158, 63, 75, 0.14);
            border-color: var(--accent);
            outline: none;
            background: #fff;
        }
        .input-icon {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            opacity: 0.85;
            pointer-events: none;
        }
        .toggle-password {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            padding: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border-radius: 7px;
        }
        .toggle-password:hover {
            background: var(--muted-surface);
        }
        .toggle-password svg {
            width: 19px;
            height: 19px;
            color: var(--muted);
        }
        .btn-gradient {
            background: var(--accent);
            border: 1px solid var(--accent);
            color: #fff;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: background-color 160ms ease, border-color 160ms ease;
        }
        .btn-gradient:hover {
            background: var(--accent-hover);
            border-color: var(--accent-hover);
        }
        .small-link {
            color: var(--muted);
            font-size: 13px;
        }
        .small-link:hover {
            color: var(--accent);
        }
        .alert {
            border-radius: 10px;
            font-size: 13.5px;
        }
        .captcha-wrap {
            margin: 12px 0 8px;
        }
        .card-login .text-center.mt-4 {
            color: var(--muted);
        }
        @media (max-width: 575px) {
            .card-login { padding: 22px; }
            .brand h3 { font-size: 20px; }
        }
    </style>
</head>

<body>
    <div class="center-wrap">
        <div class="card-login">
            <div class="brand">
                <div>
                    <h3>Admin Portal</h3>
                    <div class="lead">Sign in to manage your application</div>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form action="{{ Route('admin.login') }}" method="POST">
                @csrf
                <div class="form-group mb-3">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5z" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <input type="email" class="form-control" id="email" name="{{ $loginInfo['u'] }}" placeholder="Email" required>
                </div>

                <div class="form-group mb-3">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="11" width="18" height="9" rx="2" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 11V8a5 5 0 0110 0v3" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <input type="password" class="form-control" id="password" name="{{ $loginInfo['p'] }}" placeholder="Password" required>
                    <button type="button" class="toggle-password" id="toggleAdminPassword" aria-label="Show password" title="Show password">
                         <!-- eye icon (initial: closed eye) -->
                         <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                     </button>
                </div>

                <div class="captcha-wrap">
                    {!! app('captcha')->display(['data-callback' => 'onAdminRecaptchaSuccess', 'data-expired-callback' => 'onAdminRecaptchaExpired', 'data-error-callback' => 'onAdminRecaptchaError']) !!}
                    @if ($errors->has('g-recaptcha-response'))
                        <div class="text-danger small mt-1">{{ $errors->first('g-recaptcha-response') }}</div>
                    @endif
                </div>

                <div class="d-flex align-items-center justify-content-between mt-3">
                    <div>
                        <a href="#" class="small-link">Forgot password?</a>
                    </div>
                    <div>
                        <button type="submit" id="adminLoginBtn" class="btn btn-gradient" disabled style="opacity:0.6; cursor:not-allowed;">Login</button>
                    </div>
                </div>
            </form>
            <div class="text-center mt-4 small-link">Powered by {{config('app.name')}}</div>
        </div>
    </div>

    {!! app('captcha')->renderJs() !!}
    <script>
        console.log('Admin login reCAPTCHA callbacks loaded');

        // Expose toggle function and attach after DOM ready to avoid reference errors
        function _toggleAdminPasswordImpl() {
            const pwd = document.getElementById('password');
            const btn = document.getElementById('toggleAdminPassword');
            if (!pwd || !btn) return;

            if (pwd.type === 'password') {
                pwd.type = 'text';
                btn.setAttribute('aria-label', 'Hide password');
                btn.setAttribute('title', 'Hide password');
                btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            } else {
                pwd.type = 'password';
                btn.setAttribute('aria-label', 'Show password');
                btn.setAttribute('title', 'Show password');
                btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="11" width="18" height="9" rx="2" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 11V8a5 5 0 0110 0v3" stroke="#94A3B8" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            }
        }

        window.toggleAdminPassword = function(){ _toggleAdminPasswordImpl(); };

        document.addEventListener('DOMContentLoaded', function(){
            const btn = document.getElementById('toggleAdminPassword');
            if (btn) btn.addEventListener('click', _toggleAdminPasswordImpl);
        });

        function enableAdminLoginButton() {
            const btn = document.getElementById('adminLoginBtn');
            if (btn) {
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.style.cursor = 'pointer';
            }
        }

        function disableAdminLoginButton() {
            const btn = document.getElementById('adminLoginBtn');
            if (btn) {
                btn.disabled = true;
                btn.style.opacity = '0.6';
                btn.style.cursor = 'not-allowed';
            }
        }

        window.onAdminRecaptchaSuccess = function(response) {
            console.log('Admin reCAPTCHA success', response);
            enableAdminLoginButton();
        };

        window.onAdminRecaptchaExpired = function() {
            console.log('Admin reCAPTCHA expired');
            disableAdminLoginButton();
        };

        window.onAdminRecaptchaError = function() {
            console.log('Admin reCAPTCHA error');
            disableAdminLoginButton();
        };
    </script>
</body>

</html>
