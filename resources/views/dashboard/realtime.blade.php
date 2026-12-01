@extends('layout.master')

@section('title')
    {{ __('مركز التحكم التفاعلي') }}
@endsection

@section('page_title')
    {{ __('مركز التحكم التفاعلي') }}
@endsection
@section('sub_main')
    {{ __('لوحة التحكم') }}
@endsection
@section('sub_title')
    {{ __('Real-time Operations Center') }}
@endsection

@push('css')
<style>
.realtime-dashboard { --rt-ink:#17233d; --rt-muted:#718096; --rt-line:#e7edf5; --rt-blue:#3b82f6; }
.realtime-hero { display:flex; align-items:center; justify-content:space-between; gap:20px; padding:22px 26px; margin-bottom:24px; border:1px solid #e7edf5; border-radius:18px; background:linear-gradient(115deg,#fff 15%,#f4f8ff 100%); box-shadow:0 8px 24px rgba(31,55,90,.06); }
.realtime-hero-copy { display:flex; align-items:center; gap:15px; }
.realtime-hero-icon { display:grid; place-items:center; width:52px; height:52px; border-radius:15px; color:#2563eb; background:#eaf2ff; font-size:21px; }
.realtime-hero h1 { color:var(--rt-ink); font-size:21px; font-weight:800; margin:0; }
.realtime-hero p { margin:5px 0 0; color:var(--rt-muted); font-size:12px; }
.realtime-hero-actions { display:flex; align-items:center; gap:10px; }
.realtime-status { display:inline-flex; align-items:center; gap:8px; padding:8px 12px; border-radius:999px; color:#087c61; background:#e8faf4; font-size:12px; font-weight:700; }
.realtime-status .live-indicator,.live-indicator { display:inline-block; width:8px; height:8px; flex:0 0 8px; background:#10b981; border-radius:50%; box-shadow:0 0 0 4px rgba(16,185,129,.12); animation:rt-pulse 2s infinite; }
@keyframes rt-pulse { 50% { opacity:.55; } }
.stats-card { --rt-accent:#3b82f6; position:relative; height:100%; overflow:hidden; padding:21px; border:1px solid var(--rt-line); border-top:3px solid var(--rt-accent); border-radius:15px; color:var(--rt-ink)!important; background:#fff!important; box-shadow:0 6px 20px rgba(31,55,90,.045); transition:transform .2s ease,box-shadow .2s ease; }
.stats-card:hover { transform:translateY(-3px); box-shadow:0 12px 26px rgba(31,55,90,.09); }
.stats-card-employees { --rt-accent:#3b82f6; }
.stats-card-requests { --rt-accent:#e65c78; }
.stats-card-crafts { --rt-accent:#d99a20; }
.stats-card-engineering { --rt-accent:#7c62d9; }
.stats-card-reservations { --rt-accent:#13a89e; }
.stats-card-notices { --rt-accent:#ee8a37; }
.stats-card-imprisonment { --rt-accent:#d85666; }
.stats-card .font-size-h2 { color:var(--rt-ink); font-size:29px; font-weight:800; letter-spacing:-.5px; }
.stats-card p,.stats-card>div span { color:var(--rt-muted)!important; font-size:12px; }
.stats-card .text-white-75,.stats-card .text-white-50,.stats-card .opacity-75 { color:var(--rt-muted)!important; }
.stats-icon { display:grid; place-items:center; width:43px; height:43px; border-radius:13px; color:var(--rt-accent); background:color-mix(in srgb,var(--rt-accent) 11%,white); }
.stats-icon i { font-size:18px; }
.stats-card .border-top { border-color:var(--rt-line)!important; }
.stats-card .progress { height:5px!important; overflow:hidden; border-radius:10px; background:#eef2f7; }
.stats-card .progress-bar { background:var(--rt-accent)!important; border-radius:10px; }
.realtime-dashboard .card-custom { height:100%; overflow:hidden; border:1px solid var(--rt-line); border-radius:16px; box-shadow:0 6px 22px rgba(31,55,90,.045); }
.realtime-dashboard .card-custom .card-header { min-height:unset; padding:19px 22px!important; border-bottom:1px solid #edf1f6!important; }
.realtime-dashboard .card-custom .card-title { color:var(--rt-ink)!important; font-size:15px; }
.heatmap-container { padding:15px; border:1px solid #edf1f6; border-radius:13px; background:#f8fafd; }
.timeline-item { padding:0 14px 0 0; margin:0 4px 18px 0; border-right:2px solid #e5eaf1; border-left:0; }
.timeline-item.priority-high { border-right-color:#ef4444; }
.alert-badge { animation:rt-pulse 2s infinite; }
.realtime-counter { font-variant-numeric:tabular-nums; }
.chart-container { position:relative; height:300px; }
.quick-action-link { min-height:105px; display:flex; flex-direction:column; align-items:center; justify-content:center; border-radius:13px; font-size:13px; }
.quick-action-link i { margin-bottom:9px!important; font-size:21px!important; }
.realtime-dashboard .card-body { padding:21px; }
.realtime-dashboard #systemAlerts .alert { display:flex; align-items:center; gap:12px; border-radius:12px; box-shadow:0 4px 14px rgba(31,55,90,.05); }
.realtime-dashboard .alert-icon { flex:0 0 auto; }
.realtime-dashboard #liveTimeline { min-height:90px; }
.realtime-dashboard .timeline-item:last-child { margin-bottom:0!important; }
.realtime-dashboard .quick-action-link { box-shadow:0 5px 14px rgba(31,55,90,.08); transition:transform .2s ease,box-shadow .2s ease; }
.realtime-dashboard .quick-action-link:hover { transform:translateY(-2px); box-shadow:0 9px 19px rgba(31,55,90,.13); }
.realtime-dashboard .quick-actions-card .card-header { padding:18px 22px!important; }
.realtime-dashboard .quick-actions-heading { display:flex; align-items:center; gap:12px; }
.realtime-dashboard .quick-actions-heading-icon { display:grid; width:39px; height:39px; place-items:center; border-radius:12px; color:#147c83; background:#e8f5f4; }
.realtime-dashboard .quick-actions-heading h3 { margin:0; color:#172b42!important; font-size:15px; font-weight:800; }
.realtime-dashboard .quick-actions-heading p { margin:3px 0 0; color:#7b8da0; font-size:11px; }
.realtime-dashboard .quick-actions-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(185px,1fr)); gap:13px; }
.realtime-dashboard .quick-action-cell { min-width:0; }
.realtime-dashboard .quick-action-link { --action-color:#3b82f6; --action-tint:#edf5ff; position:relative; min-height:112px; height:100%; gap:7px; padding:17px 12px 14px; border:1px solid color-mix(in srgb,var(--action-color) 18%,#e3eaf0)!important; border-radius:14px; color:#1c344b!important; background:linear-gradient(145deg,#fff 0%,var(--action-tint) 100%)!important; box-shadow:0 4px 12px rgba(27,55,78,.045)!important; font-size:12px; font-weight:800; line-height:1.45; text-align:center; white-space:normal; }
.realtime-dashboard .quick-action-link:before { position:absolute; inset:0 0 auto; height:3px; border-radius:14px 14px 0 0; background:var(--action-color); content:""; opacity:.8; }
.realtime-dashboard .quick-action-link i { display:grid; width:38px; height:38px; margin:0!important; place-items:center; border-radius:12px; color:var(--action-color); background:color-mix(in srgb,var(--action-color) 12%,white); font-size:16px!important; transition:transform .2s ease,background .2s ease; }
.realtime-dashboard .quick-action-link:hover i { transform:translateY(-2px) scale(1.04); background:color-mix(in srgb,var(--action-color) 17%,white); }
.realtime-dashboard .quick-action-link:focus-visible { outline:3px solid color-mix(in srgb,var(--action-color) 48%,white); outline-offset:2px; }
.realtime-dashboard .quick-action-link--requests { --action-color:#3878d5; --action-tint:#f0f6ff; }
.realtime-dashboard .quick-action-link--holidays { --action-color:#c28a1d; --action-tint:#fff9eb; }
.realtime-dashboard .quick-action-link--crafts { --action-color:#13877e; --action-tint:#edf9f6; }
.realtime-dashboard .quick-action-link--notifications { --action-color:#1984a0; --action-tint:#eef9fc; }
.realtime-dashboard .quick-action-link--reservations { --action-color:#45877a; --action-tint:#f0f8f5; }
.realtime-dashboard .quick-action-link--notices { --action-color:#c16e25; --action-tint:#fff6ed; }
.realtime-dashboard .quick-action-link--imprisonment { --action-color:#ad4e53; --action-tint:#fff2f2; }
.realtime-dashboard .quick-action-link .quick-action-label { display:block; }
.realtime-dashboard .quick-action-link .badge { position:absolute; top:10px; left:10px; min-width:25px; padding:5px 7px; border:2px solid #fff; border-radius:20px; color:#fff; font-size:10px; font-weight:800; box-shadow:0 2px 7px rgba(25,45,65,.12); }
body.app-theme-dark .realtime-dashboard .quick-actions-heading h3 { color:#e8eef3!important; }
body.app-theme-dark .realtime-dashboard .quick-actions-heading p { color:#aebdca; }
body.app-theme-dark .realtime-dashboard .quick-actions-heading-icon { color:#86d2c7; background:#203d42; }
body.app-theme-dark .realtime-dashboard .quick-action-link { border-color:color-mix(in srgb,var(--action-color) 30%,#344452)!important; color:#e5edf2!important; background:linear-gradient(145deg,#1b2a35 0%,color-mix(in srgb,var(--action-color) 11%,#1b2a35) 100%)!important; box-shadow:0 5px 14px rgba(0,0,0,.16)!important; }
body.app-theme-dark .realtime-dashboard .quick-action-link i { background:color-mix(in srgb,var(--action-color) 21%,#1b2a35); }
body.app-theme-dark .realtime-dashboard .quick-action-link .badge { border-color:#1b2a35; }
@media(max-width:767px) { .realtime-dashboard .quick-actions-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; } .realtime-dashboard .quick-action-link { min-height:104px; padding:14px 8px 11px; font-size:11px; } }
@media(max-width:380px) { .realtime-dashboard .quick-actions-grid { grid-template-columns:1fr 1fr; gap:8px; } .realtime-dashboard .quick-action-link .badge { top:6px; left:6px; } }
@media(max-width:767px) { .realtime-hero { align-items:flex-start; flex-direction:column; padding:18px; } .realtime-hero-actions { width:100%; justify-content:space-between; } }
</style>
@endpush

@section('content')
<div class="container-fluid realtime-dashboard" dir="rtl">
    <!-- Header -->
    <div class="realtime-hero">
        <div class="realtime-hero-copy">
            <div class="realtime-hero-icon"><i class="fas fa-chart-line"></i></div>
            <div>
                <h1>{{ __('مركز التحكم التفاعلي') }}</h1>
                <p>{{ __('تحديثات فورية للإحصائيات والأنشطة') }} · تحديث تلقائي كل 30 ثانية</p>
            </div>
        </div>
        <div class="realtime-hero-actions">
            <span class="realtime-status"><span class="live-indicator"></span>{{ __('متصل') }}</span>
            <button class="btn btn-primary font-weight-bold" onclick="refreshAllData(this)">
                <i class="fas fa-sync-alt ml-2"></i>{{ __('تحديث الآن') }}
            </button>
        </div>
    </div>

    <!-- System Alerts -->
    <div id="systemAlerts" class="mb-8">
        <!-- Alerts will be loaded here -->
    </div>

    <!-- Stats Grid -->
    <div class="row mb-8">
        @can('index employees')
        <!-- Employees Stats -->
        <div class="col-xl-3 col-lg-6 mb-4">
            <div class="stats-card stats-card-employees">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="font-size-h2 mb-2 realtime-counter" id="totalEmployees">-</h3>
                        <p class="text-white-75 mb-0">{{ __('إجمالي الموظفين') }}</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-white-25">
                    <div class="d-flex justify-content-between">
                        <span>{{ __('الحضور اليوم') }}</span>
                        <span class="font-weight-bold realtime-counter" id="presentToday">-</span>
                    </div>
                    <div class="progress mt-2" style="height: 4px;">
                        <div class="progress-bar bg-white" id="attendanceProgress" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>

        @endcan
        @can('index requests')
        <!-- Requests Stats -->
        <div class="col-xl-3 col-lg-6 mb-4">
            <div class="stats-card stats-card-requests">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="font-size-h2 mb-2 realtime-counter" id="totalRequests">-</h3>
                        <p class="text-white-75 mb-0">{{ __('إجمالي الطلبات') }}</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-clipboard-list fa-2x"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-white-25">
                    <div class="d-flex justify-content-between">
                        <span>{{ __('طلبات معلقة') }}</span>
                        <span class="font-weight-bold realtime-counter" id="pendingRequests">-</span>
                    </div>
                    <div class="progress mt-2" style="height: 4px;">
                        <div class="progress-bar bg-white" id="requestsProgress" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>

        @endcan
        @can('index craft_licenses')
        <!-- Crafts Stats -->
        <div class="col-xl-3 col-lg-6 mb-4">
            <div class="stats-card stats-card-crafts">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="font-size-h2 mb-2 realtime-counter" id="totalCrafts">-</h3>
                        <p class="text-white-75 mb-0">{{ __('الرخص الحرفية') }}</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-tools fa-2x"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-white-25">
                    <div class="d-flex justify-content-between">
                        <span>{{ __('نشطة') }}</span>
                        <span class="font-weight-bold realtime-counter" id="activeCrafts">-</span>
                    </div>
                    <div class="progress mt-2" style="height: 4px;">
                        <div class="progress-bar bg-white" id="craftsProgress" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>

        @endcan
        @can('index engineerings')
        <!-- Engineering Stats -->
        <div class="col-xl-3 col-lg-6 mb-4">
            <div class="stats-card stats-card-engineering">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="font-size-h2 mb-2 realtime-counter" id="totalEngineering">-</h3>
                        <p class="text-white-75 mb-0">{{ __('ملفات الهندسة') }}</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-drafting-compass fa-2x"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-white-25">
                    <div class="d-flex justify-content-between">
                        <span>{{ __('مكتملة') }}</span>
                        <span class="font-weight-bold realtime-counter" id="completedEngineering">-</span>
                    </div>
                    <div class="progress mt-2" style="height: 4px;">
                        <div class="progress-bar bg-white" id="engineeringProgress" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>
    @endcan
    </div>

    <!-- Reservations, Notices, Imprisonment -->
    @canany(['index reservations', 'index notices', 'index imprisonment_orders'])
    <div class="row mb-8">
        @can('index reservations')
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="stats-card stats-card-reservations">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="font-size-h2 mb-2 realtime-counter" id="totalReservations">-</h3>
                        <p class="mb-0 opacity-75">{{ __('الحجوزات') }}</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-calendar-alt fa-2x"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-dark-10">
                    <div class="d-flex justify-content-between">
                        <span>{{ __('حجوزات اليوم') }}</span>
                        <span class="font-weight-bold realtime-counter" id="reservationsToday">-</span>
                    </div>
                </div>
            </div>
        </div>
        @endcan
        @can('index notices')
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="stats-card stats-card-notices">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="font-size-h2 mb-2 realtime-counter" id="totalNotices">-</h3>
                        <p class="mb-0 opacity-75">{{ __('الإخطارات') }}</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-bell fa-2x"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-dark-10">
                    <div class="d-flex justify-content-between">
                        <span>{{ __('جديدة اليوم') }}</span>
                        <span class="font-weight-bold realtime-counter" id="noticesToday">-</span>
                    </div>
                </div>
            </div>
        </div>
        @endcan
        @can('index imprisonment_orders')
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="stats-card stats-card-imprisonment">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="font-size-h2 mb-2 realtime-counter" id="totalImprisonment">-</h3>
                        <p class="mb-0 opacity-75">{{ __('أوامر الحبس') }}</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-gavel fa-2x"></i>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-dark-10">
                    <div class="d-flex justify-content-between">
                        <span>{{ __('جديدة اليوم') }}</span>
                        <span class="font-weight-bold realtime-counter" id="imprisonmentToday">-</span>
                    </div>
                </div>
            </div>
        </div>
        @endcan
    </div>
    @endcanany

    <!-- Charts and Timeline -->
    <div class="row mb-8">
        <!-- Heatmap -->
        <div class="col-xl-8 mb-4">
            <div class="card card-custom">
                <div class="card-header border-0 py-5">
                    <h3 class="card-title font-weight-bolder text-dark">
                        {{ __('خريطة التوزيع الجغرافي') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="heatmap-container">
                        <canvas id="heatmapChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Timeline -->
        <div class="col-xl-4 mb-4">
            <div class="card card-custom">
                <div class="card-header border-0 py-5">
                    <h3 class="card-title font-weight-bolder text-dark">
                        {{ __('النشاط المباشر') }}
                        <span class="live-indicator ml-2"></span>
                    </h3>
                    @if(auth()->user()?->hasAnyRole(['admin', 'super-admin', 'super_user']))
                        <div class="card-toolbar">
                            <a href="{{ route('dashboard.realtime.activity-log') }}" class="btn btn-sm btn-light-primary font-weight-bold">
                                <i class="fas fa-list ml-1"></i> عرض الكل
                            </a>
                        </div>
                    @endif
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <div id="liveTimeline">
                        <!-- Timeline items will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Charts Section -->
    <div class="row mb-8">
        <!-- Monthly Trends Line Chart -->
        <div class="col-xl-6 mb-4">
            <div class="card card-custom" style="background: linear-gradient(135deg, #fff 0%, #f8fafd 100%);border: 1px solid rgba(54,153,255,0.1);">
                <div class="card-header border-0 py-5" style="background: transparent;">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(54,153,255,0.15), rgba(54,153,255,0.05));box-shadow: 0 4px 12px rgba(54,153,255,0.15);">
                            <span class="symbol-label">
                                <i class="fas fa-chart-line text-primary" style="font-size: 18px;"></i>
                            </span>
                        </div>
                        <div>
                            <h3 class="card-title font-weight-bolder text-dark" style="font-size: 16px;">
                                {{ __('إجمالي المعاملات الشهرية') }}
                            </h3>
                            <p class="text-muted font-size-sm mb-0">تتبع المعاملات خلال الأشهر الستة الماضية</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="background: linear-gradient(180deg, rgba(54,153,255,0.03), rgba(54,153,255,0.01));border-radius: 12px;padding: 15px;">
                        <canvas id="monthlyTrendsChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Comparison Bar Chart -->
        <div class="col-xl-6 mb-4">
            <div class="card card-custom" style="background: linear-gradient(135deg, #fff 0%, #fffbeb 100%);border: 1px solid rgba(255,168,0,0.1);">
                <div class="card-header border-0 py-5" style="background: transparent;">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(255,168,0,0.15), rgba(255,168,0,0.05));box-shadow: 0 4px 12px rgba(255,168,0,0.15);">
                            <span class="symbol-label">
                                <i class="fas fa-chart-bar text-warning" style="font-size: 18px;"></i>
                            </span>
                        </div>
                        <div>
                            <h3 class="card-title font-weight-bolder text-dark" style="font-size: 16px;">
                                {{ __('مقارنة الإيرادات الشهرية') }}
                            </h3>
                            <p class="text-muted font-size-sm mb-0">تحليل الإيرادات حسب الشهر</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="background: linear-gradient(180deg, rgba(255,168,0,0.03), rgba(255,168,0,0.01));border-radius: 12px;padding: 15px;">
                        <canvas id="revenueComparisonChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-8">
        <!-- Status Distribution Donut Chart -->
        <div class="col-xl-4 mb-4">
            <div class="card card-custom" style="background: linear-gradient(135deg, #fff 0%, #faf5ff 100%);border: 1px solid rgba(137,80,252,0.1);">
                <div class="card-header border-0 py-5" style="background: transparent;">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(137,80,252,0.15), rgba(137,80,252,0.05));box-shadow: 0 4px 12px rgba(137,80,252,0.15);">
                            <span class="symbol-label">
                                <i class="fas fa-chart-pie text-primary" style="font-size: 18px;"></i>
                            </span>
                        </div>
                        <div>
                            <h3 class="card-title font-weight-bolder text-dark" style="font-size: 16px;">
                                {{ __('إحصائيات حسب الحالة') }}
                            </h3>
                            <p class="text-muted font-size-sm mb-0">توزيع الطلبات حسب حالتها</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="background: linear-gradient(180deg, rgba(137,80,252,0.03), rgba(137,80,252,0.01));border-radius: 12px;padding: 15px;">
                        <canvas id="statusDistributionChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Most Used Services -->
        <div class="col-xl-4 mb-4">
            <div class="card card-custom" style="background: linear-gradient(135deg, #fff 0%, #f0fdfa 100%);border: 1px solid rgba(27,197,189,0.1);">
                <div class="card-header border-0 py-5" style="background: transparent;">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(27,197,189,0.15), rgba(27,197,189,0.05));box-shadow: 0 4px 12px rgba(27,197,189,0.15);">
                            <span class="symbol-label">
                                <i class="fas fa-list-ol text-success" style="font-size: 18px;"></i>
                            </span>
                        </div>
                        <div>
                            <h3 class="card-title font-weight-bolder text-dark" style="font-size: 16px;">
                                {{ __('أكثر الخدمات استخداماً') }}
                            </h3>
                            <p class="text-muted font-size-sm mb-0">الخدمات الأكثر طلباً</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="mostUsedServices">
                        <!-- Will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Latest Internal Actions -->
        <div class="col-xl-4 mb-4">
            <div class="card card-custom" style="background: linear-gradient(135deg, #fff 0%, #fef2f2 100%);border: 1px solid rgba(246,78,96,0.1);">
                <div class="card-header border-0 py-5" style="background: transparent;">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(246,78,96,0.15), rgba(246,78,96,0.05));box-shadow: 0 4px 12px rgba(246,78,96,0.15);">
                            <span class="symbol-label">
                                <i class="fas fa-cogs text-danger" style="font-size: 18px;"></i>
                            </span>
                        </div>
                        <div>
                            <h3 class="card-title font-weight-bolder text-dark" style="font-size: 16px;">
                                {{ __('آخر الإجراءات الداخلية') }}
                            </h3>
                            <p class="text-muted font-size-sm mb-0">النشاطات الأخيرة</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="internalActions">
                        <!-- Will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Statistics Section -->
    <div class="row mb-8">
        <!-- Weekly Activity Chart -->
        <div class="col-xl-8 mb-4">
            <div class="card card-custom" style="background: linear-gradient(135deg, #fff 0%, #f0f9ff 100%);border: 1px solid rgba(54,153,255,0.1);">
                <div class="card-header border-0 py-5" style="background: transparent;">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(54,153,255,0.15), rgba(54,153,255,0.05));box-shadow: 0 4px 12px rgba(54,153,255,0.15);">
                            <span class="symbol-label">
                                <i class="fas fa-chart-area text-primary" style="font-size: 18px;"></i>
                            </span>
                        </div>
                        <div>
                            <h3 class="card-title font-weight-bolder text-dark" style="font-size: 16px;">
                                {{ __('النشاط الأسبوعي') }}
                            </h3>
                            <p class="text-muted font-size-sm mb-0">تتبع النشاط خلال الأسبوع الحالي</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="background: linear-gradient(180deg, rgba(54,153,255,0.03), rgba(54,153,255,0.01));border-radius: 12px;padding: 15px;">
                        <canvas id="weeklyActivityChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="col-xl-4 mb-4">
            <div class="card card-custom" style="background: linear-gradient(135deg, #fff 0%, #f5f3ff 100%);border: 1px solid rgba(139,92,246,0.1);">
                <div class="card-header border-0 py-5" style="background: transparent;">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(139,92,246,0.15), rgba(139,92,246,0.05));box-shadow: 0 4px 12px rgba(139,92,246,0.15);">
                            <span class="symbol-label">
                                <i class="fas fa-tachometer-alt text-primary" style="font-size: 18px;"></i>
                            </span>
                        </div>
                        <div>
                            <h3 class="card-title font-weight-bolder text-dark" style="font-size: 16px;">
                                {{ __('إحصائيات سريعة') }}
                            </h3>
                            <p class="text-muted font-size-sm mb-0">ملخص عام</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="quickStats">
                        <!-- Will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        @can('store requests')
        <div class="col-xl-12">
            <div class="card card-custom quick-actions-card">
                <div class="card-header border-0 py-5">
                    <div class="quick-actions-heading"><span class="quick-actions-heading-icon"><i class="fas fa-bolt"></i></span><div><h3>{{ __('إجراءات سريعة') }}</h3><p>انتقل مباشرة إلى المهام الأكثر استخداماً</p></div></div>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <div class="quick-action-cell">
                            <a href="{{ route('requests.index') }}" class="quick-action-link quick-action-link--requests btn btn-block">
                                <i class="fas fa-clipboard-list"></i><span class="quick-action-label">{{ __('الطلبات') }}</span>
                            </a>
                        </div>
        @endcan
        @can('index employee_holiday')
                        <div class="quick-action-cell">
                            <a href="{{ route('EmployeeHolidays.index') }}" class="quick-action-link quick-action-link--holidays btn btn-block">
                                <i class="fas fa-calendar-check"></i><span class="quick-action-label">{{ __('الموافقة على الإجازات') }}</span>
                                <span class="badge badge-danger alert-badge" id="pendingHolidaysBadge">0</span>
                            </a>
                        </div>
        @endcan
        @can('index craft_licenses')
                        <div class="quick-action-cell">
                            <a href="{{ route('craft_licenses.index') }}" class="quick-action-link quick-action-link--crafts btn btn-block">
                                <i class="fas fa-tools"></i><span class="quick-action-label">{{ __('الرخص الحرفية') }}</span>
                                <span class="badge badge-warning alert-badge" id="renewalPendingBadge">0</span>
                            </a>
                        </div>
        @endcan
        @can('index notifications')
                        <div class="quick-action-cell">
                            <a href="{{ route('notifications.index') }}" class="quick-action-link quick-action-link--notifications btn btn-block">
                                <i class="fas fa-bell"></i><span class="quick-action-label">{{ __('الإشعارات') }}</span>
                                <span class="badge badge-danger alert-badge" id="unreadNotificationsBadge">0</span>
                            </a>
                        </div>
        @endcan
        @can('index reservations')
                        <div class="quick-action-cell">
                            <a href="{{ route('reservations.index') }}" class="quick-action-link quick-action-link--reservations btn btn-block">
                                <i class="fas fa-calendar-alt"></i><span class="quick-action-label">{{ __('الحجوزات') }}</span>
                            </a>
                        </div>
        @endcan
        @can('index notices')
                        <div class="quick-action-cell">
                            <a href="{{ route('notices.index') }}" class="quick-action-link quick-action-link--notices btn btn-block">
                                <i class="fas fa-bell"></i><span class="quick-action-label">{{ __('الإخطارات') }}</span>
                            </a>
                        </div>
        @endcan
        @can('index imprisonment_orders')
                        <div class="quick-action-cell">
                            <a href="{{ route('imprisonment_orders.index') }}" class="quick-action-link quick-action-link--imprisonment btn btn-block">
                                <i class="fas fa-gavel"></i><span class="quick-action-label">{{ __('أوامر الحبس') }}</span>
                            </a>
                        </div>
        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let dashboardData = null;
let updateInterval = null;
let heatmapChart = null;
let monthlyTrendsChart = null;
let revenueComparisonChart = null;
let statusDistributionChart = null;
let weeklyActivityChart = null;

// Initialize dashboard
$(document).ready(function() {
    loadDashboardData();
    startRealTimeUpdates();
});

function loadDashboardData() {
    $.get('/dashboard/realtime-stats')
        .done(function(data) {
            dashboardData = data;
            updateAllStats(data);
            updateCharts(data);
            updateTimeline(data.timeline);
            updateAlerts(data.system_alerts || []);
        })
        .fail(function() {
            console.error('Failed to load dashboard data');
        });
}

function updateAllStats(data) {
    // Employee stats
    $('#totalEmployees').text(data.employees.total);
    $('#presentToday').text(data.employees.present_today);
    $('#attendanceProgress').css('width', data.employees.attendance_rate + '%');

    // Request stats
    $('#totalRequests').text(data.requests.total);
    $('#pendingRequests').text(data.requests.pending);
    $('#requestsProgress').css('width', data.requests.completion_rate + '%');

    // Craft stats
    $('#totalCrafts').text(data.crafts.total);
    $('#activeCrafts').text(data.crafts.active);
    $('#craftsProgress').css('width', (data.crafts.total > 0 ? ((data.crafts.active / data.crafts.total) * 100) : 0) + '%');

    // Engineering stats
    $('#totalEngineering').text(data.engineering.total);
    $('#completedEngineering').text(data.engineering.completed);
    $('#engineeringProgress').css('width', (data.engineering.total > 0 ? ((data.engineering.completed / data.engineering.total) * 100) : 0) + '%');

    // Reservations, Notices, Imprisonment
    if (data.reservations) {
        $('#totalReservations').text(data.reservations.total);
        $('#reservationsToday').text(data.reservations.today);
    }
    if (data.notices) {
        $('#totalNotices').text(data.notices.total);
        $('#noticesToday').text(data.notices.new_today);
    }
    if (data.imprisonment) {
        $('#totalImprisonment').text(data.imprisonment.total);
        $('#imprisonmentToday').text(data.imprisonment.new_today);
    }

    // Update badges
    $('#pendingHolidaysBadge').text(data.holidays.pending_holidays);
    $('#renewalPendingBadge').text(data.crafts.renewal_pending);
    $('#unreadNotificationsBadge').text(data.notifications.unread);

    // Add animation to counters
    $('.realtime-counter').addClass('text-primary');
    setTimeout(() => {
        $('.realtime-counter').removeClass('text-primary');
    }, 500);
}

function updateCharts(data) {
    const heatmapCtx = document.getElementById('heatmapChart').getContext('2d');
    const dashboardStyle = getComputedStyle(document.querySelector('.realtime-dashboard'));
    const chartLabelColor = dashboardStyle.getPropertyValue('--rt-muted').trim();
    const chartGridColor = dashboardStyle.getPropertyValue('--rt-line').trim();
    const chartFont = getComputedStyle(document.body).getPropertyValue('--ui-font').trim() || 'Cairo, sans-serif';
    const chartData = {
        labels: (data.heatmap || []).map(item => item.area),
        datasets: [{
            label: '{{ __('الكثافة') }}',
            data: (data.heatmap || []).map(item => item.count),
            backgroundColor: 'rgba(59, 130, 246, .72)',
            hoverBackgroundColor: 'rgba(37, 99, 235, .9)',
            borderRadius: 6,
            maxBarThickness: 34
        }]
    };

    if (heatmapChart) {
        heatmapChart.data = chartData;
        heatmapChart.options.font.family = chartFont;
        heatmapChart.options.scales.x.ticks.color = chartLabelColor;
        heatmapChart.options.scales.y.grid.color = chartGridColor;
        heatmapChart.options.scales.y.ticks.color = chartLabelColor;
        heatmapChart.update('none');
        return;
    }

    heatmapChart = new Chart(heatmapCtx, {
        type: 'bar',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            font: { family: chartFont },
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { color: chartLabelColor } },
                y: { beginAtZero: true, grid: { color: chartGridColor }, ticks: { precision: 0, color: chartLabelColor } }
            }
        }
    });

    // Monthly Trends Chart
    updateMonthlyTrendsChart(data.monthly_trends || []);

    // Revenue Comparison Chart
    updateRevenueComparisonChart(data.revenue_comparison || []);

    // Status Distribution Chart
    updateStatusDistributionChart(data.status_distribution || []);

    // Most Used Services
    updateMostUsedServices(data.most_used_services || []);

    // Internal Actions
    updateInternalActions(data.internal_actions || []);

    // Weekly Activity Chart
    updateWeeklyActivityChart(data.weekly_activity || []);

    // Quick Stats
    updateQuickStats(data.quick_stats || {});
}

function updateMonthlyTrendsChart(data) {
    const ctx = document.getElementById('monthlyTrendsChart');
    if (!ctx) return;

    const labels = data.map(item => item.month || '-');
    const completedData = data.map(item => item.completed || 0);
    const pendingData = data.map(item => item.pending || 0);

    if (monthlyTrendsChart) {
        monthlyTrendsChart.data.labels = labels;
        monthlyTrendsChart.data.datasets[0].data = completedData;
        monthlyTrendsChart.data.datasets[1].data = pendingData;
        monthlyTrendsChart.update('none');
        return;
    }

    monthlyTrendsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'مكتمل',
                    data: completedData,
                    borderColor: '#3699FF',
                    backgroundColor: 'rgba(54, 153, 255, 0.1)',
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'قيد التنفيذ',
                    data: pendingData,
                    borderColor: '#1BC5BD',
                    backgroundColor: 'rgba(27, 197, 189, 0.1)',
                    fill: true,
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { font: { family: 'Cairo, sans-serif' } }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true }
            }
        }
    });
}

function updateRevenueComparisonChart(data) {
    const ctx = document.getElementById('revenueComparisonChart');
    if (!ctx) return;

    const labels = data.map(item => item.month || '-');
    const engineeringData = data.map(item => item.engineering || 0);
    const craftData = data.map(item => item.craft || 0);

    if (revenueComparisonChart) {
        revenueComparisonChart.data.labels = labels;
        revenueComparisonChart.data.datasets[0].data = engineeringData;
        revenueComparisonChart.data.datasets[1].data = craftData;
        revenueComparisonChart.update('none');
        return;
    }

    revenueComparisonChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'هندسية',
                    data: engineeringData,
                    backgroundColor: 'rgba(255, 168, 0, 0.8)',
                    borderRadius: 6
                },
                {
                    label: 'حرفية',
                    data: craftData,
                    backgroundColor: 'rgba(27, 197, 189, 0.8)',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { font: { family: 'Cairo, sans-serif' } }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true }
            }
        }
    });
}

function updateStatusDistributionChart(data) {
    const ctx = document.getElementById('statusDistributionChart');
    if (!ctx) return;

    const labels = data.map(item => item.status || '---');
    const values = data.map(item => item.count || 0);

    if (statusDistributionChart) {
        statusDistributionChart.data.labels = labels;
        statusDistributionChart.data.datasets[0].data = values;
        statusDistributionChart.update('none');
        return;
    }

    statusDistributionChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: ['#3699FF', '#1BC5BD', '#FFA800', '#F64E60'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { font: { family: 'Cairo, sans-serif' } }
                }
            }
        }
    });
}

function updateMostUsedServices(data) {
    const container = document.getElementById('mostUsedServices');
    if (!container) return;

    if (!data.length) {
        container.innerHTML = '<p class="text-muted text-center py-4">لا توجد بيانات</p>';
        return;
    }

    const colors = ['primary', 'success', 'warning', 'danger', 'info'];
    const html = data.map((item, index) => `
        <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded-lg" style="background: rgba(27,197,189,0.05);border: 1px solid rgba(27,197,189,0.1);transition: all 0.3s ease;">
            <div class="d-flex align-items-center">
                <span class="badge badge-${colors[index % colors.length]} mr-3" style="width: 32px;height: 32px;display: flex;align-items: center;justify-content:center;border-radius: 8px;font-weight: 700;font-size: 14px;">${index + 1}</span>
                <div>
                    <span class="font-weight-bold text-dark" style="font-size: 14px;">${item.service || '---'}</span>
                </div>
            </div>
            <span class="badge badge-light-success font-weight-bold" style="font-size: 13px;padding: 6px 12px;border-radius: 6px;">${item.count || 0}</span>
        </div>
    `).join('');

    container.innerHTML = html;
}

function updateInternalActions(data) {
    const container = document.getElementById('internalActions');
    if (!container) return;

    if (!data.length) {
        container.innerHTML = '<p class="text-muted text-center py-4">لا توجد بيانات</p>';
        return;
    }

    const html = data.map(item => `
        <div class="d-flex align-items-start mb-3 p-3 rounded-lg" style="background: rgba(246,78,96,0.05);border: 1px solid rgba(246,78,96,0.1);transition: all 0.3s ease;">
            <div class="symbol symbol-40 mr-3" style="background: linear-gradient(135deg, rgba(246,78,96,0.15), rgba(246,78,96,0.05));box-shadow: 0 4px 12px rgba(246,78,96,0.15);">
                <span class="symbol-label">
                    <i class="fas fa-cog text-danger" style="font-size: 16px;"></i>
                </span>
            </div>
            <div class="flex-grow-1">
                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">${item.action || '---'}</h6>
                <p class="text-muted mb-1" style="font-size: 12px;">${item.description || ''}</p>
                <small class="text-muted" style="font-size: 11px;">${item.time || ''}</small>
            </div>
        </div>
    `).join('');

    container.innerHTML = html;
}

function updateWeeklyActivityChart(data) {
    const ctx = document.getElementById('weeklyActivityChart');
    if (!ctx) return;

    const labels = data.map(item => item.day);
    const requestsData = data.map(item => item.requests);
    const completedData = data.map(item => item.completed);

    if (weeklyActivityChart) {
        weeklyActivityChart.data.labels = labels;
        weeklyActivityChart.data.datasets[0].data = requestsData;
        weeklyActivityChart.data.datasets[1].data = completedData;
        weeklyActivityChart.update('none');
        return;
    }

    weeklyActivityChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'الطلبات',
                    data: requestsData,
                    borderColor: '#3699FF',
                    backgroundColor: 'rgba(54, 153, 255, 0.1)',
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'مكتملة',
                    data: completedData,
                    borderColor: '#1BC5BD',
                    backgroundColor: 'rgba(27, 197, 189, 0.1)',
                    fill: true,
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { font: { family: 'Cairo, sans-serif' } }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true }
            }
        }
    });
}

function updateQuickStats(data) {
    const container = document.getElementById('quickStats');
    if (!container) return;

    const html = `
        <div class="d-flex flex-column gap-3">
            <div class="d-flex justify-content-between align-items-center p-3 rounded-lg" style="background: linear-gradient(135deg, rgba(54,153,255,0.1), rgba(54,153,255,0.05));border: 1px solid rgba(54,153,255,0.2);">
                <div>
                    <span class="text-muted" style="font-size: 12px;">طلبات اليوم</span>
                    <div class="font-weight-bolder text-dark" style="font-size: 20px;">${data.today_requests || 0}</div>
                </div>
                <i class="fas fa-clipboard-list text-primary" style="font-size: 24px;opacity: 0.5;"></i>
            </div>
            <div class="d-flex justify-content-between align-items-center p-3 rounded-lg" style="background: linear-gradient(135deg, rgba(27,197,189,0.1), rgba(27,197,189,0.05));border: 1px solid rgba(27,197,189,0.2);">
                <div>
                    <span class="text-muted" style="font-size: 12px;">مكتملة اليوم</span>
                    <div class="font-weight-bolder text-dark" style="font-size: 20px;">${data.today_completed || 0}</div>
                </div>
                <i class="fas fa-check-circle text-success" style="font-size: 24px;opacity: 0.5;"></i>
            </div>
            <div class="d-flex justify-content-between align-items-center p-3 rounded-lg" style="background: linear-gradient(135deg, rgba(255,168,0,0.1), rgba(255,168,0,0.05));border: 1px solid rgba(255,168,0,0.2);">
                <div>
                    <span class="text-muted" style="font-size: 12px;">قيد الانتظار</span>
                    <div class="font-weight-bolder text-dark" style="font-size: 20px;">${data.pending_count || 0}</div>
                </div>
                <i class="fas fa-clock text-warning" style="font-size: 24px;opacity: 0.5;"></i>
            </div>
            <div class="d-flex justify-content-between align-items-center p-3 rounded-lg" style="background: linear-gradient(135deg, rgba(139,92,246,0.1), rgba(139,92,246,0.05));border: 1px solid rgba(139,92,246,0.2);">
                <div>
                    <span class="text-muted" style="font-size: 12px;">متوسط الإنجاز</span>
                    <div class="font-weight-bolder text-dark" style="font-size: 20px;">${data.avg_completion_time || 0} يوم</div>
                </div>
                <i class="fas fa-hourglass-half text-primary" style="font-size: 24px;opacity: 0.5;"></i>
            </div>
        </div>
    `;

    container.innerHTML = html;
}

function updateTimeline(timeline) {
    const iconMap = { activity: 'fa-history', request: 'fa-clipboard-list', holiday: 'fa-calendar', reservation: 'fa-calendar-alt', notice: 'fa-bell' };
    const bgMap = { activity: 'bg-primary', request: 'bg-primary', holiday: 'bg-warning', reservation: 'bg-info', notice: 'bg-secondary' };
    const timelineHtml = timeline.map(item => `
        <div class="timeline-item ${item.priority === 'high' ? 'priority-high' : ''} mb-4">
            <div class="d-flex align-items-start">
                <div class="symbol symbol-40 mr-3">
                    <div class="symbol-label ${bgMap[item.type] || 'bg-light'}">
                        <i class="fas ${iconMap[item.type] || 'fa-circle'} text-white"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="font-weight-bold text-dark mb-1">${item.title}</h6>
                            <p class="text-muted mb-1">${item.description}</p>
                            <small class="text-muted">${item.user} • ${item.time}</small>
                        </div>
                        ${item.priority === 'high' ? '<span class="badge badge-danger">عاجل</span>' : ''}
                    </div>
                </div>
            </div>
        </div>
    `).join('');

    $('#liveTimeline').html(timelineHtml || '<p class="text-muted text-center">{{ __('لا توجد أنشطة حديثة') }}</p>');
}

function updateAlerts(alerts) {
    const alertsHtml = alerts.map(alert => `
        <div class="alert alert-${alert.type} alert-dismissible fade show" role="alert">
            <div class="alert-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="alert-text">
                ${alert.message}
            </div>
            <div class="alert-actions">
                <a href="${alert.action_url}" class="btn btn-sm btn-${alert.type}">
                    {{ __('عرض التفاصيل') }}
                </a>
            </div>
        </div>
    `).join('');

    $('#systemAlerts').html(alertsHtml);
}

function startRealTimeUpdates() {
    // Update every 30 seconds
    updateInterval = setInterval(() => {
        loadDashboardData();
    }, 30000);
}

function refreshAllData(btn) {
    const originalHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>{{ __('جاري التحديث...') }}';
    btn.disabled = true;

    loadDashboardData();
    setTimeout(() => {
        btn.innerHTML = originalHtml;
        btn.disabled = false;
    }, 1000);
}

// Clean up on page unload
$(window).on('beforeunload', function() {
    if (updateInterval) {
        clearInterval(updateInterval);
    }
});
</script>
@endpush
