<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ config('app.name') }} @yield('title', 'Author Portal')</title>

    <link rel="stylesheet" href="{{ asset('asset/back/css/index.css') }}?v={{ filemtime(public_path('asset/back/css/index.css')) }}">
    <link rel="stylesheet" href="{{ asset('asset/client/index.css') }}?v={{ filemtime(public_path('asset/client/index.css')) }}">
    @php
        $general = getGeneralLayout();
    @endphp
    <link rel="icon" type="image/x-icon" href="{{ asset($general->fav) }}">
    @yield('css')
</head>

<body>
    @php
        $user = Auth::user();
    @endphp

    <div class="client-layout">
        @include('client.sidebar')
        <div class="client-sidebar-backdrop" id="clientSidebarBackdrop"></div>

        <div class="client-main">
            <header class="client-topbar">
                <div class="client-topbar-left">
                    <button type="button" class="client-menu-toggle d-lg-none" id="clientSidebarToggle"
                        aria-label="Open navigation" aria-controls="clientSidebar" aria-expanded="false">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="client-breadcrumb">
                        <a href="{{ route('client.index') }}">Dashboard</a>
                        @yield('header-link')
                    </div>
                </div>
                <div class="client-toolbar">
                    @yield('toolbar')
                </div>
            </header>

            <main class="client-content">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"
        integrity="sha512-VEd+nq25CkR676O+pLBnDW09R7VQX9Mdiij052gVCp5yVH3jGtH70Ho/UUv4mJDsEdTvqRCFZg0NKGiojGnUCw=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.6.7/axios.min.js"
        integrity="sha512-NQfB/bDaB8kaSXF8E77JjhHG5PM6XVRxvHzkZiwl3ddWCEPBa23T76MuWSwAJdMGJnmQqM0VeY9kFszsrBEFrQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote.min.js"></script>
    <script src="{{ asset('asset/back/plugins/drophify/js/dropify.min.js') }}"></script>

    @include('admin.layout.jshelper')
    <script>
        $(document).ready(function() {
            $('.photo').dropify();
            $('.note').summernote({
                tabsize: 2,
                height: 200,
            });
            var activeNavId = @json($__env->yieldContent('active'));
            if (activeNavId) {
                $('#' + activeNavId).addClass('active');
            }
            $('.tool-bar .btn, .client-toolbar .btn').addClass('btn-sm');
        });

        (function() {
            var sidebar = document.getElementById('clientSidebar');
            var backdrop = document.getElementById('clientSidebarBackdrop');
            var toggle = document.getElementById('clientSidebarToggle');
            var closeBtn = document.getElementById('clientSidebarClose');
            if (!sidebar) return;

            function openSidebar() {
                sidebar.classList.add('open');
                if (backdrop) backdrop.classList.add('show');
                document.body.classList.add('client-sidebar-open');
                if (toggle) toggle.setAttribute('aria-expanded', 'true');
            }

            function closeSidebar() {
                sidebar.classList.remove('open');
                if (backdrop) backdrop.classList.remove('show');
                document.body.classList.remove('client-sidebar-open');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            }

            if (toggle) toggle.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (backdrop) backdrop.addEventListener('click', closeSidebar);
            sidebar.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', closeSidebar);
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeSidebar();
            });
        })();
    </script>
    @yield('js')
</body>

</html>
