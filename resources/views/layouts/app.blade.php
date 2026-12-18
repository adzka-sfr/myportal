<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ATARA' }} · ATARA</title>
    <meta name="theme-color" content="#3A0B08">
    <link rel="icon" type="image/svg+xml" href="{{ asset('branding/atara-mark.svg') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}" aria-label="ATARA beranda"><img class="brand-mark" src="{{ asset('branding/atara-mark.svg') }}" alt=""><span>ATARA</span></a>
        @auth
            <nav class="topnav" aria-label="Navigasi utama">
                <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Portal</a>
                @if(auth()->user()->is_superadmin)
                    <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.*')])>Kelola pengguna</a>
                @endif
            </nav>
            <div class="account-menu">
                <span class="account-name">{{ auth()->user()->name }}</span>
                @if(auth()->user()->is_superadmin)<span class="role-pill">Superadmin</span>@endif
                <a @class(['button button-quiet button-small account-password-link', 'is-active' => request()->routeIs('account.password')]) href="{{ route('account.password') }}" title="Ubah kata sandi">Kata sandi</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-quiet button-small" type="submit">Keluar</button></form>
            </div>
        @endauth
    </header>

    <main class="page-shell {{ auth()->check() ? '' : 'page-shell-auth' }}">
        @if(session('notice'))<div class="notice notice-info" role="status">{{ session('notice') }}</div>@endif
        @if(session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div class="notice notice-error" role="alert"><strong>Periksa kembali isianmu.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
    <dialog class="confirm-dialog" id="form-confirm-dialog" aria-labelledby="form-confirm-title" aria-describedby="form-confirm-message">
        <div class="confirm-dialog-content">
            <h2 id="form-confirm-title">Konfirmasi tindakan</h2>
            <p id="form-confirm-message"></p>
            <div class="confirm-dialog-actions">
                <button class="button button-quiet" type="button" id="form-confirm-cancel">Batal</button>
                <button class="button button-primary" type="button" id="form-confirm-accept">Lanjutkan</button>
            </div>
        </div>
    </dialog>
    <footer class="site-footer"><span>ATARA</span><span>Portal aplikasi pribadi</span></footer>
    <div class="page-loader" id="page-loader" aria-hidden="true"><div class="page-loader-text"><img src="{{ asset('branding/atara-mark.svg') }}" alt=""></div></div>
    <script>
        (function () {
            var loader = document.getElementById('page-loader');
            var SHOW_DELAY = 300;
            var timer = null;
            var submitting = false;
            var confirmDialog = document.getElementById('form-confirm-dialog');
            var confirmMessage = document.getElementById('form-confirm-message');
            var pendingForm = null;
            var pendingSubmitter = null;
            var approvedForm = null;
            var show = function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    loader.setAttribute('aria-hidden', 'false');
                    loader.classList.add('is-active');
                }, SHOW_DELAY);
            };
            var hide = function () {
                clearTimeout(timer);
                submitting = false;
                loader.classList.remove('is-active');
                loader.setAttribute('aria-hidden', 'true');
            };
            window.addEventListener('pageshow', hide);
            document.addEventListener('click', function (e) {
                var a = e.target.closest && e.target.closest('a[href]');
                if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                if (a.target && a.target !== '_self' || a.hasAttribute('download')) return;
                var url = new URL(a.href, location.href);
                if (url.origin !== location.origin || url.protocol.indexOf('http') !== 0) return;
                if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
                show();
            });
            document.getElementById('form-confirm-cancel').addEventListener('click', function () {
                confirmDialog.close();
            });
            document.getElementById('form-confirm-accept').addEventListener('click', function () {
                var form = pendingForm;
                var submitter = pendingSubmitter;
                if (!form) { confirmDialog.close(); return; }
                if (!form.reportValidity()) return;
                pendingForm = null;
                pendingSubmitter = null;
                approvedForm = form;
                confirmDialog.close();
                if (submitter && submitter.form === form) form.requestSubmit(submitter);
                else form.requestSubmit();
            });
            confirmDialog.addEventListener('close', function () {
                pendingForm = null;
                pendingSubmitter = null;
            });
            confirmDialog.addEventListener('click', function (e) {
                if (e.target === confirmDialog) confirmDialog.close();
            });
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (e.defaultPrevented) return;
                if (form.matches('form[data-confirm]') && approvedForm !== form) {
                    e.preventDefault();
                    if (!confirmDialog.open) {
                        pendingForm = form;
                        pendingSubmitter = e.submitter;
                        var message = form.dataset.confirm;
                        var amount = form.elements.namedItem('amount');
                        if (amount) message = message.replace(/\{amount\}/g, amount.value);
                        confirmMessage.textContent = message;
                        confirmDialog.showModal();
                    }
                    return;
                }
                if (approvedForm === form) approvedForm = null;
                if (submitting) { e.preventDefault(); return; }
                submitting = true;
                show();
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
