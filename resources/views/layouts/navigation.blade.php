<div class="sidebar-menu">
    <ul>
        <li class="header-menu">Navigation</li>

        <!-- Dashboard -->
        @php $dashboardActive = request()->routeIs('dashboard'); @endphp
        <li class="{{ $dashboardActive ? 'active' : '' }}">
            <a href="{{ route('dashboard') }}">
                <i class="ti-dashboard"></i><span class="menu-text">Dashboard</span>
            </a>
        </li>

        <!-- Master Data with submenu -->
        @canany(['view_jurusan', 'view_prodi', 'view_users', 'view_roles', 'view_permissions'])
        @php
            $masterDataActive = (request()->routeIs('jurusan.*') || request()->routeIs('prodi.*') || request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('permissions.*')) && !request()->routeIs('proposal.*');
        @endphp
        <li class="{{ $masterDataActive ? 'maincat active' : 'maincat' }}">
            <a href="#">
                <i class="ti-agenda"></i><span class="menu-text">Master Data</span>
            </a>
            <div class="subcat">
                <ul>
                    @can('view_jurusan')
                    @php $jurusanActive = request()->routeIs('jurusan.*'); @endphp
                    <li class="{{ $jurusanActive ? 'active' : '' }}"><a href="{{ route('jurusan.index') }}">Jurusan</a></li>
                    @endcan
                    @can('view_prodi')
                    @php $prodiActive = request()->routeIs('prodi.*'); @endphp
                    <li class="{{ $prodiActive ? 'active' : '' }}"><a href="{{ route('prodi.index') }}">Program Studi</a></li>
                    @endcan
                    <li class="divider"></li> <!-- Divider line -->
                    @can('view_users')
                    @php $usersActive = request()->routeIs('users.*'); @endphp
                    <li class="{{ $usersActive ? 'active' : '' }}"><a href="{{ route('users.index') }}">Users</a></li>
                    @endcan
                    @can('view_roles')
                    @php $rolesActive = request()->routeIs('roles.*'); @endphp
                    <li class="{{ $rolesActive ? 'active' : '' }}"><a href="{{ route('roles.index') }}">Roles</a></li>
                    @endcan
                    @can('view_permissions')
                    @php $permissionsActive = request()->routeIs('permissions.*'); @endphp
                    <li class="{{ $permissionsActive ? 'active' : '' }}"><a href="{{ route('permissions.index') }}">Permissions</a></li>
                    @endcan
                </ul>
            </div>
        </li>
        @endcanany

        <!-- PPM with submenu -->
        @canany(['view_kegiatan', 'view_skema', 'view_proposals'])
        @php
            $ppmActive = request()->routeIs('proposal.*') || request()->routeIs('kegiatan.index') || request()->routeIs('skema.index');
        @endphp
        <li class="{{ $ppmActive ? 'maincat active' : 'maincat' }}">
            <a href="#">
                <i class="ti-package"></i><span class="menu-text">PPM</span>
            </a>
            <div class="subcat">
                <ul>
                    @canany(['view_kegiatan', 'view_skema'])
                    @php
                        $kegiatanSkemaActive = (request()->routeIs('kegiatan.index') || request()->routeIs('skema.index')) && !request()->routeIs('proposal.*');
                    @endphp
                    <li class="{{ $kegiatanSkemaActive ? 'active' : '' }}">
                        <a href="{{ route('kegiatan.index') }}">Kegiatan & Skema</a>
                    </li>
                    @endcanany
                    @can('view_proposals')
                    @php $proposalActive = request()->routeIs('proposal.*'); @endphp
                    <li class="{{ $proposalActive ? 'active' : '' }}"><a href="{{ route('proposal.index') }}">Proposal</a></li>
                    @endcan
                </ul>
            </div>
        </li>
        @endcanany

        <!-- Seleksi with submenu -->
        @canany(['view_verifikasi_administrasi', 'view_penugasan_reviewer', 'view_penilaian_reviewer', 'view_keputusan_pleno'])
        @php
            $seleksiActive = request()->routeIs('seleksi.*');
        @endphp
        <li class="{{ $seleksiActive ? 'maincat active' : 'maincat' }}">
            <a href="#">
                <i class="ti-clipboard"></i><span class="menu-text">Seleksi</span>
            </a>
            <div class="subcat">
                <ul>
                    @can('view_verifikasi_administrasi')
                    @php $verifikasiActive = request()->routeIs('seleksi.adm_verifikasi'); @endphp
                    <li class="{{ $verifikasiActive ? 'active' : '' }}"><a href="{{ route('seleksi.adm_verifikasi') }}">Verifikasi Administrasi</a></li>
                    @endcan
                    @can('view_penugasan_reviewer')
                    @php $penugasanActive = request()->routeIs('seleksi.rev_penugasan'); @endphp
                    <li class="{{ $penugasanActive ? 'active' : '' }}"><a href="{{ route('seleksi.rev_penugasan') }}">Penugasan Reviewer</a></li>
                    @endcan
                    @can('view_penilaian_reviewer')
                    @php $penilaianActive = request()->routeIs('seleksi.rev_daftar'); @endphp
                    <li class="{{ $penilaianActive ? 'active' : '' }}"><a href="{{ route('seleksi.rev_daftar') }}">Penilaian Reviewer</a></li>
                    @endcan
                    @can('view_keputusan_pleno')
                    @php $keputusanActive = request()->routeIs('seleksi.pleno_index'); @endphp
                    <li class="{{ $keputusanActive ? 'active' : '' }}"><a href="{{ route('seleksi.pleno_index') }}">Keputusan Pleno</a></li>
                    @endcan
                </ul>
            </div>
        </li>
        @endcanany

        <!-- Pelaksanaan with submenu -->
        @canany(['view_kontrak', 'view_spj'])
        @php
            $pelaksanaanActive = request()->routeIs('kontrak.*') || request()->routeIs('spj.*');
        @endphp
        <li class="{{ $pelaksanaanActive ? 'maincat active' : 'maincat' }}">
            <a href="#">
                <i class="ti-files"></i><span class="menu-text">Pelaksanaan</span>
            </a>
            <div class="subcat">
                <ul>
                    @can('view_kontrak')
                    @php $kontrakActive = request()->routeIs('kontrak.*'); @endphp
                    <li class="{{ $kontrakActive ? 'active' : '' }}"><a href="{{ route('kontrak.index') }}">Kontrak & Termin</a></li>
                    @endcan
                    @can('view_spj')
                    @php $spjActive = request()->routeIs('spj.*'); @endphp
                    <li class="{{ $spjActive ? 'active' : '' }}"><a href="{{ route('spj.index') }}">SPJ</a></li>
                    @endcan
                </ul>
            </div>
        </li>
        @endcanany

        <!-- Monitoring with submenu -->
        @canany(['view_monev', 'view_luaran'])
        @php
            $monitoringActive = request()->routeIs('monev.*') || request()->routeIs('luaran.*');
        @endphp
        <li class="{{ $monitoringActive ? 'maincat active' : 'maincat' }}">
            <a href="#">
                <i class="ti-stats-up"></i><span class="menu-text">Monitoring</span>
            </a>
            <div class="subcat">
                <ul>
                    @can('view_monev')
                    @php $monevActive = request()->routeIs('monev.*'); @endphp
                    <li class="{{ $monevActive ? 'active' : '' }}"><a href="{{ route('monev.index') }}">Evaluasi</a></li>
                    @endcan
                    @can('view_luaran')
                    @php $luaranActive = request()->routeIs('luaran.*'); @endphp
                    <li class="{{ $luaranActive ? 'active' : '' }}"><a href="{{ route('luaran.index') }}">Luaran</a></li>
                    @endcan
                </ul>
            </div>
        </li>
        @endcanany

        <!-- Laporan -->
        @can('view_reports')
        @php
            $laporanActive = request()->routeIs('report.*');
        @endphp
        <li class="{{ $laporanActive ? 'active' : '' }}">
            <a href="{{ route('report.index') }}">
                <i class="ti-book"></i><span class="menu-text">Laporan</span>
            </a>
        </li>
        @endcan
    </ul>
</div>