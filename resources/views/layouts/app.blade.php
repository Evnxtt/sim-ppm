<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'SIM-PPM')</title>

    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('img/apple-icon.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('img/favicon.png') }}">

    <link rel="stylesheet" href="{{ asset('css/siqtheme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/dashboard1.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/cp_datetime.css') }}">

    {{-- This is for any additional page-specific styles --}}
    @stack('styles')

    <style>
        .logo-subtitle {
            font-size: 10px;
            color: #94a3b8;
            margin-top: 2px;
            display: block;
            text-align: left;
            line-height: 1.2;
        }

        /* Divider for sidebar menu */
        .divider {
            height: 1px;
            background-color: #e0e0e0;
            margin: 5px 0;
            border: none;
        }

        .subcat ul .divider {
            margin: 8px 20px;
            background-color: #495057;
        }
    </style>

    @vite(['resources/js/app.js'])
</head>
<body class="theme-dark">
    <div class="grid-wrapper sidebar-bg bg1">
        
        {{-- Header --}}
        <div class="header">
            <div class="header-bar">
                <div class="brand">
                    <a class="logo" href="{{ route('dashboard') }}">
                        <span class="text-carolina">SIM-PPM</span>
                        <div class="logo-subtitle">
                            Sistem Informasi Manajemen Penelitian &amp; Pengabdian Masyarakat
                        </div>
                    </a>
                </div>
                <div class="btn-toggle">
                    <a href="#" class="slide-sidebar-btn" style="display: none;"><i class="ti-menu"></i></a>
                </div>
                <div class="navigation d-flex">
                    {{-- Top search bar --}}
                    {{-- <form role="search" class="navbar-search" method="post" action="#">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <div class="input-group-text"><i class="ti-search"></i></div>
                            </div>
                            <input type="text" placeholder="Search for keywords" class="form-control" name="top-search" id="top-search">
                        </div>
                    </form> --}}
                    
                    {{-- User Menu --}}
                    <div class="navbar-menu d-flex">
                        @auth
                        {{-- <div class="menu-item">
                            <a href="#" class="btn" data-toggle="dropdown"><i class="ti-bell"></i></a>
                        </div> --}}
                        <div class="menu-item">
                            <a href="#" class="btn right-sidebar-toggle"><i class="ti-user"></i></a>
                        </div>
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="sidebar" id="sidebar">
            <div class="sidebar-content">
                @include('layouts.navigation')
            </div>
        </div>

        {{-- Main Content --}}
        <div class="main">
            <div class="row">
                <div class="col">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="ti-home"></i> Dashboard</a></li>
                        @yield('breadcrumb')
                    </ol>
                </div>
            </div>
            @yield('content')
        </div>

        {{-- Footer --}}
        <div class="footer">
            <p class="text-center mt-3">
                Copyright © 2025 SIM-PPM. All rights reserved.
            </p>
        </div>

        {{-- Right Sidebar (for user profile, settings etc) --}}
        <div id="sidebar-right">
            <div class="sidebar-right-container">
                @auth
                <ul class="nav nav-tabs">
                    <li class="nav-item"><a href="#tab-1" data-toggle="tab" class="nav-link active">Profile</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane show active" id="tab-1">
                        <div class="pane-header">
                            <h3><i class="ti-user"></i> User Panel</h3>
                            <i class="fa fa-circle text-success"></i>
                            <span class="profile-user">{{ Auth::user()->name }}</span>
                            <span class="float-right">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <a href="{{ route('logout') }}" 
                                       onclick="event.preventDefault(); this.closest('form').submit();"
                                       class="text-carolina">
                                        Log-Out
                                    </a>
                                </form>
                            </span>
                        </div>
                        <div class="pane-body">
                            {{-- Profile content here --}}
                        </div>
                    </div>
                    <div class="tab-pane" id="tab-2">
                        {{-- Settings content here --}}
                    </div>
                </div>
                @endauth
            </div>
        </div>
        <div id="overlay"></div>
    </div>

    <script src="{{ asset('js/siqtheme.js') }}"></script>

    @stack('scripts')
</body>
</html>
