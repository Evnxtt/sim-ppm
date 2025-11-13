<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SIM-PPM') }} - @yield('title', 'Dashboard')</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @yield('styles')
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">SIM-PPM</a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a>
                        </li>
                        
                        @if(auth()->user()->can('view_jurusan') || auth()->user()->can('view_prodi') || auth()->user()->can('view_kegiatan') || auth()->user()->can('view_skema') || auth()->user()->can('view_users') || auth()->user()->can('view_permissions'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Master</a>
                            <ul class="dropdown-menu">
                                @if(auth()->user()->can('view_jurusan'))
                                <li><a class="dropdown-item" href="{{ route('jurusan.index') }}">Jurusan</a></li>
                                @endif
                                @if(auth()->user()->can('view_prodi'))
                                <li><a class="dropdown-item" href="{{ route('prodi.index') }}">Program Studi</a></li>
                                @endif
                                @if(auth()->user()->can('view_kegiatan'))
                                <li><a class="dropdown-item" href="{{ route('kegiatan.index') }}">Kegiatan</a></li>
                                @endif
                                @if(auth()->user()->can('view_skema'))
                                <li><a class="dropdown-item" href="{{ route('skema.index') }}">Skema Hibah</a></li>
                                @endif
                                @if(auth()->user()->can('view_users'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="{{ route('users.index') }}">Users</a></li>
                                @endif
                                @if(auth()->user()->can('view_permissions'))
                                <li><a class="dropdown-item" href="{{ route('roles.index') }}">Roles</a></li>
                                <li><a class="dropdown-item" href="{{ route('permissions.index') }}">Permissions</a></li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">PPM</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('kegiatan.index') }}">Kegiatan & Skema</a></li>
                                <li><a class="dropdown-item" href="{{ route('proposal.index') }}">Proposal</a></li>
                            </ul>
                        </li>
                        
                        @if(auth()->user()->can('administrative_verification') || auth()->user()->can('assign_reviewers') || auth()->user()->can('review_proposals') || auth()->user()->can('pleno_decisions'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Seleksi</a>
                            <ul class="dropdown-menu">
                                @if(auth()->user()->can('administrative_verification'))
                                <li><a class="dropdown-item" href="{{ route('seleksi.adm_verifikasi') }}">Verifikasi Administrasi</a></li>
                                @endif
                                @if(auth()->user()->can('assign_reviewers'))
                                <li><a class="dropdown-item" href="{{ route('seleksi.rev_penugasan') }}">Penugasan Reviewer</a></li>
                                @endif
                                @if(auth()->user()->can('review_proposals'))
                                <li><a class="dropdown-item" href="{{ route('seleksi.rev_daftar') }}">Penilaian Reviewer</a></li>
                                @endif
                                @if(auth()->user()->can('pleno_decisions'))
                                <li><a class="dropdown-item" href="{{ route('seleksi.pleno_index') }}">Keputusan Pleno</a></li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        @if(auth()->user()->can('view_kontrak') || auth()->user()->can('view_spj') || auth()->user()->can('disburse_kontrak') || auth()->user()->can('validate_spj'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Pelaksanaan</a>
                            <ul class="dropdown-menu">
                                @if(auth()->user()->can('view_kontrak') || auth()->user()->can('disburse_kontrak'))
                                <li><a class="dropdown-item" href="{{ route('kontrak.index') }}">Kontrak & Termin</a></li>
                                @endif
                                @if(auth()->user()->can('view_spj') || auth()->user()->can('validate_spj'))
                                <li><a class="dropdown-item" href="{{ route('spj.index') }}">SPJ</a></li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Monitoring</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('monev.index') }}">Evaluasi</a></li>
                                <li><a class="dropdown-item" href="{{ route('luaran.index') }}">Luaran</a></li>
                            </ul>
                        </li>
                        
                        @if(auth()->user()->can('view_reports'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('report.index') }}">Laporan</a>
                        </li>
                        @endif
                    @endauth
                </ul>
                
                <ul class="navbar-nav ms-auto">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">Login</a>
                        </li>
                    @else
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                {{ Auth::user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profil</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        Logout
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    <!-- Page Content -->
    <main class="py-4">
        @yield('content')
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>