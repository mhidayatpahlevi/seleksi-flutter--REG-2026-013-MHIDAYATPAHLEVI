<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | E-Presensi</title>
    <link rel="stylesheet" href="{{ asset('sbadmin2/vendor/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('sbadmin2/css/sb-admin-2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/sweetalert2/sweetalert2.min.css') }}">
    @stack('styles')
</head>
<body id="page-top" class="text-gray-800 @guest bg-gradient-primary @endguest">
@guest
    @yield('content')
@else
<div id="wrapper">
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
        <li>
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="{{ route('dashboard') }}">
                <span class="sidebar-brand-icon"><i class="fas fa-fingerprint"></i></span>
                <span class="sidebar-brand-text mx-2">E-Presensi</span>
            </a>
        </li>
        <li class="sidebar-divider mx-3"></li>
        @can('admin')
            @foreach(['admin.dashboard'=>['tachometer-alt','Dashboard'], 'pegawai.index'=>['users','Data pegawai'], 'admin.unit.index'=>['building','Unit kerja'], 'admin.jam'=>['clock','Jam kerja'], 'admin.riwayat'=>['history','Riwayat absen'], 'admin.rekap'=>['calendar-alt','Rekap bulanan']] as $route=>[$icon,$label])
                <li class="nav-item @if(request()->routeIs($route === 'pegawai.index' ? 'pegawai.*' : $route)) active @endif">
                    <a class="nav-link" href="{{ route($route) }}"><i class="fas fa-fw fa-{{ $icon }}"></i> <span>{{ $label }}</span></a>
                </li>
            @endforeach
            <li class="nav-item">
                <form method="post" action="{{ route('absen.buka') }}" data-confirm="Buka mode absen NIP?" data-detail="Akun admin akan keluar. Gunakan perangkat ini di lokasi yang diawasi." data-action="Buka mode absen">
                    @csrf
                    <button class="nav-link bg-transparent border-0" type="submit"><i class="fas fa-fw fa-fingerprint"></i> <span>Absen NIP</span></button>
                </form>
            </li>
        @else
        @foreach(['dashboard'=>['tachometer-alt','Dashboard'], 'riwayat'=>['history','Riwayat'], 'profil'=>['user','Profil']] as $route=>[$icon,$label])
            <li class="nav-item @if(request()->routeIs($route)) active @endif">
                <a class="nav-link" href="{{ route($route) }}">
                    <i class="fas fa-fw fa-{{ $icon }}"></i> <span>{{ $label }}</span>
                </a>
            </li>
        @endforeach
        @endcan
        <li class="text-center d-none d-md-block mt-3">
            <button id="sidebarToggle" class="rounded-circle border-0" aria-label="Ubah ukuran menu"></button>
        </li>
    </ul>
    <div id="content-wrapper" class="d-flex flex-column" style="min-width:0">
        <div id="content">
            <nav class="navbar flex-nowrap navbar-light bg-white topbar mb-4 shadow-sm">
                <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle" aria-label="Buka atau tutup menu"><i class="fa fa-bars"></i></button>
                <span class="d-none d-md-inline">{{ now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span>
                @can('admin')
                    <span class="ml-auto text-truncate" style="min-width:0">Admin · {{ auth()->user()->name }}</span>
                @else
                <a href="{{ route('profil') }}" class="ml-auto text-gray-800 text-truncate">{{ auth()->user()->name }}</a>
                @endcan
                <form action="{{ route('logout') }}" method="post" class="ml-2">
                    @csrf
                    <button class="btn btn-link text-nowrap"><i class="fas fa-sign-out-alt"></i> Keluar</button>
                </form>
            </nav>
            <main class="container-fluid pb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <h1 class="h3 my-2">@yield('title')</h1>
                    @yield('actions')
                </div>
                @yield('content')
            </main>
        </div>
    </div>
</div>
@endguest
<script src="{{ asset('sbadmin2/vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('sbadmin2/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('sbadmin2/vendor/jquery-easing/jquery.easing.min.js') }}"></script>
<script src="{{ asset('sbadmin2/js/sb-admin-2.min.js') }}"></script>
@include('partials.alerts')
@stack('scripts')
</body>
</html>
