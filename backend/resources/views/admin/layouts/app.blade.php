<!DOCTYPE html>
<html lang="id" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('admin-assets/images/favicon-maxmede.png') }}" type="image/png">
    <title>@yield('title', 'Dashboard') - {{ $storeName }} Admin</title>

    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/font-awesome.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/linearicon.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/themify.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/feather-icon.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/scrollbar.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/animate.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-assets/css/style.css') }}">
    <style>
        .table-image img { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; }
        .theme-table td ul { display: flex; gap: 12px; justify-content: center; margin: 0; padding: 0; }
        .theme-table td ul li { list-style: none; }
        .theme-table td ul li button { border: 0; background: none; padding: 0; }
        .theme-table td ul li .ri-eye-line { color: #9e65c2; }
        .theme-table td ul li .ri-pencil-line { color: #747dc6; }
        .theme-table td ul li .ri-delete-bin-line { color: #ef3f3e; }
        .filter-bar .form-control, .filter-bar .form-select { min-height: 40px; }
        .pagination { margin-top: 20px; justify-content: flex-end; }
        .page-item.active .page-link { background-color: var(--theme-color, #4b481d); border-color: var(--theme-color, #4b481d); }
        .page-link { color: var(--theme-color, #4b481d); }
        .gallery-thumb { position: relative; display: inline-block; margin: 0 8px 8px 0; }
        .gallery-thumb img { width: 90px; height: 90px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; }
        .gallery-thumb button { position: absolute; top: -6px; right: -6px; border-radius: 50%; width: 22px; height: 22px; padding: 0; line-height: 1; }
    </style>
    @stack('styles')
</head>

<body>
    <div class="tap-top"><span class="lnr lnr-chevron-up"></span></div>

    <div class="page-wrapper compact-wrapper" id="pageWrapper">
        @include('admin.partials.header')

        <div class="page-body-wrapper">
            @include('admin.partials.sidebar')

            <div class="page-body">
                <div class="container-fluid">
                    @include('admin.partials.alerts')
                    @yield('content')
                </div>

                <div class="container-fluid">
                    <footer class="footer">
                        <div class="row">
                            <div class="col-md-12 footer-copyright text-center">
                                <p class="mb-0">Copyright {{ date('Y') }} &copy; {{ $storeName }}</p>
                            </div>
                        </div>
                    </footer>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal logout --}}
    <div class="modal fade" id="logoutModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body">
                    <h5 class="modal-title">Keluar</h5>
                    <p>Yakin ingin keluar dari backend?</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="button-box">
                        <button type="button" class="btn btn--no" data-bs-dismiss="modal">Tidak</button>
                        <form method="POST" action="{{ route('admin.logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn--yes btn-primary">Ya</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal konfirmasi hapus (dipakai semua tombol .btn-delete) --}}
    <div class="modal fade theme-modal remove-coupon" id="deleteModal" aria-hidden="true" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header d-block text-center">
                    <h5 class="modal-title w-100">Yakin hapus?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <div class="modal-body">
                    <div class="remove-box">
                        <p id="deleteModalText">Data yang dihapus tidak bisa dikembalikan.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-animation btn-md fw-bold" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" id="deleteForm">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-animation btn-md fw-bold">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('admin-assets/js/jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/icons/feather-icon/feather-icon.js') }}"></script>
    <script src="{{ asset('admin-assets/js/scrollbar/simplebar.js') }}"></script>
    <script src="{{ asset('admin-assets/js/scrollbar/custom.js') }}"></script>
    <script src="{{ asset('admin-assets/js/config.js') }}"></script>
    <script src="{{ asset('admin-assets/js/customizer.js') }}"></script>
    <script src="{{ asset('admin-assets/js/sidebar-menu.js') }}"></script>
    <script src="{{ asset('admin-assets/js/select2.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/sidebareffect.js') }}"></script>
    <script src="{{ asset('admin-assets/js/script.js') }}"></script>
    <script>
        $(function () {
            $('.js-select2').select2({ width: '100%' });

            $(document).on('click', '.btn-delete', function (e) {
                e.preventDefault();
                $('#deleteForm').attr('action', $(this).data('url'));
                $('#deleteModalText').text($(this).data('text') || 'Data yang dihapus tidak bisa dikembalikan.');
                new bootstrap.Modal(document.getElementById('deleteModal')).show();
            });
        });
    </script>
    @stack('scripts')
</body>

</html>
