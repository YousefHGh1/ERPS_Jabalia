@extends('layout.master')

@section('title')
    {{ __('الطلبات') }}
@endsection

@section('page_title')
    {{ __('controll_panel') }}
@endsection
@section('sub_main')
    {{ __('home') }}
@endsection
@section('sub_title')
    {{ __('الطلبات') }}
@endsection

@push('css')
<style>
    .requests-page {
        --requests-ink: var(--ui-text, #172b4d);
        --requests-muted: var(--ui-muted, #68788f);
        --requests-line: var(--ui-line, #e7edf4);
        --requests-accent: #167d8d;
        --requests-surface: var(--ui-surface, #fff);
    }
    .requests-page .view-page-header { margin-bottom: 1.35rem; border-radius: 14px; }
    .requests-page .card.card-custom { border: 1px solid var(--requests-line) !important; border-radius: 16px; overflow: hidden; }
    .requests-page .card.card-custom > .card-body { padding: clamp(1rem, 2vw, 1.75rem); }
    .requests-page .request-stat-card {
        position: relative; display: flex; align-items: center; gap: .9rem; min-height: 94px;
        padding: 1rem 1.05rem !important; overflow: hidden; background: var(--requests-surface) !important;
        border: 1px solid var(--requests-line); border-radius: 13px; color: var(--requests-ink);
        box-shadow: 0 3px 12px rgba(24, 49, 78, .035); transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }
    .requests-page .request-stat-card::before { content: ""; position: absolute; inset-block: 14px; inset-inline-start: 0; width: 3px; border-radius: 0 3px 3px 0; background: var(--stat-color, var(--requests-accent)); opacity: .42; }
    .requests-page .request-stat-card:hover, .requests-page .request-stat-card:focus-visible { transform: translateY(-2px); border-color: color-mix(in srgb, var(--stat-color, var(--requests-accent)) 38%, var(--requests-line)); box-shadow: 0 8px 20px rgba(24, 49, 78, .09); text-decoration: none; }
    .requests-page .request-stat-card:focus-visible { outline: 3px solid color-mix(in srgb, var(--stat-color, var(--requests-accent)) 28%, transparent); outline-offset: 2px; }
    .requests-page .request-stat-icon { display: grid; flex: 0 0 42px; width: 42px; height: 42px; place-items: center; border-radius: 12px; color: var(--stat-color, var(--requests-accent)); background: color-mix(in srgb, var(--stat-color, var(--requests-accent)) 10%, var(--requests-surface)); font-size: 1rem; }
    .requests-page .request-stat-copy { min-width: 0; }
    .requests-page .request-stat-label { display: block; margin-bottom: .2rem; color: var(--requests-muted); font-size: .79rem; font-weight: 700; line-height: 1.35; }
    .requests-page .request-stat-value { display: block; color: var(--requests-ink); font-size: 1.45rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .requests-page .request-stat-card--total { --stat-color: #2764b5; }
    .requests-page .request-stat-card--urgent { --stat-color: #d64550; }
    .requests-page .request-stat-card--overdue { --stat-color: #b36a12; }
    .requests-page .request-stat-card--soon { --stat-color: #167d8d; }
    .requests-page .request-stat-card--pending { --stat-color: #23845b; }
    .requests-page .request-stat-card.is-active { border-color: color-mix(in srgb, var(--stat-color) 43%, var(--requests-line)); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--stat-color) 12%, transparent), 0 5px 14px rgba(24, 49, 78, .06); }
    .requests-page .request-stat-card.is-active::before { opacity: 1; }
    .requests-page .request-filters { padding: clamp(1rem, 2vw, 1.6rem) !important; background: var(--ui-surface-2, #f7f9fc) !important; border: 1px solid var(--requests-line) !important; border-radius: 14px !important; }
    .requests-page .request-filters label { color: var(--requests-ink) !important; font-size: .82rem; }
    .requests-page .request-filters .form-control { min-height: 42px; border: 1px solid var(--requests-line); border-radius: 9px; background-color: var(--requests-surface); color: var(--requests-ink); }
    .requests-page .request-filters .form-control:focus { border-color: #5babb5; box-shadow: 0 0 0 3px rgba(22, 125, 141, .12); }
    .requests-page .requests-table-shell { overflow: hidden; border: 1px solid var(--requests-line); border-radius: 13px; }
    .requests-page .requests-table { min-width: 850px; margin-bottom: 0; }
    .requests-page .requests-table thead th { padding: .95rem .85rem; color: var(--requests-muted); background: var(--ui-surface-2, #f5f8fb); border-top: 0; border-bottom: 1px solid var(--requests-line); font-size: .78rem; font-weight: 800; white-space: nowrap; }
    .requests-page .requests-table tbody td { padding: .9rem .85rem; color: var(--ui-text-2, #34445b); border-top: 1px solid var(--requests-line); vertical-align: middle; }
    .requests-page .requests-table tbody tr { transition: background-color .16s ease; }
    .requests-page .requests-table tbody tr:hover { background: var(--ui-surface-2, #f8fbfd); }
    .requests-page .js-request-type-workflows { padding: .45rem .7rem; border-radius: 7px; font-size: .78rem; transition: box-shadow .15s ease, background-color .15s ease; }
    .requests-page .js-request-type-workflows:hover { background: #d8f0f2; box-shadow: 0 0 0 2px rgba(22, 125, 141, .12); }
    .requests-page .js-request-type-workflows:focus-visible { outline: 3px solid rgba(22, 125, 141, .3); outline-offset: 2px; }
    .requests-page .request-pagination { gap: .75rem; }
    .requests-page .request-pagination .pagination { margin-bottom: 0; }

    /* Add-request modal: appearance only; form fields and behavior remain untouched. */
    #addRequestModal {
        --add-modal-ink: var(--ui-text, #1c2d3b);
        --add-modal-muted: var(--ui-muted, #687b88);
        --add-modal-line: var(--ui-line, #e2e9eb);
        --add-modal-surface: var(--ui-surface, #fff);
        --add-modal-soft: var(--ui-surface-2, #f4f8f7);
        --add-modal-accent: #187b6c;
    }
    #addRequestModal .modal-dialog { max-width: min(1220px, calc(100vw - 2rem)); margin: 1rem auto; }
    #addRequestModal .modal-content {
        overflow: hidden; border: 1px solid var(--add-modal-line); border-radius: 18px;
        background: var(--add-modal-surface); box-shadow: 0 24px 72px rgba(19, 46, 48, .22) !important;
    }
    #addRequestModal .modal-header {
        position: relative; min-height: 82px; padding: 1.15rem 1.6rem !important;
        background: linear-gradient(112deg, #145c55 0%, #187b6c 58%, #23927a 100%) !important;
    }
    #addRequestModal .modal-header::after {
        position: absolute; right: 0; bottom: 0; left: 0; height: 3px;
        background: linear-gradient(90deg, rgba(255,255,255,.15), rgba(255,255,255,.62), rgba(255,255,255,.15));
        content: "";
    }
    #addRequestModal .modal-title { color: #fff !important; font-size: 1.08rem; letter-spacing: .01em; }
    #addRequestModal .modal-title i { display: grid; width: 42px; height: 42px; place-items: center; border-radius: 12px; background: rgba(255,255,255,.15); color: #fff !important; }
    #addRequestModal .modal-header .close { color: #fff; opacity: .86; text-shadow: none; }
    #addRequestModal .modal-header .close:hover, #addRequestModal .modal-header .close:focus { color: #fff; opacity: 1; }
    #addRequestModal .modal-body {
        max-height: calc(100vh - 190px); padding: clamp(1rem, 2.2vw, 1.8rem) !important;
        background: var(--add-modal-soft);
    }
    #addRequestModal .modal-body > .row { margin-bottom: .25rem; }
    #addRequestModal .modal-body .card.card-custom {
        height: 100%; margin-bottom: 1rem; border: 1px solid var(--add-modal-line) !important;
        border-radius: 13px; background: var(--add-modal-surface); box-shadow: 0 3px 12px rgba(23, 54, 53, .045);
    }
    #addRequestModal .modal-body .card.card-custom > .card-body { padding: clamp(1rem, 1.7vw, 1.45rem); }
    #addRequestModal .modal-body > .row:first-child .card.card-custom { border-inline-start: 3px solid #6fb8a2 !important; }
    #addRequestModal .request-create-form > .row { align-items: stretch; }
    #addRequestModal .request-create-form > .row > [class*="col-"] { display: flex; flex-direction: column; }
    #addRequestModal .request-create-form > .row > [class*="col-"] > .card { flex: 1 1 auto; }
    #addRequestModal .request-create-form .card-header {
        min-height: 54px; padding: .9rem 1.2rem; border-bottom: 1px solid var(--add-modal-line);
        background: linear-gradient(90deg, var(--add-modal-soft), var(--add-modal-surface));
    }
    #addRequestModal .request-create-form .card-title { margin: 0; color: var(--add-modal-ink); font-size: .95rem; font-weight: 800; }
    #addRequestModal .request-create-form label { color: var(--add-modal-ink); font-size: .82rem; font-weight: 700; line-height: 1.45; }
    #addRequestModal .request-create-form .form-group.d-flex { display: block !important; margin-bottom: 1rem; }
    #addRequestModal .request-create-form .form-group.d-flex > label { display: block; min-width: 0 !important; margin: 0 0 .42rem !important; padding-top: 0 !important; white-space: normal !important; }
    #addRequestModal .request-create-form .form-control,
    #addRequestModal .modal-body > .row:first-child .form-control {
        min-height: 42px; padding: .55rem .75rem; border: 1px solid var(--add-modal-line);
        border-radius: 9px; background-color: var(--add-modal-surface); color: var(--add-modal-ink);
        box-shadow: inset 0 1px 2px rgba(24, 52, 52, .025); transition: border-color .15s ease, box-shadow .15s ease;
    }
    #addRequestModal .request-create-form .form-control:focus,
    #addRequestModal .modal-body > .row:first-child .form-control:focus {
        border-color: #52a995; outline: 0; box-shadow: 0 0 0 3px rgba(31, 133, 111, .14);
    }
    #addRequestModal .request-create-form input[readonly] { background: var(--add-modal-soft) !important; }
    #addRequestModal .request-create-form .form-text { margin-top: .42rem; line-height: 1.6; }
    #addRequestModal .request-create-form .invalid-feedback { margin-top: .25rem; }
    #addRequestModal .request-create-form .select2-container--default .select2-selection--single {
        min-height: 42px; border: 1px solid var(--add-modal-line); border-radius: 9px; background: var(--add-modal-surface);
    }
    #addRequestModal .request-create-form .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 40px; color: var(--add-modal-ink); }
    #addRequestModal .request-create-form .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; }
    #addRequestModal #modal_request-workflow-steps { padding: .8rem; border: 1px dashed #c8dcda; border-radius: 10px; background: var(--add-modal-soft); }
    #addRequestModal #modal_request-workflow-steps:empty { display: none; }
    #addRequestModal #modal_request-workflow-steps .list-group-item { border-color: var(--add-modal-line); background: var(--add-modal-surface); }
    #addRequestModal .modal-footer { gap: .55rem; padding: .9rem 1.4rem; background: var(--add-modal-surface); }
    #addRequestModal .modal-footer .btn { min-height: 42px; padding-inline: 1rem; border-radius: 9px; font-weight: 700; }
    #addRequestModal .modal-footer .btn-primary { background: #187b6c; border-color: #187b6c; box-shadow: 0 3px 8px rgba(24, 123, 108, .2); }
    #addRequestModal .modal-footer .btn-primary:hover, #addRequestModal .modal-footer .btn-primary:focus { background: #126657; border-color: #126657; }
    #addRequestModal .modal-footer .btn:focus-visible { outline: 3px solid rgba(31, 133, 111, .3); outline-offset: 2px; }

    @media (max-width: 767.98px) {
        .requests-page .view-page-header { margin-bottom: 1rem; }
        .requests-page .request-stat-card { min-height: 82px; padding: .8rem !important; gap: .65rem; }
        .requests-page .request-stat-icon { flex-basis: 36px; width: 36px; height: 36px; }
        .requests-page .request-stat-value { font-size: 1.25rem; }
        .requests-page .request-stat-label { font-size: .72rem; }
        .requests-page .request-pagination { align-items: flex-start !important; }
        .requests-page .request-pagination > div { width: 100%; }
        .requests-page .request-pagination .pagination { flex-wrap: wrap; }
        #addRequestModal .modal-dialog { max-width: none; margin: .35rem; }
        #addRequestModal .modal-content { border-radius: 13px; }
        #addRequestModal .modal-header { min-height: 68px; padding: .8rem 1rem !important; }
        #addRequestModal .modal-title { font-size: .96rem; }
        #addRequestModal .modal-title i { width: 36px; height: 36px; margin-inline: .5rem !important; }
        #addRequestModal .modal-body { max-height: calc(100dvh - 155px); padding: .8rem !important; }
        #addRequestModal .modal-body .card.card-custom > .card-body { padding: .9rem; }
        #addRequestModal .modal-footer { justify-content: stretch; padding: .7rem .8rem; }
        #addRequestModal .modal-footer .btn { flex: 1 1 auto; }
    }
    @media (prefers-reduced-motion: reduce) {
        .requests-page .request-stat-card, .requests-page .requests-table tbody tr, .requests-page .js-request-type-workflows { transition: none; }
        #addRequestModal .request-create-form .form-control { transition: none; }
    }
</style>
@endpush

@section('content')
    <div class="container-fluid requests-page">
        {{-- ترويسة الصفحة — موحّدة مع هوية القسم --}}
        <x-page-header
            :title="__('الطلبات')"
            :subtitle="__('إدارة وتصفح سجلات الطلبات')"
            icon="fa-file-lines"
        >
            <x-slot name="actions">
                @can('update requests')
                    <form method="POST" action="{{ route('request-workflows.resend-notifications') }}" class="d-inline" onsubmit="return confirm('سيُعاد إرسال إشعار داخل النظام ورسالة SMS إذا كانت مفعّلة لكل الموظفين المسؤولين عن الطلبات التي ما زالت قيد الانتظار{{ request()->filled('request_type_id') ? ' لنوع الطلب المحدد' : '' }}. هل تريد المتابعة؟');">
                        @csrf
                        @if(request()->filled('request_type_id'))
                            <input type="hidden" name="request_type_id" value="{{ request('request_type_id') }}">
                        @endif
                        <button type="submit" class="btn btn-light-warning font-weight-bolder">
                            <i class="fas fa-bell"></i> إعادة تنبيه الموظفين
                        </button>
                    </form>
                @endcan
                <a href="#" class="btn btn-light-success font-weight-bolder" data-toggle="collapse"
                    data-target="#collapseSearch">
                    <i class="fas fa-search"></i> {{ __('بحث') }}
                </a>
                @can('store requests')
                    <a href="#" class="btn btn-primary font-weight-bolder" data-toggle="modal" data-target="#addRequestModal">
                        <i class="fas fa-plus"></i> {{ __('إضافة جديد') }}
                    </a>
                @endcan
            </x-slot>
        </x-page-header>

        <div class="card card-custom gutter-b shadow-sm border-0">
            <div class="card-body">
                @php
                    $requestStats = $requestStats ?? ['total' => 0, 'urgent' => 0, 'overdue' => 0, 'due_soon' => 0, 'pending' => 0];
                    $monitor = request('monitor');
                    $hasRequestFilters = collect(request()->only(['search', 'request_type_id', 'status_id', 'mokalaf_id', 'monitor', 'is_urgent', 'from_date', 'to_date']))
                        ->contains(fn ($value) => $value !== null && $value !== '');
                @endphp
                @if (session('reminder_resend_result'))
                    <div class="alert alert-info">
                        أُعيد إرسال التنبيه إلى {{ session('reminder_resend_result')['employees'] }} موظف مسؤول عن {{ session('reminder_resend_result')['requests'] }} من أصل {{ session('reminder_resend_result')['pending_requests'] }} طلباً قيد الانتظار. قد تتعذر تنبيهات الطلبات التي لا تملك مساراً نشطاً أو موظفاً مسؤولاً.
                    </div>
                @endif
                <div class="row mb-7">
                    <div class="col-xl col-md-4 col-sm-6 mb-4">
                        <a href="{{ route('requests.index') }}" class="request-stat-card request-stat-card--total text-decoration-none h-100 {{ $hasRequestFilters ? '' : 'is-active' }}">
                            <span class="request-stat-icon"><i class="fas fa-folder-open" aria-hidden="true"></i></span>
                            <span class="request-stat-copy"><span class="request-stat-label">{{ __('إجمالي الطلبات') }}</span><span class="request-stat-value">{{ $requestStats['total'] }}</span></span>
                        </a>
                    </div>
                    <div class="col-xl col-md-4 col-sm-6 mb-4">
                        <a href="{{ route('requests.index', ['is_urgent' => 1]) }}" class="request-stat-card request-stat-card--urgent text-decoration-none h-100 {{ request('is_urgent') === '1' ? 'is-active' : '' }}">
                            <span class="request-stat-icon"><i class="fas fa-bolt" aria-hidden="true"></i></span>
                            <span class="request-stat-copy"><span class="request-stat-label">{{ __('طلبات عاجلة') }}</span><span class="request-stat-value">{{ $requestStats['urgent'] }}</span></span>
                        </a>
                    </div>
                    <div class="col-xl col-md-4 col-sm-6 mb-4">
                        <a href="{{ route('requests.index', ['monitor' => 'overdue']) }}" class="request-stat-card request-stat-card--overdue text-decoration-none h-100 {{ $monitor === 'overdue' ? 'is-active' : '' }}">
                            <span class="request-stat-icon"><i class="fas fa-clock" aria-hidden="true"></i></span>
                            <span class="request-stat-copy"><span class="request-stat-label">{{ __('طلبات متأخرة') }}</span><span class="request-stat-value">{{ $requestStats['overdue'] }}</span></span>
                        </a>
                    </div>
                    <div class="col-xl col-md-4 col-sm-6 mb-4">
                        <a href="{{ route('requests.index', ['monitor' => 'due_soon']) }}" class="request-stat-card request-stat-card--soon text-decoration-none h-100 {{ $monitor === 'due_soon' ? 'is-active' : '' }}">
                            <span class="request-stat-icon"><i class="fas fa-calendar-day" aria-hidden="true"></i></span>
                            <span class="request-stat-copy"><span class="request-stat-label">{{ __('مواعيد قريبة') }}</span><span class="request-stat-value">{{ $requestStats['due_soon'] }}</span></span>
                        </a>
                    </div>
                    <div class="col-xl col-md-4 col-sm-6 mb-4">
                        <a href="{{ route('requests.index', ['monitor' => 'pending']) }}" class="request-stat-card request-stat-card--pending text-decoration-none h-100 {{ $monitor === 'pending' ? 'is-active' : '' }}">
                            <span class="request-stat-icon"><i class="fas fa-hourglass-half" aria-hidden="true"></i></span>
                            <span class="request-stat-copy"><span class="request-stat-label">{{ __('قيد الانتظار') }}</span><span class="request-stat-value">{{ $requestStats['pending'] }}</span></span>
                        </a>
                    </div>
                </div>
                <div id="collapseSearch"
                    class="collapse mb-7 {{ request()->filled('search') || request()->filled('request_type_id') || request()->filled('status_id') || request()->filled('mokalaf_id') || request()->filled('monitor') ? 'show' : '' }}">
                    <div class="card card-body request-filters border-0 shadow-sm">
                        <form id="filter-form" class="form" method="GET" action="{{ route('requests.index') }}" data-live-filter data-live-target="#requests-results">
                            @if(request()->filled('monitor'))
                                <input type="hidden" name="monitor" value="{{ request('monitor') }}">
                            @endif
                            <div class="row">
                                <div class="col-xl-3 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark">{{ __('البحث') }}</label>
                                    <div class="input-icon">
                                        <input name="search" type="text" class="form-control form-control-solid"
                                            placeholder="{{ __('بحث شامل: رقم الطلب، النص، المكلف، الهوية، الترخيص، الجوال') }}" value="{{ request('search') }}" />
                                        <span><i class="fas fa-search text-muted"></i></span>
                                    </div>
                                </div>
                                <div class="col-xl-3 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark">{{ __('نوع الطلب') }}</label>
                                    <select name="request_type_id" class="form-control form-control-solid">
                                        <option value="">{{ __('الكل') }}</option>
                                        @foreach($requestTypes as $type)
                                            <option value="{{ $type->id }}" {{ request('request_type_id') == $type->id ? 'selected' : '' }}>
                                                {{ $type->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-xl-3 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark">{{ __('الحالة') }}</label>
                                    <select name="status_id" class="form-control form-control-solid">
                                        <option value="">{{ __('الكل') }}</option>
                                        @foreach($requestStatuses as $status)
                                            <option value="{{ $status->id }}" {{ request('status_id') == $status->id ? 'selected' : '' }}>
                                                {{ $status->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-xl-3 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark">{{ __('المكلف') }}</label>
                                    <select name="mokalaf_id" class="form-control form-control-solid">
                                        <option value="">{{ __('الكل') }}</option>
                                        @foreach($mokalafs as $mokalaf)
                                            <option value="{{ $mokalaf->id }}" {{ request('mokalaf_id') == $mokalaf->id ? 'selected' : '' }}>
                                                {{ $mokalaf->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-xl-2 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark">{{ __('عاجل') }}</label>
                                    <select name="is_urgent" class="form-control form-control-solid">
                                        <option value="">{{ __('الكل') }}</option>
                                        <option value="1" {{ request('is_urgent') == '1' ? 'selected' : '' }}>{{ __('نعم') }}</option>
                                        <option value="0" {{ request('is_urgent') == '0' ? 'selected' : '' }}>{{ __('لا') }}</option>
                                    </select>
                                </div>
                                <div class="col-xl-3 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark">{{ __('من تاريخ') }}</label>
                                    <input name="from_date" type="date" class="form-control form-control-solid"
                                        value="{{ request('from_date') }}" />
                                </div>
                                <div class="col-xl-3 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark">{{ __('إلى تاريخ') }}</label>
                                    <input name="to_date" type="date" class="form-control form-control-solid"
                                        value="{{ request('to_date') }}" />
                                </div>
                                <div class="col-xl-4 col-md-6 mb-4">
                                    <label class="font-weight-bold text-dark opacity-0">{{ __('إجراءات') }}</label>
                                    <div class="d-flex">
                                        <button type="submit" class="btn btn-primary font-weight-bolder mr-2">
                                            <i class="fas fa-search"></i> {{ __('بحث') }}
                                        </button>
                                        <a href="{{ route('requests.index') }}" class="btn btn-light-danger font-weight-bolder">
                                            <i class="fas fa-rotate-right"></i> {{ __('إعادة تعيين') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Success/Error messages are displayed via SweetAlert2 in layout/error.blade.php --}}

                <div id="requests-results">
                <div class="table-responsive requests-table-shell">
                    <table class="table table-head-custom table-vertical-center requests-table">
                        <thead>
                            <tr>
                                <th>{{ __('رقم الطلب') }}</th>
                                <th>{{ __('نوع الطلب') }}</th>
                                <th>{{ __('المكلف') }}</th>
                                <th>{{ __('الحالة / الأهمية') }}</th>
                                <th>{{ __('الموعد النهائي') }}</th>
                                <th>{{ __('تاريخ الإنشاء') }}</th>
                                <th>{{ __('إجراءات') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($requests as $request)
                                <tr>
                                    <td>
                                        <span class="badge badge-primary">{{ $request->id }}</span>
                                    </td>
                                    <td>
                                        @if($request->requestType)
                                            <button type="button" class="badge badge-info border-0 js-request-type-workflows" style="cursor:pointer" data-request-id="{{ $request->id }}" data-request-type-id="{{ $request->request_type_id }}" data-request-type-name="{{ $request->requestType->name }}" aria-label="عرض مسارات {{ $request->requestType->name }}">
                                                {{ $request->requestType->name }}
                                            </button>
                                        @else
                                            <span class="badge badge-info">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($request->mokalaf)
                                            @can('view', $request->mokalaf)
                                                <a href="{{ route('mokalafs.show', $request->mokalaf) }}" class="text-dark-75 font-weight-bolder text-hover-primary">
                                                    {{ $request->mokalaf->name }}
                                                </a>
                                            @else
                                                <span class="text-dark-75 font-weight-bolder">{{ $request->mokalaf->name }}</span>
                                            @endcan
                                            <span class="text-muted d-block font-size-sm">
                                                {{ $request->mokalaf->identity_number ?: $request->mokalaf->license_number ?: '-' }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <div>
                                                <span class="badge badge-{{ $request->status->color ?? 'secondary' }}">
                                                    {{ $request->status->name ?? '-' }}
                                                </span>
                                                @if($request->is_urgent)
                                                    <span class="badge badge-danger ml-1 mt-1 mt-md-0">{{ __('عاجل') }}</span>
                                                @else
                                                    <span class="badge badge-success ml-1 mt-1 mt-md-0">{{ __('عادي') }}</span>
                                                @endif
                                            </div>
                                            @if($request->status_reason_sections_text)
                                                <span class="d-block text-muted font-size-sm mt-2">{{ $request->status_reason_sections_text }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if($request->deadline)
                                            <span>{{ $request->deadline->format('d-m-Y') }}</span>
                                            @if($request->deadline->isPast() && optional($request->status)->color !== 'success')
                                                <span class="badge badge-warning d-block mt-2">{{ __('متأخر') }}</span>
                                            @elseif($request->deadline->isBetween(now(), now()->addDays(7)))
                                                <span class="badge badge-info d-block mt-2">{{ __('قريب') }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $request->created_at->format('d-m-Y H:i') }}</td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light-primary dropdown-toggle px-4 py-2"
                                                    type="button"
                                                    id="requestActionsDropdown{{ $request->id }}"
                                                    data-toggle="dropdown"
                                                    aria-haspopup="true"
                                                    aria-expanded="false">
                                                <i class="fas fa-ellipsis-vertical mr-1"></i>
                                                <span class="d-none d-md-inline">{{ __('إجراءات') }}</span>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="requestActionsDropdown{{ $request->id }}">
                                                @can('update requests')
                                                    <a href="#" class="dropdown-item js-open-edit-request" data-url="{{ route('requests.edit', $request) }}">
                                                        <i class="fas fa-pen-to-square text-primary mr-2"></i> {{ __('تعديل') }}
                                                    </a>
                                                @endcan
                                                <a href="{{ route('requests.show', $request) }}" class="dropdown-item">
                                                    <i class="fas fa-eye text-info mr-2"></i> {{ __('عرض التفاصيل') }}
                                                </a>
                                                <a href="{{ route('requests.history', $request) }}" class="dropdown-item">
                                                    <i class="fas fa-history text-warning mr-2"></i> {{ __('سجل الحركات') }}
                                                </a>
                                                <a href="{{ route('requests.print', $request) }}" class="dropdown-item" target="_blank">
                                                    <i class="fas fa-print text-success mr-2"></i> {{ __('طباعة الطلب') }}
                                                </a>
                                                @can('delete requests')
                                                    <a href="javascript:;" class="dropdown-item delete-request-btn" data-id="{{ $request->id }}" data-url="{{ route('requests.destroy', $request) }}">
                                                        <i class="fas fa-trash text-danger mr-2"></i> {{ __('حذف') }}
                                                    </a>
                                                @endcan
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center p-10">
                                        <x-empty-state
                                            icon="fa-inbox"
                                            :title="__('لا توجد بيانات')"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap request-pagination">
                    <div class="d-flex align-items-center py-3">
                        <span class="text-muted">{{ __('عرض') }} {{ $requests->firstItem() }} {{ __('إلى') }} {{ $requests->lastItem() }} {{ __('من') }} {{ $requests->total() }} {{ __('سجل') }}</span>
                    </div>
                    <div class="d-flex align-items-center py-3">
                        {{-- {{ $requests->links() }} --}}
                         {!! $requests->withQueryString()->links('pagination::bootstrap-5') !!}

                    </div>
                </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="requestTypeWorkflowsModal" tabindex="-1" role="dialog" aria-labelledby="requestTypeWorkflowsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light-info border-0">
                    <h5 class="modal-title font-weight-bolder" id="requestTypeWorkflowsModalLabel">مسارات نوع الطلب</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('إغلاق') }}"><i class="fas fa-times"></i></button>
                </div>
                <div class="modal-body" id="requestTypeWorkflowsModalBody"></div>
                @can('update requests')
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-warning" id="remindRequestAssigneesBtn" data-request-id="" data-url-template="{{ route('requests.remind-assignees', ['request' => '__REQUEST_ID__']) }}">
                            <i class="fas fa-bell mr-1"></i> {{ __('إعادة تنبيه المسؤولين بالرد') }}
                        </button>
                    </div>
                @endcan
            </div>
        </div>
    </div>

    {{-- مودال إضافة طلب جديد (نفس صفحة الإنشاء بكامل تفاصيلها) --}}
    @can('store requests')
    <div class="modal fade add-request-modal" id="addRequestModal" tabindex="-1" role="dialog" aria-labelledby="addRequestModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light-success border-0 py-5">
                    <h5 class="modal-title font-weight-bolder text-light d-flex align-items-center" id="addRequestModalLabel">
                        <i class="fas fa-plus icon-lg text-success ml-5 mr-5"></i>
                        <span>{{ __('إضافة طلب جديد') }}</span>
                    </h5>
                    <button type="button" class="close ml-auto mr-0" data-dismiss="modal" aria-label="{{ __('إغلاق') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-6 add-request-modal-body">
                    @include('requests._create_form_full', ['prefix' => 'modal_', 'requestTypes' => $requestTypes])
                </div>
                <div class="modal-footer border-top bg-light flex-wrap py-4">
                    <button type="button" class="btn btn-light-warning font-weight-bold order-2 order-md-1" data-dismiss="modal">
                        <i class="fas fa-times"></i> {{ __('إلغاء') }}
                    </button>
                    <a href="{{ route('requests.create') }}" class="btn btn-light-primary font-weight-bold order-1 order-md-2 ml-auto mr-2" target="_blank">
                        <i class="fas fa-book-open"></i> {{ __('إنشاء في صفحة كاملة') }}
                    </a>
                    <button type="button" class="btn btn-primary font-weight-bold order-3" id="addRequestSubmitBtn">
                        <i class="fas fa-check"></i> {{ __('حفظ') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endcan

    @can('update requests')
    <div class="modal fade" id="editRequestModal" tabindex="-1" role="dialog" aria-labelledby="editRequestModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light-primary border-0 py-5">
                    <h5 class="modal-title font-weight-bolder text-dark d-flex align-items-center" id="editRequestModalLabel">
                        <i class="fas fa-pen-to-square icon-lg text-primary ml-2"></i>
                        <span>{{ __('تعديل الطلب') }}</span>
                    </h5>
                    <button type="button" class="close ml-auto mr-0" data-dismiss="modal" aria-label="{{ __('إغلاق') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-6" id="editRequestModalBody">
                    <div class="text-center py-10 text-muted">{{ __('جاري التحميل...') }}</div>
                </div>
            </div>
        </div>
    </div>
    @endcan
@endsection

@section('fab')
    @can('store requests')
        <a href="{{ route('requests.create') }}" class="fab-button" aria-label="{{ __('إضافة طلب جديد') }}">
            <i class="fa-solid fa-plus"></i>
        </a>
    @endcan
@endsection

@section('scripts')
@include('requests._mokalaf_select2_js')
@include('requests.partials.fee_amount_modal_script')
@include('requests.partials.edit_request_interactions_script')
@include('requests.partials.form_enhancements_script')
<script>
    $(document).ready(function() {
        var p = 'modal_';
        $(document).on('click', '.js-request-type-workflows', function () {
            var requestId = $(this).data('request-id');
            var requestTypeId = $(this).data('request-type-id');
            var requestTypeName = $(this).data('request-type-name');
            $('#remindRequestAssigneesBtn').data('request-id', requestId);
            $('#remindRequestAssigneesBtn').prop('disabled', true);
            $('#requestTypeWorkflowsModalLabel').text('مسارات نوع الطلب: ' + requestTypeName);
            $('#requestTypeWorkflowsModalBody').html('<div class="text-center py-8 text-muted"><i class="fas fa-spinner fa-spin mr-2"></i>{{ __('جارٍ تحميل المسار') }}</div>');
            $('#requestTypeWorkflowsModal').modal('show');

            $.get("{{ route('requests.request-type-workflows') }}", {request_type_id: requestTypeId, request_id: requestId})
                .done(function (response) {
                    var workflows = response.workflows || [];
                    if (!workflows.length) {
                        $('#requestTypeWorkflowsModalBody').html('<div class="alert alert-warning mb-0">{{ __('لا توجد خطوات مفعّلة لهذا النوع') }}</div>');
                        return;
                    }
                    var html = '<div class="list-group">';
                    workflows.forEach(function (step) {
                        html += '<div class="list-group-item d-flex align-items-center py-4">';
                        html += '<span class="badge badge-primary badge-pill mr-3">' + $('<div>').text(step.step_order).html() + '</span>';
                        html += '<div><div class="font-weight-bold">' + $('<div>').text(step.name).html() + '</div>';
                        html += '<div class="small text-muted"><i class="fas fa-building mr-1"></i>' + $('<div>').text(step.unit || '').html() + '</div>';
                        html += '<div class="small mt-1 ' + (step.assigned_employee ? 'text-primary' : 'text-muted') + '"><i class="fas fa-user mr-1"></i>{{ __('الموظف المسؤول عن الرد') }}: ' + $('<div>').text(step.assigned_employee || '{{ __('غير مسند حالياً') }}').html() + '</div></div></div>';
                    });
                    var hasAssignedWaitingEmployee = workflows.some(function (step) { return step.is_waiting && step.assigned_employee; });
                    $('#remindRequestAssigneesBtn').prop('disabled', !hasAssignedWaitingEmployee);
                    $('#requestTypeWorkflowsModalBody').html(html + '</div>');
                })
                .fail(function () {
                    $('#requestTypeWorkflowsModalBody').html('<div class="alert alert-danger mb-0">{{ __('تعذر تحميل مسار الطلب') }}</div>');
                });
        });

        $(document).on('click', '#remindRequestAssigneesBtn', function () {
            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>{{ __('جارٍ إرسال التذكير') }}');
            $.ajax({
                url: $button.data('url-template').replace('__REQUEST_ID__', encodeURIComponent($button.data('request-id'))),
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' },
                success: function (response) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: '{{ __('تم') }}', text: response.message || '{{ __('تم إرسال التذكير') }}' });
                    }
                },
                error: function (xhr) {
                    var message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __('تعذر إرسال التذكير') }}';
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __('تعذر الإرسال') }}', text: message });
                    else alert(message);
                },
                complete: function () {
                    $button.prop('disabled', false).html(originalHtml);
                }
            });
        });

        $('#addRequestModal').off('show.bs.modal.requestCreate').on('show.bs.modal.requestCreate', function () {
            window.initMokalafSelect2({
                prefix: p,
                formId: p + 'kt_form_2',
                readOnlyMainSelect: true,
                enableQueryPrefill: false
            });
            window.initRequestFormEnhancements({
                prefix: p,
                formId: p + 'kt_form_2',
                draftKey: 'request_create_modal_draft'
            });

            $('#' + p + 'kt_select2_4').off('change.requestWorkflow').on('change.requestWorkflow', function() {
                loadWorkflowStepsModal($(this).val(), p);
            });

            function loadWorkflowStepsModal(requestTypeId, prefix) {
                var $container = $('#' + prefix + 'request-workflow-steps');
                if (!$container.length) return;
                if (!requestTypeId) {
                    $container.text('{{ __('اختر نوع الطلب لعرض مساره') }}');
                    return;
                }
                $container.html('<span class="text-muted"><i class="fas fa-spinner fa-spin"></i> {{ __('جارٍ تحميل المسار') }}</span>');
                $.get("{{ route('requests.request-type-workflows') }}", {request_type_id: requestTypeId})
                    .done(function(response) {
                        if (!response.workflows.length) {
                            $container.html('<div class="alert alert-warning mb-0">{{ __('لا توجد خطوات مفعّلة لهذا النوع') }}</div>');
                            return;
                        }
                        var html = '<div class="list-group">';
                        response.workflows.forEach(function(step) {
                            html += '<div class="list-group-item d-flex justify-content-between align-items-center flex-wrap"><div class="mb-2"><span class="badge badge-primary">' + step.step_order + '</span> <strong>' + $('<div>').text(step.name).html() + '</strong><div class="small text-muted">' + $('<div>').text(step.unit).html() + '</div></div>';
                            html += '<div style="min-width:240px"><label class="small mb-1">{{ __('الموظف المسؤول') }}</label><select class="form-control form-control-sm" name="workflow_employee_ids[' + step.id + ']">';
                            html += '<option value="">{{ __('اختر الموظف') }}</option>';
                            var localEmployees = step.employees.filter(function(employee) { return employee.in_unit; });
                            var otherEmployees = step.employees.filter(function(employee) { return !employee.in_unit; });
                            localEmployees.forEach(function(employee) { html += '<option value="' + employee.id + '" ' + (String(employee.id) === String(step.default_employee_id) ? 'selected' : '') + '>' + $('<div>').text(employee.name).html() + (String(employee.id) === String(step.default_employee_id) ? ' — المسؤول الافتراضي' : '') + '</option>'; });
                            if (otherEmployees.length) {
                                html += '<optgroup label="──────── موظفون خارج الجهة المعنية ────────">';
                                otherEmployees.forEach(function(employee) { html += '<option value="' + employee.id + '">' + $('<div>').text(employee.name + ' — ' + employee.unit).html() + '</option>'; });
                                html += '</optgroup>';
                            }
                            html += '</select><div class="small mt-1 text-primary workflow-assignee-name">{{ __('لم يتم اختيار موظف بعد') }}</div>' + (otherEmployees.length ? '<small class="text-warning d-block">{{ __('تنبيه: الموظفون بعد الفاصل خارج القسم أو الدائرة المعنية') }}</small>' : '') + (!step.employees.length ? '<small class="text-danger">{{ __('لا يوجد موظفون نشطون') }}</small>' : '') + '</div></div>';
                        });
                        $container.html(html + '</div>');
                        $container.find('select[name^="workflow_employee_ids"]').on('change', function() {
                            var selectedName = $(this).find('option:selected').text();
                            $(this).closest('div').find('.workflow-assignee-name').text(this.value ? '{{ __('الموظف المختار') }}: ' + selectedName : '{{ __('لم يتم اختيار موظف بعد') }}');
                        });
                    }).fail(function() {
                        $container.html('<div class="alert alert-danger mb-0">{{ __('تعذر تحميل مسار الطلب') }}</div>');
                    });
            }
            // تهيئة قائمة نوع الطلب داخل المودال (Select2) مع ضبط الـ dropdown داخل المودال نفسه
            var $requestTypeSelect = $('#' + p + 'kt_select2_4');
            if ($requestTypeSelect.length && !$requestTypeSelect.hasClass('select2-hidden-accessible')) {
                $requestTypeSelect.select2({
                    dropdownParent: $('#addRequestModal'),
                    placeholder: '{{ __("اختر نوع الطلب") }}',
                    width: '100%'
                });
            }
            loadWorkflowStepsModal($requestTypeSelect.val(), p);
        }).on('hidden.bs.modal', function () {
            var form = $('#' + p + 'kt_form_2')[0];
            if (form) form.reset();
            $('#' + p + 'mokalaf_id_hidden').remove();
            $('#' + p + 'kt_select2_111').val(null).trigger('change');
            $('#' + p + 'kt_select2_222').val(null).trigger('change');
            $('#' + p + 'kt_select2_333').val(null).trigger('change');
            $('#' + p + 'kt_select2_3').val(null).trigger('change').css({'pointer-events': '', 'opacity': ''});
            $('#' + p + 'common_name').addClass('d-none');
            $('#' + p + 'kt_form_2 .invalid-feedback').text('');
            $('#' + p + 'request_fee_amount_hidden').val('');
            var $feeSummary = $('#' + p + 'request_fee_amount_summary');
            if ($feeSummary.length) {
                $feeSummary.text($feeSummary.data('empty-label') || '');
            }
            $('#' + p + 'requestFeeAmountModal_fee_input').val('');
            $('#' + p + 'join_').prop('checked', false);
            $('#' + p + 'common_name').addClass('d-none');
            $('#' + p + 'common_name_input').val('');
            $('#' + p + 'request_attachments_preview').empty();
            $('#' + p + 'request-workflow-steps').text('{{ __('اختر نوع الطلب لعرض مساره') }}');
        });

        $(document).on('change', '#' + p + 'join_', function () {
            if ($(this).is(':checked')) {
                $('#' + p + 'common_name').removeClass('d-none');
            } else {
                $('#' + p + 'common_name').addClass('d-none');
            }
        });

        $('#addRequestSubmitBtn').on('click', function () {
            var form = $('#' + p + 'kt_form_2')[0];
            if (!form || !form.checkValidity()) {
                if (form) form.reportValidity();
                return;
            }
            var mokalafId = $('#' + p + 'kt_select2_3').val();
            if (mokalafId && $('#' + p + 'mokalaf_id_hidden').length === 0) {
                $('<input>').attr({ type: 'hidden', id: p + 'mokalaf_id_hidden', name: 'mokalaf_id', value: mokalafId }).appendTo('#' + p + 'kt_form_2');
            } else if (mokalafId) {
                $('#' + p + 'mokalaf_id_hidden').val(mokalafId);
            }
            $('#' + p + 'kt_select2_3').prop('disabled', false).css({'pointer-events': '', 'opacity': ''});
            $('#' + p + 'address').prop('disabled', false);
            var btn = $(this);
            var originalHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ __('جاري الحفظ...') }}');
            $('#' + p + 'kt_form_2 .invalid-feedback').text('');
            var formData = new FormData(form);
            formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
            formData.set('join', $('#' + p + 'join_').is(':checked') ? '1' : '0');
            $.ajax({
                url: '{{ route("requests.store") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    if (res.success) {
                        localStorage.removeItem('request_create_modal_draft');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'success', title: '{{ __("تم") }}', text: res.message || '{{ __("تم إضافة الطلب بنجاح") }}', confirmButtonText: '{{ __("حسناً") }}' })
                                .then(function () { $('#addRequestModal').modal('hide'); location.reload(); });
                        } else {
                            $('#addRequestModal').modal('hide');
                            location.reload();
                        }
                    } else {
                        btn.prop('disabled', false).html(originalHtml);
                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("خطأ") }}', text: res.message || '' });
                    }
                },
                error: function (xhr) {
                    btn.prop('disabled', false).html(originalHtml);
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : '{{ __("حدث خطأ أثناء إضافة الطلب") }}';
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        $.each(xhr.responseJSON.errors, function (key, arr) {
                            var id = p + key.replace('.', '_') + '_error';
                            if ($('#' + id).length) $('#' + id).text(Array.isArray(arr) ? arr[0] : arr);
                        });
                    }
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("خطأ") }}', text: msg });
                }
            });
        });

        console.log('Delete script loaded');
        console.log('Found delete buttons:', $('.delete-request-btn').length);

        // Use event delegation to handle dynamically loaded content
        $(document).on('click', '.delete-request-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();

            console.log('Delete button clicked');
            var requestId = $(this).data('id');
            var deleteUrl = $(this).data('url');

            console.log('Request ID:', requestId);
            console.log('Delete URL:', deleteUrl);

            if (typeof Swal === 'undefined') {
                console.error('SweetAlert2 is not loaded');
                if (confirm('{{ __('هل أنت متأكد من حذف هذا الطلب؟') }}')) {
                    var form = $('<form>', {
                        'method': 'POST',
                        'action': deleteUrl,
                        'style': 'display: none;'
                    });

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': '_token',
                        'value': $('meta[name="csrf-token"]').attr('content')
                    }));

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': '_method',
                        'value': 'DELETE'
                    }));

                    $('body').append(form);
                    form.submit();
                }
                return;
            }

            Swal.fire({
                title: 'هل أنت متأكد؟',
                text: 'سيتم حذف الطلب بشكل نهائي ولا يمكن التراجع عن هذا الإجراء!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'نعم، احذف',
                cancelButtonText: 'إلغاء',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    console.log('User confirmed deletion');

                    // Show loading
                    Swal.fire({
                        title: 'جاري الحذف...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Create form dynamically
                    var form = $('<form>', {
                        'method': 'POST',
                        'action': deleteUrl,
                        'style': 'display: none;'
                    });

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': '_token',
                        'value': $('meta[name="csrf-token"]').attr('content')
                    }));

                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': '_method',
                        'value': 'DELETE'
                    }));

                    $('body').append(form);
                    console.log('Submitting form to:', deleteUrl);
                    form.submit();
                } else {
                    console.log('User cancelled deletion');
                }
            });
        });

        @can('update requests')
        function removeEditModalReparentedSubmodals() {
            $('body > .modal').each(function () {
                var id = this.id || '';
                if (id.indexOf('erm_') === 0) {
                    $(this).remove();
                }
            });
        }

        function loadEditRequestModalContent(url) {
            if (!url) {
                return;
            }
            removeEditModalReparentedSubmodals();
            $('#editRequestModalBody').html('<div class="text-center py-10 text-muted"><span class="spinner-border spinner-border-sm mr-2" role="status"></span>{{ __('جاري التحميل...') }}</div>');
            $.ajax({
                url: url,
                type: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (html) {
                    $('#editRequestModalBody').html(html);
                    bindRequestEditInteractions($('#editRequestModalBody'));
                    if (typeof window.syncFeeAmountSummaries === 'function') {
                        window.syncFeeAmountSummaries();
                    }
                },
                error: function () {
                    $('#editRequestModalBody').html('<div class="alert alert-danger mb-0">{{ __('تعذر تحميل نموذج التعديل. حاول مرة أخرى أو افتح الصفحة كاملة.') }}</div>');
                }
            });
        }

        window.reloadEditRequestModal = function () {
            var url = $('#editRequestModal').data('edit-url');
            if (!url || !$('#editRequestModal').hasClass('show')) {
                window.location.reload();
                return;
            }
            loadEditRequestModalContent(url);
        };

        $(document).on('click', '.js-open-edit-request', function (e) {
            e.preventDefault();
            var url = $(this).data('url');
            if (!url) {
                return;
            }
            $('#editRequestModal').data('edit-url', url);
            $('#editRequestModal').modal('show');
            loadEditRequestModalContent(url);
        });

        $('#editRequestModal').on('hidden.bs.modal', function () {
            $('#editRequestModalBody').empty();
            $('#editRequestModal').removeData('edit-url');
            removeEditModalReparentedSubmodals();
        });

        $(document).on('submit', '#editRequestModal .request-edit-form', function (e) {
            e.preventDefault();
            var form = this;
            var $form = $(form);
            var $btn = $form.find('[type="submit"]');
            var originalHtml = $btn.length ? $btn.html() : '';
            if ($btn.length) {
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ __('جاري الحفظ...') }}');
            }
            var fd = new FormData(form);
            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                success: function (res) {
                    if (res.success) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'success', title: '{{ __("تم") }}', text: res.message || '{{ __("تم تحديث الطلب بنجاح") }}', confirmButtonText: '{{ __("حسناً") }}' })
                                .then(function () { $('#editRequestModal').modal('hide'); location.reload(); });
                        } else {
                            $('#editRequestModal').modal('hide');
                            location.reload();
                        }
                    } else if ($btn.length) {
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function (xhr) {
                    if ($btn.length) {
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                    var msg = '{{ __("حدث خطأ أثناء تحديث الطلب") }}';
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        var errs = xhr.responseJSON.errors;
                        var parts = [];
                        Object.keys(errs).forEach(function (k) {
                            var v = errs[k];
                            if (Array.isArray(v)) {
                                parts = parts.concat(v);
                            } else if (v) {
                                parts.push(v);
                            }
                        });
                        if (parts.length) {
                            msg = parts.join('\n');
                        }
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: '{{ __("خطأ") }}', text: msg });
                    } else {
                        alert(msg);
                    }
                }
            });
        });
        @endcan
    });
</script>
@endsection
@push('js')<script src="{{ asset('js/live-filter.js') }}"></script>@endpush

