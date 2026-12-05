<div class="page-header">
    <div class="header-wrapper m-0">
        <div class="header-logo-wrapper p-0">
            <div class="logo-wrapper">
                <a href="{{ route('admin.dashboard') }}">
                    <img class="img-fluid main-logo" src="{{ asset('admin-assets/images/logo/maxmede.png') }}" alt="logo">
                    <img class="img-fluid white-logo" src="{{ asset('admin-assets/images/logo/maxmede-white.png') }}" alt="logo">
                </a>
            </div>
            <div class="toggle-sidebar">
                <i class="status_toggle middle sidebar-toggle" data-feather="align-center"></i>
                <a href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('admin-assets/images/logo/maxmede.png') }}" class="img-fluid" alt="">
                </a>
            </div>
        </div>

        <form class="form-inline search-full" action="{{ route('admin.products.index') }}" method="get">
            <div class="form-group w-100">
                <div class="Typeahead Typeahead--twitterUsers">
                    <div class="u-posRelative">
                        <input class="demo-input Typeahead-input form-control-plaintext w-100" type="text"
                            placeholder="Cari produk (nama / SKU) lalu Enter..." name="q">
                        <i class="close-search" data-feather="x"></i>
                    </div>
                </div>
            </div>
        </form>

        <div class="nav-right col-6 pull-right right-header p-0">
            <ul class="nav-menus">
                <li>
                    <span class="header-search"><i class="ri-search-line"></i></span>
                </li>
                <li class="onhover-dropdown">
                    <div class="notification-box">
                        <i class="ri-notification-line"></i>
                        @if ($pendingOrders > 0)
                            <span class="badge rounded-pill badge-theme">{{ $pendingOrders }}</span>
                        @endif
                    </div>
                    <ul class="notification-dropdown onhover-show-div">
                        <li>
                            <i class="ri-notification-line"></i>
                            <h6 class="f-18 mb-0">Notifikasi</h6>
                        </li>
                        <li>
                            <p><i class="fa fa-circle me-2 font-primary"></i>{{ $pendingOrders }} pesanan menunggu diproses</p>
                        </li>
                        <li>
                            <a class="btn btn-primary" href="{{ route('admin.orders.index', ['status' => 'pending']) }}">Lihat pesanan</a>
                        </li>
                    </ul>
                </li>
                <li>
                    <div class="mode"><i class="ri-moon-line"></i></div>
                </li>
                <li class="profile-nav onhover-dropdown pe-0 me-0">
                    <div class="media profile-media">
                        <img class="user-profile rounded-circle" src="{{ auth()->user()->avatarUrl() }}" alt="">
                        <div class="user-name-hide media-body">
                            <span>{{ auth()->user()->name }}</span>
                            <p class="mb-0 font-roboto">{{ ucfirst(auth()->user()->role) }}<i class="middle ri-arrow-down-s-line"></i></p>
                        </div>
                    </div>
                    <ul class="profile-dropdown onhover-show-div">
                        <li>
                            <a href="{{ route('admin.orders.index') }}"><i data-feather="archive"></i><span>Pesanan</span></a>
                        </li>
                        <li>
                            <a href="{{ route('admin.profile.edit') }}"><i data-feather="user"></i><span>Profil Saya</span></a>
                        </li>
                        @if (auth()->user()->isAdmin())
                            <li>
                                <a href="{{ route('admin.settings.edit') }}"><i data-feather="settings"></i><span>Pengaturan</span></a>
                            </li>
                        @endif
                        <li>
                            <a data-bs-toggle="modal" data-bs-target="#logoutModal" href="javascript:void(0)">
                                <i data-feather="log-out"></i><span>Keluar</span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>
