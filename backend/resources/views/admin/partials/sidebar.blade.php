@php
    $isAdmin = auth()->user()->isAdmin();
    // [label, icon, route | submenu[], pola route aktif, khusus admin]
    $menu = [
        ['Dashboard', 'ri-home-line', 'admin.dashboard', 'admin.dashboard', false],
        ['Produk', 'ri-store-3-line', [['Daftar Produk', 'admin.products.index'], ['Tambah Produk', 'admin.products.create']], 'admin.products.*', false],
        ['Kategori', 'ri-list-check-2', [['Daftar Kategori', 'admin.categories.index'], ['Tambah Kategori', 'admin.categories.create']], 'admin.categories.*', false],
        ['Brand', 'ri-price-tag-3-line', [['Daftar Brand', 'admin.brands.index'], ['Tambah Brand', 'admin.brands.create']], 'admin.brands.*', false],
        ['Banner Slider', 'ri-image-2-line', [['Main Slider', 'admin.banners.index', ['type' => 'main']], ['Special Promotion', 'admin.banners.index', ['type' => 'promo']]], 'admin.banners.*', false],
        ['Pesan Promosi', 'ri-megaphone-line', [['Daftar Pesan', 'admin.announcements.index'], ['Tambah Pesan', 'admin.announcements.create']], 'admin.announcements.*', false],
        ['Popup Promosi', 'ri-window-line', [['Daftar Popup', 'admin.popups.index'], ['Tambah Popup', 'admin.popups.create']], 'admin.popups.*', false],
        ['Receipt', 'ri-movie-2-line', [['Daftar Video Resep', 'admin.recipes.index'], ['Tambah Video Resep', 'admin.recipes.create']], 'admin.recipes.*', false],
        ['Flash Sale', 'ri-flashlight-line', [['Daftar Flash Sale', 'admin.flash-sales.index'], ['Buat Flash Sale', 'admin.flash-sales.create']], 'admin.flash-sales.*', false],
        ['Pesanan', 'ri-archive-line', 'admin.orders.index', 'admin.orders.*', false],
        ['Ulasan Produk', 'ri-star-line', 'admin.reviews.index', 'admin.reviews.*', false],
        ['Users', 'ri-user-3-line', [['Semua User', 'admin.users.index'], ['Tambah User', 'admin.users.create']], 'admin.users.*', true],
        ['Kupon', 'ri-coupon-2-line', [['Daftar Kupon', 'admin.coupons.index'], ['Buat Kupon', 'admin.coupons.create']], 'admin.coupons.*', true],
        ['Pajak', 'ri-percent-line', 'admin.taxes.index', 'admin.taxes.*', true],
        ['Pengaturan', 'ri-settings-line', [['Pengaturan Toko', 'admin.settings.edit'], ['Profil Saya', 'admin.profile.edit']], 'admin.settings.*', true],
    ];
@endphp
<div class="sidebar-wrapper">
    <div id="sidebarEffect"></div>
    <div>
        <div class="logo-wrapper logo-wrapper-center">
            <a href="{{ route('admin.dashboard') }}">
                <img class="img-fluid for-white" src="{{ asset('admin-assets/images/logo/maxmede-white.png') }}" alt="logo">
            </a>
            <div class="back-btn"><i class="fa fa-angle-left"></i></div>
            <div class="toggle-sidebar"><i class="ri-apps-line status_toggle middle sidebar-toggle"></i></div>
        </div>
        <div class="logo-icon-wrapper">
            <a href="{{ route('admin.dashboard') }}">
                <img class="img-fluid main-logo main-white" src="{{ asset('admin-assets/images/logo/maxmede-white.png') }}" alt="logo">
                <img class="img-fluid main-logo main-dark" src="{{ asset('admin-assets/images/logo/maxmede-icon.png') }}" alt="logo">
            </a>
        </div>
        <nav class="sidebar-main">
            <div class="left-arrow" id="left-arrow"><i data-feather="arrow-left"></i></div>

            <div id="sidebar-menu">
                <ul class="sidebar-links" id="simple-bar">
                    <li class="back-btn"></li>

                    @foreach ($menu as [$label, $icon, $target, $pattern, $adminOnly])
                        @continue($adminOnly && ! $isAdmin)
                        @php $active = request()->routeIs($pattern); @endphp
                        <li class="sidebar-list">
                            @if (is_array($target))
                                <a class="linear-icon-link sidebar-link sidebar-title {{ $active ? 'active' : '' }}" href="javascript:void(0)">
                                    <i class="{{ $icon }}"></i><span>{{ $label }}</span>
                                </a>
                                <ul class="sidebar-submenu" @if ($active) style="display:block" @endif>
                                    @foreach ($target as $sub)
                                        @php
                                            [$subLabel, $subRoute] = $sub;
                                            $subParams = $sub[2] ?? [];
                                            $subActive = request()->routeIs($subRoute)
                                                && collect($subParams)->every(fn ($v, $k) => request()->route($k) === $v);
                                        @endphp
                                        <li><a href="{{ route($subRoute, $subParams) }}" class="{{ $subActive ? 'active' : '' }}">{{ $subLabel }}</a></li>
                                    @endforeach
                                </ul>
                            @else
                                <a class="sidebar-link sidebar-title link-nav {{ $active ? 'active' : '' }}" href="{{ route($target) }}">
                                    <i class="{{ $icon }}"></i><span>{{ $label }}</span>
                                </a>
                            @endif
                        </li>
                    @endforeach

                    @unless ($isAdmin)
                        <li class="sidebar-list">
                            <a class="sidebar-link sidebar-title link-nav" href="{{ route('admin.profile.edit') }}">
                                <i class="ri-user-settings-line"></i><span>Profil Saya</span>
                            </a>
                        </li>
                    @endunless
                </ul>
            </div>

            <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
        </nav>
    </div>
</div>
