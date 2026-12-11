<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Aplikasi Absensi') - SIMRS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
    @stack('styles')
    <style>
        :root{--ink:#1d2939;--muted:#667085;--line:#e4e7ec;--blue:#465fff;--blue-soft:#eef2ff;--surface:#fff;--canvas:#f8fafc}
        *{box-sizing:border-box}
        body{margin:0;background:var(--canvas);color:var(--ink);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:.92rem}
        .app-sidebar{position:fixed;inset:0 auto 0 0;z-index:1040;width:264px;display:flex;flex-direction:column;padding:23px 16px 18px;background:#fff;border-right:1px solid #eaecf0;overflow-y:auto;transition:transform .22s ease}
        .brand{display:flex;align-items:center;gap:11px;padding:0 10px 24px;color:#101828;text-decoration:none}
        .brand-mark{display:grid;place-items:center;width:39px;height:39px;border-radius:12px;background:linear-gradient(145deg,#465fff,#7591ff);color:#fff;font-size:.9rem;font-weight:800;box-shadow:0 5px 12px rgba(70,95,255,.2)}
        .brand-copy{font-size:.98rem;font-weight:750;letter-spacing:-.03em}.brand-copy small{display:block;color:#98a2b3;font-size:.65rem;font-weight:550;letter-spacing:.08em;margin-top:1px}
        .sidebar-caption{padding:10px 12px 8px;color:#98a2b3;font-size:.68rem;font-weight:700;letter-spacing:.11em;text-transform:uppercase}
        .sidebar-nav{display:flex;flex-direction:column;gap:4px}
        .sidebar-link,.sidebar-group summary{display:flex;align-items:center;gap:12px;width:100%;min-height:43px;padding:10px 12px;border:0;border-radius:9px;background:transparent;color:#475467;font-size:.84rem;font-weight:550;text-align:left;text-decoration:none;list-style:none;cursor:pointer;transition:background .15s ease,color .15s ease}
        .sidebar-group summary::-webkit-details-marker{display:none}
        .sidebar-link>i:first-child,.sidebar-group summary>i:first-child{width:18px;color:#98a2b3;text-align:center;font-size:.95rem}
        .sidebar-link:hover,.sidebar-group summary:hover{background:#f5f7ff;color:#344054}
        .sidebar-link.active{background:var(--blue-soft);color:#3448c5;font-weight:650}
        .sidebar-link.active>i:first-child{color:var(--blue)}
        .sidebar-chevron{margin-left:auto;font-size:.7rem;transition:transform .15s ease}
        .sidebar-group[open] .sidebar-chevron{transform:rotate(180deg)}
        .sidebar-submenu{display:grid;gap:3px;margin:3px 0 7px 20px;padding-left:17px;border-left:1px solid #eaecf0}
        .sidebar-submenu .sidebar-link{min-height:37px;padding:8px 10px;font-size:.81rem}
        .sidebar-submenu .sidebar-link>i:first-child{font-size:.47rem}
        .sidebar-foot{margin-top:auto;padding:16px 12px 0;color:#98a2b3;font-size:.72rem;line-height:1.55}
        .sidebar-user{display:flex;align-items:center;gap:10px;padding:14px 10px;margin-top:16px;border-top:1px solid #f0f1f3}
        .user-avatar{display:grid;place-items:center;flex:0 0 36px;width:36px;height:36px;border-radius:50%;background:#eef2ff;color:#465fff;font-weight:700}
        .sidebar-user-name{max-width:145px;overflow:hidden;color:#344054;font-size:.79rem;font-weight:650;text-overflow:ellipsis;white-space:nowrap}
        .sidebar-user-role{color:#98a2b3;font-size:.68rem}
        .app-main{min-height:100vh;margin-left:264px;display:flex;flex-direction:column}
        .topbar{position:sticky;top:0;z-index:1020;display:flex;align-items:center;justify-content:space-between;min-height:76px;padding:0 32px;background:rgba(255,255,255,.94);border-bottom:1px solid #eaecf0;backdrop-filter:blur(12px)}
        .topbar-left{display:flex;align-items:center;gap:14px}
        .topbar-kicker{margin-bottom:3px;color:#98a2b3;font-size:.7rem;letter-spacing:.04em}
        .topbar h1{margin:0;color:#101828;font-size:1.22rem;font-weight:700;letter-spacing:-.025em}
        .topbar-actions{display:flex;align-items:center;gap:10px}
        .topbar-role{display:inline-flex;align-items:center;gap:7px;padding:7px 11px;border:1px solid #e8ebf3;border-radius:99px;background:#f9fafb;color:#475467;font-size:.73rem;font-weight:600}
        .topbar-role i{color:var(--blue);font-size:.7rem}
        .icon-button{display:grid;place-items:center;width:38px;height:38px;border:1px solid #eaecf0;border-radius:10px;background:#fff;color:#667085}
        .icon-button:hover{background:#f8f9fc;color:#344054}
        .sidebar-toggle{display:none}
        .logout-button{display:inline-flex;align-items:center;gap:8px}
        .content-area{width:100%;max-width:1700px;margin:0 auto;padding:28px 32px 42px}
        .page-intro{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:22px}
        .page-intro p{margin:5px 0 0;color:#667085;font-size:.84rem}
        .card{border:1px solid #eaecf0;border-radius:14px;background:#fff;box-shadow:0 1px 3px rgba(16,24,40,.035)}
        .card-header{background:transparent;border-bottom:1px solid #f0f1f3}
        .btn{border-radius:8px;font-size:.84rem;font-weight:600}
        .btn-primary{--bs-btn-bg:#465fff;--bs-btn-border-color:#465fff;--bs-btn-hover-bg:#3648d9;--bs-btn-hover-border-color:#3648d9;--bs-btn-active-bg:#3444c6;--bs-btn-active-border-color:#3444c6}
        .btn-outline-primary{--bs-btn-color:#465fff;--bs-btn-border-color:#d6ddff;--bs-btn-hover-bg:#eef2ff;--bs-btn-hover-color:#3448c5;--bs-btn-hover-border-color:#d6ddff}
        .btn-light{--bs-btn-bg:#f2f4f7;--bs-btn-border-color:#f2f4f7;--bs-btn-hover-bg:#e9ecf1;--bs-btn-hover-border-color:#e9ecf1}
        .form-control,.form-select{min-height:39px;border-color:#d0d5dd;border-radius:8px;color:#344054;font-size:.84rem}
        .form-control:focus,.form-select:focus{border-color:#9aa9ff;box-shadow:0 0 0 .2rem rgba(70,95,255,.12)}
        .form-label{margin-bottom:6px;color:#344054;font-size:.8rem;font-weight:600}
        .form-text,.text-secondary{color:#667085!important}
        .table{margin-bottom:0;color:#344054;vertical-align:middle}
        .table>:not(caption)>*>*{padding:13px 15px;border-bottom-color:#f0f1f3}
        .table thead th{background:#f9fafb;color:#667085;font-size:.69rem;font-weight:700;letter-spacing:.055em;text-transform:uppercase;white-space:nowrap}
        .table tbody td{font-size:.82rem}
        .table tbody tr:last-child td{border-bottom:0}
        .table tbody tr:hover>*{background:#fafbff}
        .table .form-control,.table .form-select{min-width:120px}
        .responsive-table{width:100%;max-width:100%;overflow-x:auto;overflow-y:hidden;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain;scrollbar-width:thin;scrollbar-color:#c5cfdd #f2f5f9}
        .responsive-table:focus-visible{outline:3px solid rgba(70,95,255,.2);outline-offset:3px}
        .responsive-table>.table{min-width:720px}
        .responsive-table>.table th{white-space:nowrap}
        .table-scroll-hint{display:none}
        .pagination{gap:5px;margin:18px 0 0;flex-wrap:wrap}
        .pagination .page-link{display:inline-flex;align-items:center;justify-content:center;min-width:35px;height:35px;padding:0 10px;border:1px solid #e4e7ec;border-radius:8px!important;background:#fff;color:#475467;font-size:.8rem;font-weight:600;box-shadow:none}
        .pagination .page-link:hover{background:#f5f7ff;border-color:#d6ddff;color:#3448c5}
        .pagination .page-item.active .page-link{background:#465fff;border-color:#465fff;color:#fff}
        .pagination .page-item.disabled .page-link{background:#f9fafb;color:#98a2b3}
        .pagination .page-link:focus{box-shadow:0 0 0 .2rem rgba(70,95,255,.13)}
        .pagination nav{display:flex;align-items:center;gap:12px}
        .badge{padding:.45em .7em;border-radius:6px;font-weight:600}
        .dashboard-hero{position:relative;display:flex;justify-content:space-between;align-items:center;gap:24px;padding:27px 30px;border:1px solid #e1e7ff;border-radius:16px;overflow:hidden;background:linear-gradient(110deg,#f3f5ff,#fff 67%);color:#1d2939}
        .dashboard-hero:after{content:"";position:absolute;width:250px;height:250px;border:1px solid rgba(70,95,255,.08);border-radius:50%;right:105px;top:-155px;box-shadow:0 0 0 35px rgba(70,95,255,.025),0 0 0 70px rgba(70,95,255,.018);pointer-events:none}
        .dashboard-hero-copy{position:relative;z-index:1}
        .dashboard-eyebrow{font-size:.67rem;letter-spacing:.13em;font-weight:750;color:#465fff}
        .dashboard-hero h2{font-size:1.45rem;font-weight:750;letter-spacing:-.035em;margin:8px 0}
        .dashboard-hero p{color:#667085;margin-bottom:17px;font-size:.86rem}
        .dashboard-date-card{position:relative;z-index:1;min-width:112px;text-align:center;padding:12px 17px;border:1px solid #e3e8ff;border-radius:13px;background:rgba(255,255,255,.8)}
        .dashboard-date-weekday,.dashboard-date-month{display:block;color:#667085;font-size:.73rem}
        .dashboard-date-day{display:block;color:#3448c5;font-size:2.1rem;font-weight:750;line-height:1.15}
        .dashboard-section-title{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin:25px 0 13px}
        .dashboard-section-title h2{margin:0;color:#1d2939;font-size:.98rem;font-weight:700}
        .dashboard-section-title p{margin:4px 0 0;color:#98a2b3;font-size:.76rem}
        .stat-card{position:relative;padding:17px 18px;min-height:132px;overflow:hidden}
        .stat-label{font-size:.78rem;font-weight:600;color:#667085}
        .stat-value{margin-top:11px;color:#101828;font-size:1.85rem;font-weight:750;letter-spacing:-.05em;line-height:1}
        .stat-caption{margin-top:10px;color:#98a2b3;font-size:.72rem}
        .stat-icon,.info-symbol{display:grid;place-items:center;width:40px;height:40px;border-radius:11px;font-size:1rem}
        .stat-icon-blue,.info-symbol-blue{background:#eef2ff;color:#465fff}
        .stat-icon-violet,.info-symbol-violet{background:#f4f0ff;color:#7a5af8}
        .stat-icon-green{background:#eaf8f1;color:#12a76b}
        .stat-icon-orange{background:#fff5e9;color:#e58a26}
        .stat-icon-red{background:#fff0f0;color:#e5484d}
        .dashboard-panel{padding:19px}
        .panel-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:14px}
        .panel-heading h2{font-size:.91rem;font-weight:700;margin:0 0 5px;color:#1d2939}
        .panel-heading p{font-size:.75rem;color:#98a2b3;margin:0}
        .panel-heading-icon{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:#eef2ff;color:#465fff}
        .panel-link{font-size:.77rem;color:#465fff;text-decoration:none;font-weight:650;white-space:nowrap}
        .panel-link:hover{text-decoration:underline;color:#3448c5}
        .shift-summary{padding:11px 0;border-bottom:1px solid #f0f1f3}
        .shift-name{font-weight:650;font-size:.83rem}
        .shift-count{font-size:.8rem;font-weight:700;color:#344054}
        .shift-count small{font-weight:400;color:#98a2b3}
        .shift-progress{height:6px;border-radius:99px;background:#eef0f4}
        .shift-progress .progress-bar{border-radius:99px;background:linear-gradient(90deg,#465fff,#8799ff)}
        .empty-dashboard{text-align:center;padding:23px 12px 18px}
        .empty-dashboard-icon{display:grid;place-items:center;width:43px;height:43px;margin:0 auto 10px;border-radius:13px;background:#eef2ff;color:#465fff;font-size:1rem}
        .empty-dashboard h3{font-size:.86rem;font-weight:700;margin:0 0 6px}
        .empty-dashboard p{font-size:.75rem;color:#98a2b3;margin-bottom:13px}
        .dashboard-table{font-size:.8rem}
        .dashboard-table td{padding:10px 9px;border-color:#f0f1f3}
        .dashboard-table thead th{padding:8px 9px}
        .employee-cell{display:flex;align-items:center;gap:9px;min-width:145px}
        .employee-avatar{display:grid;place-items:center;flex:0 0 31px;width:31px;height:31px;border-radius:50%;background:#eef2ff;color:#465fff;font-size:.76rem;font-weight:700}
        .employee-name{display:block;font-weight:650;color:#344054;white-space:nowrap}
        .employee-code{display:block;color:#98a2b3;font-size:.68rem;margin-top:2px}
        .shift-pill{display:inline-block;padding:4px 8px;border-radius:6px;background:#eef2ff;color:#465fff;font-size:.7rem;font-weight:650;white-space:nowrap}
        .shift-pill-off{background:#f2f4f7;color:#667085}
        .schedule-hours{display:block;color:#98a2b3;margin-top:4px;font-size:.7rem;white-space:nowrap}
        .schedule-status{display:inline-flex;align-items:center;gap:6px;color:#079455;font-size:.72rem;white-space:nowrap}
        .schedule-status>span{width:6px;height:6px;border-radius:50%;background:#12b76a}
        .schedule-status-off{color:#667085}
        .schedule-status-off>span{background:#98a2b3}
        .dashboard-chart-wrap{position:relative;min-height:255px}
        .dashboard-info-card{display:flex;align-items:center;gap:13px;padding:16px}
        .dashboard-info-card h2{font-size:.9rem;font-weight:700;margin:0 0 5px;color:#1d2939}
        .dashboard-info-card p{color:#475467;font-size:.79rem}
        .dashboard-info-card small{color:#98a2b3;font-size:.72rem}
        .toast{border-radius:11px;box-shadow:0 8px 24px rgba(16,24,40,.16);opacity:1!important}
        .toast-success{background-color:#079455!important}.toast-error{background-color:#d92d20!important}.toast-info{background-color:#1570ef!important}.toast-warning{background-color:#dc6803!important}
        #toast-container>div{padding:14px 16px 14px 50px}
        .sidebar-overlay{display:none}
        @media(max-width:1199.98px){.topbar{padding:0 24px}.content-area{padding:24px}}
        @media(max-width:991.98px){.app-sidebar{transform:translateX(-100%);box-shadow:0 20px 50px rgba(16,24,40,.16)}body.sidebar-open .app-sidebar{transform:translateX(0)}body.sidebar-open .sidebar-overlay{display:block;position:fixed;inset:0;z-index:1030;border:0;background:rgba(16,24,40,.35)}.app-main{margin-left:0}.sidebar-toggle{display:grid}.topbar{min-height:68px}}
        @media(max-width:767.98px){.topbar{padding:0 16px}.topbar .topbar-kicker,.topbar .topbar-role{display:none}.content-area{padding:20px 16px 32px}.topbar h1{font-size:1.05rem}.responsive-table>.table{font-size:.79rem}.responsive-table>.table th,.responsive-table>.table td{padding:.62rem .68rem}.table-scroll-hint{display:flex;justify-content:flex-end;align-items:center;gap:6px;color:#98a2b3;font-size:.68rem;padding:0 0 8px}.table-scroll-hint i{font-size:.85rem;color:#465fff}.page-intro{align-items:flex-start;flex-direction:column}}
        @media(max-width:575.98px){.dashboard-hero{padding:20px;align-items:flex-start;flex-direction:column}.dashboard-hero h2{font-size:1.2rem}.dashboard-date-card{min-width:90px;padding:9px 12px;align-self:flex-end}.dashboard-date-day{font-size:1.7rem}.dashboard-section-title{align-items:flex-start;flex-direction:column}.dashboard-panel{padding:16px}.stat-card{min-height:120px;padding:15px}.stat-value{font-size:1.6rem}.dashboard-chart-wrap{min-height:220px}}
    </style>
</head>
<body>
@php
    $role = auth()->user()->role;
    $roleNames = ['administrator' => 'Administrator / SDM', 'unit_user' => 'Pengguna Unit', 'super_user' => 'Super User'];
    $isManagementActive = request()->routeIs('employees.*', 'shifts.*', 'users.*');
    $isOperationsActive = request()->routeIs('schedules.*', 'imports.*');
    $isAttendanceActive = request()->routeIs('attendance.index', 'attendance.punches', 'attendance.summaries', 'attendance.comparison');
@endphp
<div class="app-shell">
    <aside class="app-sidebar" id="appSidebar" aria-label="Navigasi utama">
        <a class="brand" href="{{ $role === 'super_user' ? route('dashboard') : route('employees.index') }}">
            <span class="brand-mark">AS</span>
            <span class="brand-copy">RS RESTU IBU<small>HUMAN RESOURCE</small></span>
        </a>
        <div class="sidebar-caption">Menu utama</div>
        <nav class="sidebar-nav">
            @if($role === 'super_user')
                <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                    <i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Dashboard
                </a>
            @endif

            @if(in_array($role, ['administrator', 'super_user'], true))
                <details class="sidebar-group" @if($isManagementActive) open @endif>
                    <summary><i class="fa-solid fa-users-gear" aria-hidden="true"></i> Data Master <i class="fa-solid fa-chevron-down sidebar-chevron" aria-hidden="true"></i></summary>
                    <div class="sidebar-submenu">
                        <a class="sidebar-link {{ request()->routeIs('employees.*') ? 'active' : '' }}" href="{{ route('employees.index') }}">
                            <i class="fa-solid fa-circle" aria-hidden="true"></i> Data Pegawai
                        </a>
                        @if($role === 'super_user')
                            <a class="sidebar-link {{ request()->routeIs('shifts.*') ? 'active' : '' }}" href="{{ route('shifts.index') }}">
                                <i class="fa-solid fa-circle" aria-hidden="true"></i> Data Shift
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                                <i class="fa-solid fa-circle" aria-hidden="true"></i> Pengguna & Hak Akses
                            </a>
                        @endif
                    </div>
                </details>
            @endif

            @if(in_array($role, ['unit_user', 'super_user'], true))
                <details class="sidebar-group" @if($isOperationsActive) open @endif>
                    <summary><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Operasional <i class="fa-solid fa-chevron-down sidebar-chevron" aria-hidden="true"></i></summary>
                    <div class="sidebar-submenu">
                        <a class="sidebar-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}" href="{{ route('schedules.index') }}">
                            <i class="fa-solid fa-circle" aria-hidden="true"></i> Jadwal Kerja
                        </a>
                        @if($role === 'super_user')
                            <a class="sidebar-link {{ request()->routeIs('imports.*') ? 'active' : '' }}" href="{{ route('imports.create') }}">
                                <i class="fa-solid fa-circle" aria-hidden="true"></i> Import Absensi
                            </a>
                        @endif
                    </div>
                </details>
            @endif

            @if(in_array($role, ['administrator', 'super_user'], true))
                <details class="sidebar-group" @if($isAttendanceActive) open @endif>
                    <summary><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> Laporan Absensi <i class="fa-solid fa-chevron-down sidebar-chevron" aria-hidden="true"></i></summary>
                    <div class="sidebar-submenu">
                        @if($role === 'super_user')
                            <a class="sidebar-link {{ request()->routeIs('attendance.index') ? 'active' : '' }}" href="{{ route('attendance.index') }}">
                                <i class="fa-solid fa-circle" aria-hidden="true"></i> Absensi Harian
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('attendance.punches') ? 'active' : '' }}" href="{{ route('attendance.punches') }}">
                                <i class="fa-solid fa-circle" aria-hidden="true"></i> Log Mesin
                            </a>
                            <a class="sidebar-link {{ request()->routeIs('attendance.summaries') ? 'active' : '' }}" href="{{ route('attendance.summaries') }}">
                                <i class="fa-solid fa-circle" aria-hidden="true"></i> Rekap Periode
                            </a>
                        @endif
                        <a class="sidebar-link {{ request()->routeIs('attendance.comparison') ? 'active' : '' }}" href="{{ route('attendance.comparison', ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()]) }}">
                            <i class="fa-solid fa-circle" aria-hidden="true"></i> Laporan Kehadiran
                        </a>
                    </div>
                </details>
            @endif
        </nav>
        <div class="sidebar-foot">Sistem informasi manajemen absensi<br>RS Restu Ibu</div>
        <div class="sidebar-user">
            <span class="user-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="overflow-hidden"><span class="sidebar-user-name d-block">{{ auth()->user()->name }}</span><span class="sidebar-user-role">{{ $roleNames[$role] ?? 'Pengguna' }}</span></span>
        </div>
    </aside>
    <button class="sidebar-overlay" id="sidebarOverlay" type="button" aria-label="Tutup menu"></button>

    <main class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="icon-button sidebar-toggle" id="sidebarToggle" type="button" aria-label="Buka menu" aria-controls="appSidebar" aria-expanded="false">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <div>
                    <div class="topbar-kicker">Sistem Manajemen SDM / Absensi</div>
                    <h1>@yield('heading', 'Dashboard')</h1>
                </div>
            </div>
            <div class="topbar-actions">
                <span class="topbar-role"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>{{ $roleNames[$role] ?? 'Pengguna' }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm logout-button" type="submit"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Keluar</span></button>
                </form>
            </div>
        </header>
        <section class="content-area">
            @yield('content')
        </section>
    </main>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    toastr.options = {
        closeButton: true,
        progressBar: true,
        newestOnTop: true,
        preventDuplicates: true,
        escapeHtml: true,
        positionClass: 'toast-top-right',
        timeOut: 5500,
        extendedTimeOut: 1500
    };

    @if(session('success'))
        toastr.success(@json(session('success')), 'Berhasil');
    @endif
    @if(session('error'))
        toastr.error(@json(session('error')), 'Terjadi kesalahan');
    @endif
    @if($errors->any())
        toastr.error(@json($errors->all()).join(' • '), 'Periksa kembali data');
    @endif
    @if(session('schedule_import_errors'))
        toastr.error(@json(session('schedule_import_errors')).join(' • '), 'Kesalahan import jadwal');
    @endif

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    function setSidebarOpen(isOpen) {
        document.body.classList.toggle('sidebar-open', isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
    }
    sidebarToggle.addEventListener('click', function () {
        setSidebarOpen(!document.body.classList.contains('sidebar-open'));
    });
    sidebarOverlay.addEventListener('click', function () {
        setSidebarOpen(false);
    });
    document.querySelectorAll('.sidebar-nav a').forEach(function (link) {
        link.addEventListener('click', function () {
            setSidebarOpen(false);
        });
    });
</script>
@stack('scripts')
</body>
</html>
