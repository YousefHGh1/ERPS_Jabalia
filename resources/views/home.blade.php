@extends('layout.master')

@section('title')
{{ __('Municipality_ERP_System') }}
@endsection

@section('page_title')
{{ __('controll_panel') }}
@endsection

@section('sub_main')
{{ __('home') }}
@endsection

@section('sub_title')
{{ __('Municipality_ERP_System') }}
@endsection

@section('css')
<style>
    :root {
        --municipal-accent: #d9a441;
        --dashboard-bg: #f3f7fa;
        --card-bg: #fff;
        --card-border: #dde7ee;
        --soft-shadow: 0 2px 8px rgba(16, 40, 60, .045);
        --strong-shadow: 0 10px 24px rgba(16, 40, 60, .10);
        --muted: #546b7e;
        --faint: #6b8299;
        --line: #dde7ee;
        --color-blue: #0a7bbd;
        --color-sky: #00a0e0;
        --color-teal: #0e8f9c;
        --color-purple: #6b8299;
        --color-amber: #d9a441;
        --color-orange: #e0902f;
        --color-red: #c2381f;
        --color-green: #1f8a4c;
    }

    /* ---------- SVG icon system (no icon-font dependency) ---------- */
    .dashboard-svg-sprite { position:absolute; width:0; height:0; overflow:hidden; pointer-events:none; }
    .svg-icon {
        width:1.2rem; height:1.2rem; min-width:1.2rem;
        display:inline-flex; align-items:center; justify-content:center;
        vertical-align:middle; flex:0 0 auto;
        fill:none; stroke:currentColor; stroke-width:1.9;
        stroke-linecap:round; stroke-linejoin:round; color:inherit;
    }

    /* ---------- Tinted helpers: one variable (--c) drives icon/badge/avatar/panel ---------- */
    .panel-icon, .dl-icon, .feed-avatar, .status-badge {
        color: var(--c, var(--ui-primary, #0a7bbd));
        background: color-mix(in srgb, var(--c, var(--ui-primary, #0a7bbd)) 12%, transparent);
    }

    .dashboard-page {
        --ui-primary:#0a7bbd; --ui-primary-hover:#086396;
        --ui-text:#10283c; --ui-text-2:#29465d; --ui-hover:#eff8fc;
        --ui-line-strong:#b9d8e8;
        --panel-head-bg:#fff; --panel-title-color:#10283c; --panel-sub-color:#546b7e;
        position:relative; min-height:100vh; direction:rtl;
        background:var(--dashboard-bg); overflow:clip; padding-bottom:24px;
        color:#10283c;
    }
    .dashboard-page > .container-fluid { position:relative; z-index:1; }
    .dashboard-page a { text-decoration:none; }
    .dashboard-page button, .dashboard-page a { -webkit-tap-highlight-color:transparent; }
    .dashboard-page :focus-visible { outline:2px solid var(--ui-primary, #0a7bbd); outline-offset:2px; border-radius:8px; }

    /* ---------- Header banner ---------- */
    .municipal-dashboard-header {
        position:relative; overflow:hidden; border-radius:18px;
        padding:16px 20px; margin-bottom:16px; color:#f6f9ff;
        background:
            radial-gradient(circle at 88% 18%,rgba(0,160,224,.20),transparent 28%),
            radial-gradient(circle at 15% 115%,rgba(217,164,65,.16),transparent 25%),
            #0b2a45;
        border:1px solid rgba(255,255,255,.09);
        box-shadow:0 16px 36px rgba(16,24,40,.14);
    }
    .municipal-dashboard-header::before {
        content:''; position:absolute; inset-inline-end:0; top:16%;
        width:5px; height:68%; border-radius:5px 0 0 5px;
        background:var(--municipal-accent); box-shadow:0 0 18px rgba(217,164,65,.24);
    }
    .municipal-dashboard-header::after {
        content:''; position:absolute; inset-inline-start:-40px; bottom:-82px;
        width:210px; height:210px; border:1px solid rgba(255,255,255,.07); border-radius:50%;
        box-shadow:0 0 0 24px rgba(255,255,255,.018),0 0 0 48px rgba(255,255,255,.012);
    }
    .municipal-dashboard-header .header-content { position:relative; z-index:2; }
    .municipal-dashboard-header .header-content > .row { row-gap:14px; }
    .municipal-dashboard-header .header-content > .row > [class*="col-"] { min-width:0; }
    .municipal-dashboard-header .brand-icon {
        width:48px; height:48px; border-radius:12px; flex:0 0 48px;
        display:inline-flex; align-items:center; justify-content:center;
        background:rgba(0,160,224,.16); border:1px solid rgba(108,201,245,.28);
        color:#6cc9f5; box-shadow:0 8px 20px rgba(2,12,35,.16);
    }
    .municipal-dashboard-header .brand-icon .svg-icon { width:26px; height:26px; }
    .municipal-dashboard-header .welcome-title { font-size:1.48rem; font-weight:800; margin:0; color:#fff; }
    .municipal-dashboard-header .welcome-subtitle { font-size:.9rem; margin-top:4px; line-height:1.7; color:rgba(224,232,246,.78); }
    .municipal-dashboard-header .date-pill {
        display:inline-flex; align-items:center; gap:8px;
        padding:8px 13px; border-radius:10px;
        background:rgba(255,255,255,.075); border:1px solid rgba(255,255,255,.10);
        color:#edf3fc; font-size:.82rem; font-weight:700;
    }
    #liveStatus.is-error { background:color-mix(in srgb,#c2381f 28%,transparent); border-color:rgba(194,56,31,.5); }
    #liveStatus.is-updating { background:rgba(255,255,255,.12); }
    .header-btn {
        border:1px solid rgba(255,255,255,.14); color:#edf3fc; background:rgba(255,255,255,.075);
        width:40px; height:40px; border-radius:10px;
        display:inline-flex; align-items:center; justify-content:center;
        transition:background-color .18s ease; cursor:pointer;
    }
    .header-btn:hover { background:rgba(255,255,255,.16); }
    .header-btn.is-spinning .svg-icon { animation:dashboardSpin .8s linear infinite; }

    @keyframes livePulse { 0%,100% { opacity:1; transform:scale(1); } 50% { opacity:.45; transform:scale(.75); } }
    @keyframes kpiFlashGreen { 0% { color:#16A085; } 100% { color:inherit; } }
    @keyframes kpiFlashRed { 0% { color:#F64E60; } 100% { color:inherit; } }
    @keyframes dashboardSpin { to { transform:rotate(360deg); } }
    @keyframes dashboardFadeIn { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }
    .kpi-flash-up { animation:kpiFlashGreen .6s ease-out; }
    .kpi-flash-down { animation:kpiFlashRed .6s ease-out; }
    .dashboard-fade-in { animation:dashboardFadeIn .5s ease both; }

    /* ---------- Hero KPI cards ---------- */
    .kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:10px; margin-bottom:16px; }
    .kpi-card {
        --kpi-accent: var(--color-blue);
        position:relative; overflow:hidden; border-radius:16px;
        padding:14px 16px 13px; min-height:112px;
        display:flex; flex-direction:column; gap:7px;
        color:#10283c; background:var(--card-bg);
        border:1px solid var(--card-border); border-top:3px solid var(--kpi-accent);
        animation:dashboardFadeIn .4s ease both;
        transition:transform .18s ease, box-shadow .18s ease;
        box-shadow:var(--soft-shadow);
    }
    .kpi-card::before {
        content:''; position:absolute; inset-inline-end:-26px; bottom:-42px;
        width:96px; height:96px; border-radius:50%;
        background:color-mix(in srgb,var(--kpi-accent) 9%,transparent);
        border:12px solid color-mix(in srgb,var(--kpi-accent) 3%,transparent);
        pointer-events:none;
    }
    .kpi-card:hover { transform:translateY(-2px); box-shadow:var(--strong-shadow); }
    .kpi-top { display:flex; align-items:center; justify-content:space-between; gap:8px; position:relative; z-index:1; }
    .kpi-label { font-size:.78rem; font-weight:700; color:var(--muted); }
    .kpi-icon {
        width:38px; height:38px; border-radius:11px; flex:0 0 38px;
        display:flex; align-items:center; justify-content:center;
        background:color-mix(in srgb,var(--kpi-accent) 12%,var(--card-bg)); color:var(--kpi-accent);
    }
    .kpi-value {
        font-size:1.72rem; font-weight:800; line-height:1.05; position:relative; z-index:1;
        font-variant-numeric:tabular-nums; color:#10283c;
    }
    .kpi-sub { font-size:.75rem; position:relative; z-index:1; color:var(--muted); }

    .tone-blue   { --kpi-accent:var(--color-blue); }
    .tone-green  { --kpi-accent:var(--color-green); }
    .tone-teal   { --kpi-accent:var(--color-teal); }
    .tone-purple { --kpi-accent:var(--color-orange); }
    .tone-amber  { --kpi-accent:var(--color-amber); }
    .tone-red    { --kpi-accent:var(--color-red); }

    /* ---------- Section label ---------- */
    .dash-label { display:flex; align-items:center; gap:10px; margin:20px 0 13px; }
    .dash-label .dl-icon { width:33px; height:33px; border-radius:10px; flex:0 0 33px; display:flex; align-items:center; justify-content:center; }
    .dash-label h3 { margin:0; font-size:.95rem; font-weight:800; color:#10283c; }
    .dash-label p { margin:2px 0 0; font-size:.75rem; color:var(--muted); }

    /* ---------- Panels ---------- */
    .dash-panel {
        height:100%; background:var(--card-bg); border:1px solid var(--card-border);
        border-radius:16px; box-shadow:var(--soft-shadow); overflow:hidden;
    }
    .dash-panel.clickable {
        transition:box-shadow .18s ease, transform .18s ease, border-color .18s ease;
    }
    .dash-panel.clickable:hover { box-shadow:var(--strong-shadow); transform:translateY(-1px); border-color:var(--ui-line-strong,#d3d9e4); }
    /* Tinted panel: works in light AND dark because it blends --c into --card-bg */
    .dash-panel.tinted { background:linear-gradient(135deg,var(--card-bg) 0%,color-mix(in srgb,var(--c) 7%,var(--card-bg)) 100%); }
    .dash-panel.tinted .panel-head { background:transparent; border-bottom-color:color-mix(in srgb,var(--c) 18%,transparent); }
    .panel-head {
        display:flex; align-items:center; justify-content:space-between; gap:10px;
        padding:15px 19px; border-bottom:1px solid var(--line);
        background:var(--panel-head-bg);
    }
    .panel-head-main { display:flex; align-items:center; gap:10px; min-width:0; }
    .panel-icon { width:34px; height:34px; border-radius:10px; flex:0 0 34px; display:flex; align-items:center; justify-content:center; }
    .panel-title { font-weight:800; font-size:.9rem; color:var(--panel-title-color) !important; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .panel-sub { font-size:.75rem; color:var(--panel-sub-color) !important; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .panel-link { display:inline-flex; align-items:center; gap:4px; font-size:.75rem; font-weight:700; color:var(--ui-primary); white-space:nowrap; }
    .panel-link:hover { color:var(--ui-primary-hover, #086396); }
    .panel-link .svg-icon { width:12px; height:12px; }

    /* ---------- Metric grid ---------- */
    .metric-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); background:var(--card-bg); border-top:1px solid var(--line); }
    .metric {
        position:relative; min-height:76px; padding:12px 14px;
        display:flex; flex-direction:column; gap:4px; color:inherit;
        background:var(--card-bg);
        border-inline-end:1px solid var(--line); border-bottom:1px solid var(--line);
        transition:background .2s ease, box-shadow .2s ease;
    }
    .metric.clickable:hover { background:var(--ui-hover, #eff8fc); box-shadow:inset 0 -3px 0 var(--ui-primary,#0a7bbd); }
    .m-label { font-size:.75rem; font-weight:700; color:var(--muted); }
    .m-value { font-size:1.32rem; font-weight:800; line-height:1.15; color:var(--ui-text); font-variant-numeric:tabular-nums; }
    .metric:hover .m-value { color:var(--ui-primary, #0a7bbd); }

    /* ---------- Charts ---------- */
    .chart-shell { position:relative; min-height:310px; border-radius:14px; background:#f3f7fa; overflow:hidden; }
    .dash-panel.tinted .chart-shell { background:color-mix(in srgb,var(--c) 3%,transparent); }
    .chart-container, #dept_chart { min-height:310px; width:100%; position:relative; }
    .chart-state {
        min-height:220px; display:flex; flex-direction:column; align-items:center; justify-content:center;
        text-align:center; color:var(--muted); gap:7px; padding:20px;
    }
    .chart-state .svg-icon { width:30px; height:30px; opacity:.55; }
    .chart-state strong { color:#10283c; font-size:.9rem; }
    .chart-state span { font-size:.78rem; }
    .chart-loading::after {
        content:''; width:28px; height:28px;
        border:3px solid color-mix(in srgb,var(--ui-primary, #0a7bbd) 18%,transparent);
        border-top-color:var(--ui-primary, #0a7bbd); border-radius:50%;
        animation:dashboardSpin .8s linear infinite;
        position:absolute; top:50%; left:50%; margin:-14px 0 0 -14px;
    }
    .chart-panel-body { padding:12px 12px 10px; }
    /* ApexCharts computes layout assuming LTR; Arabic text still renders RTL by itself */
    .chart-container, #dept_chart { direction:ltr; }
    .chart-state { direction:rtl; }

    /* ---------- Status badge ---------- */
    .status-badge {
        display:inline-flex; align-items:center; gap:6px; border-radius:999px;
        padding:5px 9px; font-size:.72rem; font-weight:800; white-space:nowrap;
    }
    .status-badge::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }

    /* ---------- Pending items list ---------- */
    .pending-list { list-style:none; margin:0; padding:0; }
    .pending-item {
        display:flex; align-items:center; gap:12px; padding:12px 16px;
        border-bottom:1px solid var(--line); transition:background .2s ease;
    }
    .pending-item:last-child { border-bottom:0; }
    .pending-item:hover { background:var(--ui-hover, #eff8fc); }
    .pending-icon {
        width:38px; height:38px; border-radius:10px; flex:0 0 38px;
        display:flex; align-items:center; justify-content:center;
        color:var(--c, var(--ui-primary, #0a7bbd));
        background:color-mix(in srgb,var(--c, var(--ui-primary, #0a7bbd)) 12%,transparent);
    }
    .pending-main { flex:1; min-width:0; }
    .pending-label { font-weight:700; font-size:.82rem; color:var(--ui-text-2); }
    .pending-value { font-size:1.25rem; font-weight:800; color:var(--ui-text); font-variant-numeric:tabular-nums; }
    .pending-action {
        display:inline-flex; align-items:center; gap:6px; padding:8px 14px;
        border-radius:10px; font-size:.78rem; font-weight:700;
        background:var(--ui-primary, #0a7bbd); color:#fff;
        transition:background .18s ease;
    }
    .dashboard-page a.pending-action,
    .dashboard-page a.pending-action:hover,
    .dashboard-page a.pending-action:focus,
    .dashboard-page a.pending-action:active,
    .dashboard-page a.pending-action:visited {
        color:#fff !important;
        -webkit-text-fill-color:#fff !important;
    }
    .dashboard-page a.pending-action .svg-icon { color:#fff !important; stroke:#fff !important; }
    .dashboard-page a.pending-action:hover { background:var(--ui-primary-hover, #086396); }

    /* ---------- Feeds ---------- */
    .feed-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(295px,1fr)); gap:16px; }
    .feed { list-style:none; margin:0; padding:4px 0; }
    .feed-item { display:flex; align-items:center; gap:10px; padding:10px 18px; border-bottom:1px solid var(--line); transition:background .2s ease; }
    .feed-item:last-child { border-bottom:0; }
    .feed-item:hover { background:var(--ui-hover, #eff8fc); }
    .feed-avatar { width:34px; height:34px; border-radius:10px; flex:0 0 34px; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:.82rem; }
    .feed-main { flex:1; min-width:0; }
    .feed-title { display:block; font-weight:700; font-size:.82rem; color:var(--ui-text-2, #3b455c); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    a.feed-title:hover { color:var(--ui-primary, #0a7bbd); }
    .feed-meta { font-size:.75rem; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .feed-side { display:flex; flex-direction:column; align-items:flex-end; gap:3px; flex:0 0 auto; }
    .feed-date { font-size:.72rem; color:var(--faint); }

    /* ---------- Quick actions ---------- */
    .quick-strip { display:flex; gap:8px; overflow-x:auto; padding:3px 2px 10px; scrollbar-width:thin; }
    .quick-pill {
        display:inline-flex; align-items:center; gap:7px; padding:9px 15px; border-radius:14px;
        background:var(--card-bg); border:1px solid var(--card-border);
        color:var(--ui-text-2, #29465d); font-size:.8rem; font-weight:700; white-space:nowrap;
        box-shadow:var(--soft-shadow);
        transition:background-color .18s ease, border-color .18s ease, color .18s ease;
    }
    .quick-pill:hover { border-color:#b9d8e8; color:var(--color-blue); background:#eff8fc; }
    .quick-pill .svg-icon { width:15px; height:15px; }

    .dashboard-footer {
        margin-top:20px; padding:13px 17px; border:1px solid var(--card-border); border-radius:14px;
        background:var(--card-bg); color:var(--muted); font-size:.75rem;
        display:flex; align-items:center; justify-content:space-between; gap:10px;
    }

    /* ---------- Dark mode (scoped to dashboard) ---------- */
    body.dashboard-dark .dashboard-page {
        --dashboard-bg:#0a1a2b; --card-bg:#112338; --card-border:#1f3650;
        --line:#1f3650; --muted:#9fb6c9; --faint:#829bb0;
        --color-blue:#38b6f0; --color-sky:#38b6f0; --color-teal:#4cc9d6;
        --color-purple:#9fb6c9; --color-amber:#e6b85c; --color-orange:#f0a850;
        --color-red:#ff7a63; --color-green:#4cd98a;
        --ui-surface-2:#142a40; --ui-hover:rgba(56,182,240,.08); --ui-line-strong:#31516d;
        --ui-primary:#38b6f0; --ui-primary-hover:#6cc9f5;
        --ui-text:#eaf3fa; --ui-text-2:#c5d6e3;
        --panel-head-bg:#112338; --panel-title-color:#eaf3fa; --panel-sub-color:#9fb6c9;
        background:radial-gradient(circle at 88% 8%,rgba(56,182,240,.07),transparent 24%),#0a1a2b;
        color:#eaf3fa;
    }
    body.dashboard-dark .kpi-card,
    body.dashboard-dark .dash-panel,
    body.dashboard-dark .dashboard-footer { color:#eaf3fa; }
    body.dashboard-dark .kpi-value,
    body.dashboard-dark .dash-label h3,
    body.dashboard-dark .panel-title,
    body.dashboard-dark .m-value { color:#eaf3fa; }
    body.dashboard-dark .panel-head { border-bottom-color:#1f3650; }
    body.dashboard-dark .panel-icon { color:var(--c, #38b6f0); }
    body.dashboard-dark .panel-link { color:#6cc9f5; }
    body.dashboard-dark .panel-link:hover { color:#a2dfff; }
    body.dashboard-dark .kpi-card { box-shadow:0 8px 22px rgba(0,0,0,.18); }
    body.dashboard-dark .kpi-card:hover { box-shadow:0 14px 30px rgba(0,0,0,.28); }
    body.dashboard-dark .quick-pill { color:#c5d6e3; }
    body.dashboard-dark .quick-pill:hover { color:#6cc9f5; border-color:rgba(108,201,245,.38); }
    body.dashboard-dark .metric:hover .m-value,
    body.dashboard-dark a.feed-title:hover { color:#6cc9f5; }
    body.dashboard-dark .chart-shell { background:#0e1f33; }
    body.dashboard-dark .dash-panel.tinted .chart-shell { background:color-mix(in srgb,var(--c) 5%,transparent); }

    /* ---------- Responsive ---------- */
    @media (max-width:991.98px) {
        .municipal-dashboard-header { padding:15px 17px; }
        .kpi-grid { grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); }
        .chart-shell, .chart-container, #dept_chart { min-height:290px; }
    }
    @media (max-width:767.98px) {
        .municipal-dashboard-header { border-radius:16px; padding:19px; }
        .kpi-grid { grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); }
        .municipal-dashboard-header .welcome-title { font-size:1.3rem; }
        .municipal-dashboard-header .date-pill { padding:7px 10px; font-size:.76rem; }
        .kpi-card { border-radius:15px; min-height:120px; }
        .kpi-value { font-size:1.7rem; }
        .dash-label { margin-top:16px; }
    }
    @media (max-width:575.98px) {
        .municipal-dashboard-header { padding:17px; }
        .kpi-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
        .kpi-card { padding:14px 15px 13px; min-height:112px; }
        .kpi-value { font-size:1.45rem; }
        .kpi-icon { width:32px; height:32px; flex-basis:32px; }
        .kpi-label { font-size:.72rem; }
        .kpi-sub { font-size:.7rem; }
        .chart-shell, .chart-container, #dept_chart { min-height:260px; }
        .panel-head { padding:13px 15px; }
        .feed-item { padding:9px 14px; }
        .pending-item { gap:10px; padding:11px 12px; }
    }
    @media (prefers-reduced-motion:reduce) {
        *,*::before,*::after {
            animation-duration:.01ms !important; animation-iteration-count:1 !important;
            transition-duration:.01ms !important; scroll-behavior:auto !important;
        }
    }
</style>
@endsection


@section('content')
    <svg class="dashboard-svg-sprite" aria-hidden="true" focusable="false">
        <symbol id="icon-building" viewBox="0 0 24 24"><path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M2 21h20M8 7h4M8 11h4M8 15h4M18 21v-7a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v7"/></symbol>
        <symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
        <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></symbol>
        <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M20 15.5A8.5 8.5 0 0 1 8.5 4 8.5 8.5 0 1 0 20 15.5Z"/></symbol>
        <symbol id="icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></symbol>
        <symbol id="icon-refresh" viewBox="0 0 24 24"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/></symbol>
        <symbol id="icon-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
        <symbol id="icon-architecture" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M8 10h2M14 10h2"/></symbol>
        <symbol id="icon-time" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
        <symbol id="icon-tools" viewBox="0 0 24 24"><path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4l-3.2 3.2-2.1-2.1 3.2-3.1Z"/></symbol>
        <symbol id="icon-money" viewBox="0 0 24 24"><path d="M4 6h16v12H4z"/><circle cx="12" cy="12" r="3"/><path d="M7 9h0M17 15h0"/></symbol>
        <symbol id="icon-alert" viewBox="0 0 24 24"><path d="M12 3 2.5 20h19L12 3Z"/><path d="M12 9v5M12 17h.01"/></symbol>
        <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 19V5M4 19h17"/><path d="m7 15 4-4 3 2 5-6"/></symbol>
        <symbol id="icon-signal" viewBox="0 0 24 24"><path d="M4 20h2v-5H4v5ZM11 20h2V9h-2v11ZM18 20h2V4h-2v16Z"/></symbol>
        <symbol id="icon-clipboard" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M8 9h8M8 13h8M8 17h5"/></symbol>
        <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></symbol>
        <symbol id="icon-exclamation" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/></symbol>
        <symbol id="icon-chevron-left" viewBox="0 0 24 24"><path d="m14 6-6 6 6 6"/></symbol>
        <symbol id="icon-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M17 4a4 4 0 0 1 0 8M17 14a6 6 0 0 1 5 7"/></symbol>
        <symbol id="icon-file-plus" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v5h5M12 12v6M9 15h6"/></symbol>
        <symbol id="icon-document" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v5h5M9 12h6M9 16h6"/></symbol>
        <symbol id="icon-analytics" viewBox="0 0 24 24"><path d="M4 19V5M4 19h17M8 16v-4M12 16V8M16 16v-6M20 16v-9"/></symbol>
        <symbol id="icon-notification" viewBox="0 0 24 24"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/><path d="M12 3V1"/></symbol>
        <symbol id="icon-list" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></symbol>
        <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.2 8.2-8 10-4.8-1.8-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></symbol>
    </svg>

    @php
        /* ---------- Palette & helpers ---------- */
        $T = ['blue' => '#0a7bbd', 'sky' => '#00a0e0', 'teal' => '#0e8f9c', 'purple' => '#6b8299', 'amber' => '#d9a441', 'orange' => '#e0902f', 'red' => '#c2381f', 'green' => '#1f8a4c'];
        $statusColor = fn ($s) => match ($s) {
            'accepted', 'active' => $T['green'],
            'pending' => $T['amber'],
            default => $T['red'],
        };

        $can = fn ($key) => (bool) ($dashboardSections[$key] ?? false);

        $engVisible = $can('index_engineerings');
        $craftVisible = $can('index_craft_licenses');
        $engineeringRevenue = $engVisible ? (float) ($stats['engineering_revenue'] ?? 0) : 0;
        $craftRevenue = $craftVisible ? (float) ($stats['craft_revenue'] ?? 0) : 0;
        $visibleRevenueTotal = $engineeringRevenue + $craftRevenue;

        /* ---------- Hero KPIs ---------- */
        $heroItems = [];
        if ($can('index_employees')) {
            $heroItems[] = ['key' => 'employees_count', 'label' => __('employees'), 'value' => $stats['employees_count'] ?? 0, 'sub' => 'إجمالي الموظفين المسجلين', 'href' => route('employees.index'), 'icon' => 'icon-users', 'tone' => 'tone-blue'];
        }
        if ($can('index_zk')) {
            $heroItems[] = ['key' => 'today_attendance', 'label' => __('Today Attendance'), 'value' => $stats['today_attendance'] ?? 0, 'sub' => 'موظفون سجّلوا حضورهم اليوم', 'href' => route('zk'), 'icon' => 'icon-clock', 'tone' => 'tone-green'];
        }
        if ($engVisible || $craftVisible) {
            $heroItems[] = ['key' => 'visible_revenue_total', 'label' => 'إجمالي الإيرادات', 'value' => $visibleRevenueTotal, 'suffix' => true, 'sub' => 'الإيرادات الظاهرة ضمن صلاحياتك', 'href' => $engVisible ? route('engineering.index') : route('craft_licenses.index'), 'icon' => 'icon-money', 'tone' => 'tone-teal'];
        }
        if ($can('index_requests')) {
            $heroItems[] = ['key' => 'pending_requests_count', 'label' => 'طلبات معلقة', 'value' => $stats['pending_requests_count'] ?? 0, 'sub' => 'تحتاج إلى مراجعة', 'href' => route('requests.index'), 'icon' => 'icon-clipboard', 'tone' => 'tone-purple'];
        }
        if ($can('index_employee_holiday')) {
            $heroItems[] = ['key' => 'pending_holidays', 'label' => 'إجازات معلقة', 'value' => $stats['pending_holidays'] ?? 0, 'sub' => 'طلبات بانتظار الاعتماد', 'href' => route('EmployeeHolidays.index'), 'icon' => 'icon-calendar', 'tone' => 'tone-amber'];
        }
        if ($can('index_EmployeePermissions')) {
            $heroItems[] = ['key' => 'pending_permissions', 'label' => 'أذونات معلقة', 'value' => $stats['pending_permissions'] ?? 0, 'sub' => 'أذونات قيد المتابعة', 'href' => route('EmployeePermissions.index'), 'icon' => 'icon-time', 'tone' => 'tone-red'];
        }

        /* ---------- Insights ---------- */
        $attendanceRate = null;
        if ($can('index_employees') && $can('index_zk') && ($stats['employees_count'] ?? 0) > 0) {
            $attendanceRate = min(100, round((($stats['today_attendance'] ?? 0) / $stats['employees_count']) * 100, 1));
        }
        $topDept = null;
        $deptTotalCount = 0;
        $deptItems = collect($dept_distribution ?? []);
        if ($can('index_employees') && $deptItems->isNotEmpty()) {
            $deptTotalCount = $deptItems->sum('employees_count');
            $topDept = $deptItems->sortByDesc('employees_count')->first();
        }

        /* ---------- Pending items for list view ---------- */
        $pendingItemsList = [];
        if ($can('index_requests')) {
            $pendingItemsList[] = ['key' => 'pending_requests_count', 'label' => 'الطلبات المعلقة', 'value' => $stats['pending_requests_count'] ?? 0, 'color' => $T['blue'], 'href' => route('requests.index'), 'icon' => 'icon-clipboard'];
        }
        if ($engVisible) {
            $pendingItemsList[] = ['key' => 'pending_payments', 'label' => 'ملفات هندسية بمبالغ متبقية', 'value' => $stats['pending_payments'] ?? 0, 'color' => $T['amber'], 'href' => route('engineering.index'), 'icon' => 'icon-money'];
        }
        if ($can('index_employee_holiday')) {
            $pendingItemsList[] = ['key' => 'pending_holidays', 'label' => 'الإجازات المعلقة', 'value' => $stats['pending_holidays'] ?? 0, 'color' => $T['teal'], 'href' => route('EmployeeHolidays.index'), 'icon' => 'icon-calendar'];
        }
        if ($can('index_EmployeePermissions')) {
            $pendingItemsList[] = ['key' => 'pending_permissions', 'label' => 'الأذونات المعلقة', 'value' => $stats['pending_permissions'] ?? 0, 'color' => $T['purple'], 'href' => route('EmployeePermissions.index'), 'icon' => 'icon-time'];
        }
        if ($craftVisible) {
            $pendingItemsList[] = ['key' => 'unpaid_licenses', 'label' => 'الرخص غير المسددة', 'value' => $stats['unpaid_licenses'] ?? 0, 'color' => $T['red'], 'href' => route('craft_licenses.index'), 'icon' => 'icon-document'];
        }

        /* ---------- Grouped metrics ---------- */
        $metricGroups = [];

        $hrMetrics = [];
        if ($can('index_departments')) { $hrMetrics[] = ['key' => 'departments_count', 'label' => __('departments'), 'value' => $stats['departments_count'] ?? 0, 'href' => route('departments.index')]; }
        if ($can('index_sections'))    { $hrMetrics[] = ['key' => 'sections_count', 'label' => __('sections'), 'value' => $stats['sections_count'] ?? 0, 'href' => route('sections.index')]; }
        if ($can('index_jobs'))        { $hrMetrics[] = ['key' => 'jobs_count', 'label' => __('jobs'), 'value' => $stats['jobs_count'] ?? 0, 'href' => route('jobs.index')]; }
        if ($can('index_vehicle'))     { $hrMetrics[] = ['key' => 'vehicles_count', 'label' => __('vehicles'), 'value' => $stats['vehicles_count'] ?? 0, 'href' => route('vehicle.index')]; }
        if ($hrMetrics) {
            $metricGroups[] = ['title' => 'الهيكل التنظيمي', 'icon' => 'icon-architecture', 'color' => $T['blue'], 'href' => $can('index_departments') ? route('departments.index') : null, 'metrics' => $hrMetrics];
        }

        if ($engVisible) {
            $metricGroups[] = ['title' => 'الملفات الهندسية', 'icon' => 'icon-architecture', 'color' => $T['purple'], 'href' => route('engineering.index'), 'metrics' => [
                ['key' => 'engineering_count', 'label' => __('Engineering Files'), 'value' => $stats['engineering_count'] ?? 0, 'href' => route('engineering.index')],
                ['key' => 'engineering_payments_count', 'label' => __('Engineering Payments'), 'value' => $stats['engineering_payments_count'] ?? 0, 'href' => route('engineering.index')],
                ['key' => 'engineering_revenue', 'label' => __('Total Revenue'), 'value' => $engineeringRevenue, 'suffix' => true, 'href' => route('engineering.index')],
                ['key' => 'pending_payments', 'label' => __('Pending Payments'), 'value' => $stats['pending_payments'] ?? 0, 'href' => route('engineering.index')],
            ]];
        }

        if ($craftVisible) {
            $metricGroups[] = ['title' => 'رخص الحرف والصناعات', 'icon' => 'icon-tools', 'color' => $T['teal'], 'href' => route('craft_licenses.index'), 'metrics' => [
                ['key' => 'craft_licenses_count', 'label' => __('Craft Licenses'), 'value' => $stats['craft_licenses_count'] ?? 0, 'href' => route('craft_licenses.index')],
                ['key' => 'craft_payments_count', 'label' => __('Total Payments'), 'value' => $stats['craft_payments_count'] ?? 0, 'href' => route('craft_licenses.index')],
                ['key' => 'craft_revenue', 'label' => __('Craft Revenue'), 'value' => $craftRevenue, 'suffix' => true, 'href' => route('craft_licenses.index')],
                ['key' => 'unpaid_licenses', 'label' => __('Unpaid Licenses'), 'value' => $stats['unpaid_licenses'] ?? 0, 'href' => route('craft_licenses.index')],
            ]];
        }

        $serviceMetrics = [];
        if ($can('index_requests'))             { $serviceMetrics[] = ['key' => 'requests_count', 'label' => __('Requests'), 'value' => $stats['requests_count'] ?? 0, 'href' => route('requests.index')]; }
        if ($can('index_reservations'))         { $serviceMetrics[] = ['key' => 'reservations_count', 'label' => __('Reservations'), 'value' => $stats['reservations_count'] ?? 0, 'href' => route('reservations.index')]; }
        if ($can('index_notices'))              { $serviceMetrics[] = ['key' => 'notices_count', 'label' => __('Notices'), 'value' => $stats['notices_count'] ?? 0, 'href' => route('notices.index')]; }
        if ($can('index_imprisonment_orders'))  { $serviceMetrics[] = ['key' => 'imprisonment_orders_count', 'label' => __('Imprisonment Orders'), 'value' => $stats['imprisonment_orders_count'] ?? 0, 'href' => route('imprisonment_orders.index')]; }
        if ($serviceMetrics) {
            $metricGroups[] = ['title' => 'الخدمات العامة', 'icon' => 'icon-clipboard', 'color' => $T['amber'], 'href' => null, 'metrics' => $serviceMetrics];
        }

        $groupCount = count($metricGroups);
        $groupColClass = $groupCount >= 4 ? 'col-xl-3 col-lg-6' : ($groupCount === 3 ? 'col-xl-4 col-lg-6' : ($groupCount === 2 ? 'col-xl-6' : 'col-12'));

        $showAttendance = $can('index_zk');
        $showDept = $can('index_employees');

        /* ---------- Secondary chart sections (one loop renders them all) ---------- */
        $chartSections = [];
        if ($can('index_employees')) {
            $empCharts = [
                ['shell' => 'employee_status', 'title' => 'حالة الموظفين', 'sub' => 'توزيع الموظفين حسب الحالة', 'icon' => 'icon-users', 'color' => $T['blue']],
            ];
            if ($can('index_zk')) {
                $empCharts[] = ['shell' => 'dept_performance', 'title' => 'أداء الأقسام', 'sub' => 'معدل حضور اليوم لكل قسم', 'icon' => 'icon-architecture', 'color' => $T['amber']];
            }
            $chartSections[] = ['label' => 'إحصائيات الموظفين', 'sub' => 'تحليلات الموارد البشرية', 'icon' => 'icon-users', 'color' => $T['blue'], 'charts' => $empCharts];
        }
        if ($can('index_requests')) {
            $chartSections[] = ['label' => 'تحليلات الطلبات', 'sub' => 'إحصائيات متقدمة للطلبات', 'icon' => 'icon-clipboard', 'color' => $T['teal'], 'charts' => [
                ['shell' => 'request_types', 'title' => 'توزيع أنواع الطلبات', 'sub' => 'الطلبات حسب النوع', 'icon' => 'icon-clipboard', 'color' => $T['teal']],
                ['shell' => 'request_trends', 'title' => 'اتجاهات الطلبات', 'sub' => 'عدد الطلبات خلال آخر 12 شهراً', 'icon' => 'icon-chart', 'color' => $T['purple']],
                ['shell' => 'monthly_transactions', 'title' => 'الطلبات الشهرية', 'sub' => 'المكتملة والمعلقة خلال آخر 6 أشهر', 'icon' => 'icon-chart', 'color' => $T['blue']],
                ['shell' => 'status_distribution', 'title' => 'الطلبات حسب الحالة', 'sub' => 'توزيع الطلبات حسب حالتها', 'icon' => 'icon-shield', 'color' => $T['purple']],
            ]];
        }
        if ($engVisible || $craftVisible) {
            $chartSections[] = ['label' => 'تحليلات مالية', 'sub' => 'الإيرادات والتحصيل', 'icon' => 'icon-chart', 'color' => $T['blue'], 'charts' => [
                ['shell' => 'monthly_revenues', 'title' => 'الإيرادات الشهرية', 'sub' => 'آخر 6 أشهر', 'icon' => 'icon-money', 'color' => $T['amber']],
                ['shell' => 'revenue_expenses', 'title' => 'المحصّل مقابل المتبقي', 'sub' => 'حسب نوع الملف', 'icon' => 'icon-analytics', 'color' => $T['teal']],
            ]];
        }

        /* ---------- Quick actions ---------- */
        $quickActions = [];
        if ($can('index_employees'))            { $quickActions[] = ['label' => __('Add Employee'), 'href' => route('employees.index'), 'icon' => 'icon-users', 'color' => $T['blue']]; }
        if ($can('store_requests'))             { $quickActions[] = ['label' => __('New Request'), 'href' => route('requests.create'), 'icon' => 'icon-file-plus', 'color' => $T['blue']]; }
        if ($engVisible)                        { $quickActions[] = ['label' => 'ملفات هندسية', 'href' => route('engineering.index'), 'icon' => 'icon-architecture', 'color' => $T['purple']]; }
        if ($can('create_craft_licenses'))      { $quickActions[] = ['label' => __('New License'), 'href' => route('craft_licenses.create'), 'icon' => 'icon-document', 'color' => $T['teal']]; }
        if ($can('index_employee_reports'))     { $quickActions[] = ['label' => __('Reports'), 'href' => route('employee_reports'), 'icon' => 'icon-analytics', 'color' => $T['amber']]; }
        if ($can('index_employee_holiday'))     { $quickActions[] = ['label' => __('Holidays'), 'href' => route('EmployeeHolidays.index'), 'icon' => 'icon-calendar', 'color' => $T['green']]; }
        if ($can('index_notices'))              { $quickActions[] = ['label' => __('Notices'), 'href' => route('notices.index'), 'icon' => 'icon-notification', 'color' => $T['amber']]; }
        if ($can('index_imprisonment_orders'))  { $quickActions[] = ['label' => __('Imprisonment Orders'), 'href' => route('imprisonment_orders.index'), 'icon' => 'icon-list', 'color' => $T['red']]; }
        if ($can('index_reservations'))         { $quickActions[] = ['label' => __('Reservations'), 'href' => route('reservations.index'), 'icon' => 'icon-calendar', 'color' => $T['blue']]; }
    @endphp

    <div class="dashboard-page">
    <div class="container-fluid">

        {{-- ============ BANNER ============ --}}
        <div class="municipal-dashboard-header dashboard-fade-in">
            <div class="header-content">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center">
                            <div class="brand-icon ml-3">
                                <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-building"></use></svg>
                            </div>
                            <div>
                                <h2 class="welcome-title">بلدية جباليا النزلة</h2>
                                <div class="welcome-subtitle">نظام الإدارة الإلكترونية — لوحة التحكم المركزية</div>
                                <div class="mt-3 d-flex flex-wrap align-items-center" style="gap:8px;">
                                    <span class="date-pill"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-user"></use></svg> أهلاً بك، {{ auth()->user()->name ?? __('User') }}</span>
                                    <span class="date-pill"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-calendar"></use></svg> {{ now()->translatedFormat('l، d F Y') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 text-lg-right mt-4 mt-lg-0">
                        <div class="d-inline-flex align-items-center flex-wrap" style="gap:8px;">
                            <span class="date-pill" id="liveClock"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-clock"></use></svg> {{ now()->format('h:i A') }}</span>
                            <span class="date-pill" id="livePill" style="display:none;" role="status" aria-live="polite">
                                <span style="width:8px;height:8px;background:#16A085;border-radius:50%;display:inline-block;animation:livePulse 1.5s ease-in-out infinite;"></span>
                                <span>مباشر</span>
                                <span id="liveUpdated" style="opacity:.7;font-size:.75rem;"></span>
                            </span>
                            <span class="date-pill" id="liveStatus" aria-live="polite">جارٍ الاتصال...</span>
                            <button type="button" class="header-btn" id="dashboardRefresh" aria-label="تحديث البيانات" title="تحديث البيانات">
                                <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-refresh"></use></svg>
                            </button>
                            <button type="button" class="header-btn" id="dashboardThemeToggle" aria-label="تبديل الوضع الليلي" title="تبديل الوضع الليلي">
                                <svg class="svg-icon theme-icon" aria-hidden="true" focusable="false"><use href="#icon-moon"></use></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ HERO KPI CARDS ============ --}}
        @if(count($heroItems))
        <section class="kpi-grid" aria-label="أبرز المؤشرات">
            @foreach($heroItems as $item)
            <a href="{{ $item['href'] }}" class="kpi-card {{ $item['tone'] }}" style="animation-delay:{{ $loop->index * 70 }}ms">
                <span class="kpi-top">
                    <span class="kpi-label">{{ $item['label'] }}</span>
                    <span class="kpi-icon"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#{{ $item['icon'] }}"></use></svg></span>
                </span>
                <span class="kpi-value"><span data-kpi="{{ $item['key'] }}" data-value="{{ $item['value'] }}"@if(!empty($item['suffix'])) data-suffix=" {{ __('NIS') }}"@endif>{{ number_format($item['value']) }}</span></span>
                <span class="kpi-sub">{{ $item['sub'] }}</span>
            </a>
            @endforeach
        </section>
        @endif

        {{-- ============ QUICK ACTIONS ============ --}}
        @if(count($quickActions))
        <div class="dash-label dashboard-fade-in">
            <span class="dl-icon" style="--c:{{ $T['blue'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-dashboard"></use></svg></span>
            <div><h3>إجراءات سريعة</h3><p>اختصارات للعمليات المتاحة حسب صلاحياتك</p></div>
        </div>
        <div class="quick-strip dashboard-fade-in">
            @foreach($quickActions as $action)
            <a href="{{ $action['href'] }}" class="quick-pill">
                <svg class="svg-icon" style="color:{{ $action['color'] }}" aria-hidden="true" focusable="false"><use href="#{{ $action['icon'] }}"></use></svg>
                {{ $action['label'] }}
            </a>
            @endforeach
        </div>
        @endif

        {{-- ============ PENDING ITEMS ============ --}}
        @if(count($pendingItemsList))
        <div class="dash-label dashboard-fade-in">
            <span class="dl-icon" style="--c:{{ $T['amber'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-exclamation"></use></svg></span>
            <div><h3>عناصر تحتاج إلى متابعة</h3><p>المؤشرات المعلقة حسب الصلاحيات المتاحة</p></div>
        </div>
        <div class="dash-panel dashboard-fade-in mb-4" style="height:auto">
            <ul class="pending-list">
                @foreach($pendingItemsList as $item)
                <li class="pending-item">
                    <span class="pending-icon" style="--c:{{ $item['color'] }}">
                        <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#{{ $item['icon'] }}"></use></svg>
                    </span>
                    <div class="pending-main">
                        <div class="pending-label">{{ $item['label'] }}</div>
                        <div class="pending-value" data-kpi="{{ $item['key'] }}" data-value="{{ $item['value'] }}">{{ number_format($item['value']) }}</div>
                    </div>
                    <a href="{{ $item['href'] }}" class="pending-action" style="color:#fff">
                        مراجعة
                        <svg class="svg-icon" style="width:12px;height:12px" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg>
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- ============ GROUPED DOMAIN METRICS ============ --}}
        @if(count($metricGroups))
        <div class="dash-label dashboard-fade-in">
            <span class="dl-icon" style="--c:{{ $T['teal'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-signal"></use></svg></span>
            <div><h3>المؤشرات التفصيلية</h3><p>مؤشرات كل وحدة متاحة حسب صلاحياتك</p></div>
        </div>
        <div class="row">
            @foreach($metricGroups as $group)
            <div class="{{ $groupColClass }} mb-4">
                <div class="dash-panel">
                    <div class="panel-head">
                        <div class="panel-head-main">
                            <span class="panel-icon" style="--c:{{ $group['color'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#{{ $group['icon'] }}"></use></svg></span>
                            <div class="panel-title">{{ $group['title'] }}</div>
                        </div>
                        @if($group['href'])
                        <a href="{{ $group['href'] }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                        @endif
                    </div>
                    <div class="metric-grid">
                        @foreach($group['metrics'] as $metric)
                        <a href="{{ $metric['href'] }}" class="metric clickable">
                            <span class="m-label">{{ $metric['label'] }}</span>
                            <span class="m-value"><span data-kpi="{{ $metric['key'] }}" data-value="{{ $metric['value'] }}"@if(!empty($metric['suffix'])) data-suffix=" {{ __('NIS') }}"@endif>{{ number_format($metric['value']) }}</span></span>
                        </a>
                        @endforeach
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        {{-- ============ ATTENDANCE + DEPARTMENTS ============ --}}
        @if($showAttendance || $showDept)
        <div class="dash-label dashboard-fade-in">
            <span class="dl-icon" style="--c:{{ $T['blue'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chart"></use></svg></span>
            <div><h3>التحليلات</h3><p>مؤشرات الحضور وتوزيع القوى العاملة — تتحدث تلقائياً</p></div>
        </div>
        <div class="row">
            @if($showAttendance)
            <div class="{{ $showDept ? 'col-lg-8' : 'col-12' }} mb-4">
                <div class="dash-panel">
                    <div class="panel-head">
                        <div class="panel-head-main">
                            <span class="panel-icon" style="--c:{{ $T['blue'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-clock"></use></svg></span>
                            <div><div class="panel-title">{{ __('Attendance Analytics') }}</div><div class="panel-sub">{{ __('Last 7 days performance') }}@if($attendanceRate !== null) — معدل اليوم {{ $attendanceRate }}%@endif</div></div>
                        </div>
                        <a href="{{ route('zk') }}" class="panel-link">{{ __('View Attendance') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                    </div>
                    <div class="panel-body chart-panel-body">
                        <div class="chart-shell chart-loading" data-chart-shell="attendance">
                            <div id="attendance_chart" class="chart-container" role="img" aria-label="تحليلات الحضور لآخر 7 أيام"></div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
            @if($showDept)
            <div class="{{ $showAttendance ? 'col-lg-4' : 'col-12' }} mb-4">
                <div class="dash-panel">
                    <div class="panel-head">
                        <div class="panel-head-main">
                            <span class="panel-icon" style="--c:{{ $T['teal'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-users"></use></svg></span>
                            <div><div class="panel-title">{{ __('Employees by Dept.') }}</div><div class="panel-sub" id="deptPanelSummary">{{ __('Total: ') }} {{ number_format($stats['employees_count'] ?? 0) }}@if($topDept && $deptTotalCount > 0) — {{ data_get($topDept, 'name') }} {{ round(((float) data_get($topDept, 'employees_count', 0) / $deptTotalCount) * 100) }}%@endif</div></div>
                        </div>
                        @if($can('index_departments'))
                        <a href="{{ route('departments.index') }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                        @endif
                    </div>
                    <div class="panel-body chart-panel-body">
                        <div class="chart-shell chart-loading" data-chart-shell="departments"><div id="dept_chart" role="img" aria-label="توزيع الموظفين حسب الأقسام"></div></div>
                    </div>
                </div>
            </div>
            @endif
        </div>
        @endif

        {{-- ============ SECONDARY CHART SECTIONS ============ --}}
        @foreach($chartSections as $section)
        <div class="dash-label dashboard-fade-in">
            <span class="dl-icon" style="--c:{{ $section['color'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#{{ $section['icon'] }}"></use></svg></span>
            <div><h3>{{ $section['label'] }}</h3><p>{{ $section['sub'] }}</p></div>
        </div>
        <div class="row mb-2">
            @foreach($section['charts'] as $chart)
            <div class="col-lg-6 mb-4">
                <div class="dash-panel tinted" style="--c:{{ $chart['color'] }}">
                    <div class="panel-head">
                        <div class="panel-head-main">
                            <span class="panel-icon"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#{{ $chart['icon'] }}"></use></svg></span>
                            <div><div class="panel-title">{{ $chart['title'] }}</div><div class="panel-sub">{{ $chart['sub'] }}</div></div>
                        </div>
                    </div>
                    <div class="panel-body chart-panel-body">
                        <div class="chart-shell chart-loading" data-chart-shell="{{ $chart['shell'] }}">
                            <div id="{{ $chart['shell'] }}_chart" class="chart-container" role="img" aria-label="{{ $chart['title'] }}"></div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endforeach

        {{-- ============ LATEST FEEDS ============ --}}
        <div class="dash-label dashboard-fade-in">
            <span class="dl-icon" style="--c:{{ $T['purple'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-bell"></use></svg></span>
            <div><h3>أحدث النشاطات</h3><p>آخر السجلات المتاحة حسب صلاحياتك</p></div>
        </div>
        <div class="feed-grid dashboard-fade-in">

            @if($can('index_requests') && isset($most_used_services) && $most_used_services->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['amber'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chart"></use></svg></span>
                        <div class="panel-title">{{ __('أكثر الخدمات استخداماً') }}</div>
                    </div>
                </div>
                <ul class="feed">
                    @foreach($most_used_services as $service)
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['amber'] }}">{{ $loop->iteration }}</span>
                        <div class="feed-main"><span class="feed-title">{{ $service->name ?? '---' }}</span></div>
                        <div class="feed-side"><span class="feed-date">{{ $service->count ?? 0 }} {{ __('استخدام') }}</span></div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(isset($internal_actions) && $internal_actions->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['teal'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-tools"></use></svg></span>
                        <div class="panel-title">{{ __('آخر الإجراءات الداخلية') }}</div>
                    </div>
                </div>
                <ul class="feed">
                    @foreach($internal_actions as $action)
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['teal'] }}"><svg class="svg-icon" style="width:16px;height:16px" aria-hidden="true" focusable="false"><use href="#icon-tools"></use></svg></span>
                        <div class="feed-main">
                            <span class="feed-title">{{ $action->action ?? '---' }}</span>
                            <div class="feed-meta">{{ $action->description ?? '' }}</div>
                        </div>
                        <div class="feed-side"><span class="feed-date">{{ $action->created_at?->diffForHumans() ?? '---' }}</span></div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($can('index_employees') && isset($latest_employees) && $latest_employees->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['blue'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-users"></use></svg></span>
                        <div class="panel-title">{{ __('Latest Employee Registrations') }}</div>
                    </div>
                    <a href="{{ route('employees.index') }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                </div>
                <ul class="feed">
                    @foreach($latest_employees as $emp)
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['blue'] }}">{{ mb_substr($emp->name, 0, 1) }}</span>
                        <div class="feed-main">
                            <a href="{{ route('employees.show', $emp->id) }}" class="feed-title">{{ $emp->name }}</a>
                            <div class="feed-meta">ID: {{ $emp->czn_id }} · {{ $emp->job->name ?? '---' }}</div>
                        </div>
                        <div class="feed-side"><span class="feed-date">{{ $emp->created_at->diffForHumans() }}</span></div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($can('index_employee_holiday') && isset($latest_holidays) && $latest_holidays->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['amber'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-calendar"></use></svg></span>
                        <div class="panel-title">{{ __('Latest Holiday Requests') }}</div>
                    </div>
                    <a href="{{ route('EmployeeHolidays.index') }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                </div>
                <ul class="feed">
                    @foreach($latest_holidays as $holiday)
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['green'] }}">{{ mb_substr($holiday->employee->name ?? '?', 0, 1) }}</span>
                        <div class="feed-main">
                            @if($holiday->employee)
                            <a href="{{ route('employees.show', $holiday->employee->id) }}" class="feed-title">{{ $holiday->employee->name }}</a>
                            @else
                            <span class="feed-title">---</span>
                            @endif
                            <div class="feed-meta">{{ $holiday->holiday->name ?? '---' }} · {{ $holiday->vacation_days }} {{ __('days') }}</div>
                        </div>
                        <div class="feed-side">
                            <span class="status-badge" style="--c:{{ $statusColor($holiday->status) }}">{{ __($holiday->status) }}</span>
                            <span class="feed-date">{{ $holiday->created_at->diffForHumans() }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($engVisible && isset($latest_engineering_files) && $latest_engineering_files->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['purple'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-architecture"></use></svg></span>
                        <div class="panel-title">{{ __('Latest Engineering Files') }}</div>
                    </div>
                    <a href="{{ route('engineering.index') }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                </div>
                <ul class="feed">
                    @foreach($latest_engineering_files as $file)
                    @php
                        $fullName = trim(implode(' ', array_filter([
                            $file->first_name ?? null,
                            $file->father_name ?? null,
                            $file->grandfather_name ?? null,
                            $file->family_name ?? null,
                        ])));
                        $ownerName = $file->owner_name ?? $file->owner_full_name ?? $fullName;
                        $isPaid = isset($file->remaining_amount) && (float) $file->remaining_amount <= 0;
                        $isPartial = isset($file->paid_amount) && (float) $file->paid_amount > 0 && ! $isPaid;
                    @endphp
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['purple'] }}"><svg class="svg-icon" style="width:16px;height:16px" aria-hidden="true" focusable="false"><use href="#icon-architecture"></use></svg></span>
                        <div class="feed-main">
                            <div class="feed-title">{{ $file->file_number ?? '---' }}</div>
                            <div class="feed-meta">{{ $ownerName !== '' ? $ownerName : '---' }} · {{ $file->location ?? $file->neighborhood ?? '---' }}</div>
                        </div>
                        <div class="feed-side">
                            <span class="status-badge" style="--c:{{ $isPaid ? $T['green'] : ($isPartial ? $T['amber'] : $T['red']) }}">{{ $isPaid ? __('Paid') : ($isPartial ? __('Partial') : __('Pending')) }}</span>
                            <span class="feed-date">{{ $file->created_at->diffForHumans() }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($craftVisible && isset($latest_craft_licenses) && $latest_craft_licenses->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['teal'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-tools"></use></svg></span>
                        <div class="panel-title">{{ __('Latest Craft Licenses') }}</div>
                    </div>
                    <a href="{{ route('craft_licenses.index') }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                </div>
                <ul class="feed">
                    @foreach($latest_craft_licenses as $license)
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['teal'] }}"><svg class="svg-icon" style="width:16px;height:16px" aria-hidden="true" focusable="false"><use href="#icon-document"></use></svg></span>
                        <div class="feed-main">
                            <div class="feed-title">{{ $license->file_number ?? '---' }}</div>
                            <div class="feed-meta">{{ $license->owner_name ?? $license->property_owner ?? $license->commercial_name ?? '---' }}</div>
                        </div>
                        <div class="feed-side">
                            <span class="status-badge" style="--c:{{ $statusColor($license->status) }}">{{ __('craft.status_' . $license->status) }}</span>
                            <span class="feed-date">{{ $license->created_at->diffForHumans() }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($can('index_requests') && isset($latest_requests) && $latest_requests->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['blue'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-clipboard"></use></svg></span>
                        <div class="panel-title">{{ __('Latest Requests') }}</div>
                    </div>
                    <a href="{{ route('requests.index') }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                </div>
                <ul class="feed">
                    @foreach($latest_requests as $req)
                    @php $isReqPending = ($req->status?->name) === 'قيد الانتظار'; @endphp
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['blue'] }}"><svg class="svg-icon" style="width:16px;height:16px" aria-hidden="true" focusable="false"><use href="#icon-clipboard"></use></svg></span>
                        <div class="feed-main">
                            <a href="{{ route('requests.show', $req->id) }}" class="feed-title">{{ \Illuminate\Support\Str::limit($req->text ?? '---', 40) }}</a>
                            <div class="feed-meta">{{ $req->creator->name ?? '---' }} · {{ $req->requestType->name ?? '---' }}</div>
                        </div>
                        <div class="feed-side">
                            <span class="status-badge" style="--c:{{ $isReqPending ? $T['amber'] : $T['green'] }}">{{ $req->status?->name ?? '---' }}</span>
                            <span class="feed-date">{{ $req->created_at->diffForHumans() }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($can('index_notifications') && isset($latest_notifications) && $latest_notifications->count() > 0)
            <div class="dash-panel">
                <div class="panel-head">
                    <div class="panel-head-main">
                        <span class="panel-icon" style="--c:{{ $T['red'] }}"><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-notification"></use></svg></span>
                        <div class="panel-title">{{ __('أحدث الإشعارات') }}</div>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="panel-link">{{ __('View All') }} <svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-chevron-left"></use></svg></a>
                </div>
                <ul class="feed">
                    @foreach($latest_notifications as $notification)
                    <li class="feed-item">
                        <span class="feed-avatar" style="--c:{{ $T['red'] }}"><svg class="svg-icon" style="width:16px;height:16px" aria-hidden="true" focusable="false"><use href="#icon-notification"></use></svg></span>
                        <div class="feed-main">
                            <span class="feed-title">{{ \Illuminate\Support\Str::limit($notification->data['message'] ?? $notification->data['title'] ?? '---', 40) }}</span>
                        </div>
                        <div class="feed-side">
                            @if(!$notification->read_at)
                            <span class="status-badge" style="--c:{{ $T['red'] }}">جديد</span>
                            @endif
                            <span class="feed-date">{{ $notification->created_at?->diffForHumans() ?? '---' }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <div class="dashboard-footer" aria-label="معلومات النظام">
            <span><svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-shield"></use></svg> الواجهة تعمل وفق صلاحيات المستخدم الحالية</span>
            <span>{{ __('Municipality_ERP_System') }}</span>
        </div>
    </div>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    'use strict';

    var FONT = 'Cairo, sans-serif';
    var I18N = @js([
        'attendance' => __('Attendance'),
        'late'       => __('Total Late Minutes'),
        'nis'        => __('NIS'),
    ]);
    var ERR_TITLE = 'تعذر تحميل المخطط';
    var ERR_DESC = 'يمكنك إعادة تحميل الصفحة للمحاولة مرة أخرى.';

    /* Unified color palette (must match the CSS variables) */
    var COLORS = {
        blue: '#0a7bbd',
        sky: '#00a0e0',
        teal: '#0e8f9c',
        purple: '#6b8299',
        amber: '#d9a441',
        orange: '#e0902f',
        red: '#c2381f',
        green: '#1f8a4c'
    };

    var state = {
        data: {
            attendance:           @js(collect($attendance_data ?? [])->values()),
            departments:          @js(collect($dept_distribution ?? [])->values()),
            monthly_transactions: @js(collect($monthly_transactions ?? [])->values()),
            monthly_revenues:     @js(collect($monthly_revenues ?? [])->values()),
            revenue_expenses:     @js(collect($revenue_expenses ?? [])->values()),
            status_distribution:  @js(collect($status_distribution ?? [])->values()),
            employee_status:      @js(collect($employee_status ?? [])->values()),
            dept_performance:     @js(collect($dept_performance ?? [])->values()),
            request_types:        @js(collect($request_types ?? [])->values()),
            request_trends:       @js(collect($request_trends ?? [])->values())
        },
        kpi: {},
        fp: {},
        instances: {},
        rendered: {},
        themeKey: 'municipality_dashboard_theme',
        pollTimer: null,
        pollInterval: 30000,
        backoff: 30000,
        maxBackoff: 300000,
        isPolling: false
    };

    var liveStatsUrl = "{{ route('home.stats', [], false) }}";

    /* ---------- Small helpers ---------- */
    function isDark() { return document.body.classList.contains('dashboard-dark'); }
    function themeName() { return isDark() ? 'dark' : 'light'; }
    function axisColor() { return isDark() ? '#9fb6c9' : '#6b8299'; }
    function gridColor() { return isDark() ? '#1f3650' : '#dde7ee'; }
    function labelColor() { return isDark() ? '#eaf3fa' : '#10283c'; }
    function surfaceColor() { return isDark() ? '#112338' : '#ffffff'; }
    function num(v) { return Number(v || 0).toLocaleString('en-US'); }
    function compact(v) {
        v = Number(v || 0);
        if (Math.abs(v) >= 1000000) return (v / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
        if (Math.abs(v) >= 1000) return (v / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
        return String(Math.round(v));
    }
    function pct(value, total) { return total ? ((value / total) * 100).toFixed(1) : '0.0'; }

    function showChartState(elementId, type, title, description) {
        var el = document.getElementById(elementId);
        if (!el) return;
        el.innerHTML =
            '<div class="chart-state" role="status">' +
                '<svg class="svg-icon" aria-hidden="true" focusable="false"><use href="#icon-' + (type === 'error' ? 'alert' : 'chart') + '"></use></svg>' +
                '<strong>' + title + '</strong><span>' + description + '</span>' +
            '</div>';
    }
    function clearChartState(elementId) {
        var el = document.getElementById(elementId);
        if (el) el.innerHTML = '';
    }
    function finishChartLoading(shellName) {
        var shell = document.querySelector('[data-chart-shell="' + shellName + '"]');
        if (shell) shell.classList.remove('chart-loading');
    }

    /* ---------- Shared option builders ---------- */
    function baseChart(type, height) {
        return {
            type: type, height: height, fontFamily: FONT,
            toolbar: { show: false }, zoom: { enabled: false },
            foreColor: axisColor(),
            animations: { enabled: true, easing: 'easeinout', speed: 450 }
        };
    }
    function axisLabels(formatter, size) {
        var o = { style: { colors: axisColor(), fontFamily: FONT, fontSize: size || '12px', fontWeight: 600 } };
        if (formatter) o.formatter = formatter;
        return o;
    }
    function legendTop() {
        return { position: 'top', horizontalAlign: 'right', fontSize: '12px', fontFamily: FONT, markers: { width: 10, height: 10, radius: 10 } };
    }
    function areaFill() {
        return { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.04, stops: [0, 90, 100] } };
    }
    /* Adds shared grid / tooltip theme / no-data / mobile height to every chart */
    function decorate(opts, mobileHeight, extraResponsive) {
        opts.grid = opts.grid || { borderColor: gridColor(), strokeDashArray: 4, padding: { left: 8, right: 8 } };
        opts.tooltip = Object.assign({ theme: themeName() }, opts.tooltip || {});
        opts.noData = { text: 'لا توجد بيانات', align: 'center', verticalAlign: 'middle', style: { color: '#8b93a7', fontSize: '14px', fontFamily: FONT } };
        opts.responsive = [{ breakpoint: 575, options: Object.assign({ chart: { height: mobileHeight } }, extraResponsive || {}) }];
        return opts;
    }
    function donut(opts) {
        var total = opts.series.reduce(function (s, v) { return s + v; }, 0);
        var o = {
            chart: baseChart(opts.pie ? 'pie' : 'donut', 320),
            series: opts.series,
            labels: opts.labels,
            colors: opts.colors,
            stroke: { width: opts.strokeWidth || 0, colors: [surfaceColor()] },
            legend: {
                position: 'bottom', fontSize: opts.legendSize || '12px', fontFamily: FONT, fontWeight: 600,
                formatter: function (name, o) {
                    var v = o.w.globals.series[o.seriesIndex] || 0;
                    return name + ' — ' + v + ' (' + pct(v, total) + '%)';
                },
                itemMargin: { horizontal: 8, vertical: 4 },
                markers: { width: 9, height: 9, radius: 9 }
            },
            dataLabels: opts.pie
                ? { enabled: true, formatter: function (v) { return Number(v).toFixed(1) + '%'; }, style: { fontFamily: FONT, fontSize: '11px', fontWeight: 700, colors: ['#fff'] }, dropShadow: { enabled: false } }
                : { enabled: false },
            tooltip: { y: { formatter: function (v) { return num(v) + ' — ' + pct(v, total) + '%'; } } }
        };
        if (!opts.pie) {
            o.plotOptions = { pie: { expandOnClick: true, donut: { size: opts.size || '70%', labels: {
                show: true,
                name: { show: true, fontSize: '12px', fontWeight: 700, offsetY: -2, color: axisColor() },
                value: { show: true, fontSize: '20px', fontWeight: 800, offsetY: 5, color: isDark() ? '#fff' : '#1c2236', formatter: function (v) { return num(v); } },
                total: { show: true, label: opts.totalLabel, fontSize: '12px', fontWeight: 600, color: axisColor(), formatter: function () { return num(total); } }
            } } } };
        }
        return decorate(o, 270, { legend: { fontSize: '10px' } });
    }

    /* ---------- Chart definitions ---------- */
    /* api: key in the live-stats JSON · data(): rows · build(rows): ApexCharts options */
    var CHARTS = {
        attendance: {
            el: 'attendance_chart', shell: 'attendance', api: 'attendance',
            empty: ['لا توجد بيانات حضور حالياً', 'لا توجد سجلات متاحة للفترة المعروضة.'],
            build: function (rows) {
                return decorate({
                    chart: baseChart('area', 320),
                    series: [
                        { name: I18N.attendance, data: rows.map(function (r) { return Number(r.count || 0); }) },
                        { name: I18N.late, data: rows.map(function (r) { return Number(r.total_late || 0); }) }
                    ],
                    colors: [COLORS.blue, COLORS.amber],
                    stroke: { curve: 'smooth', width: [3, 2.5], lineCap: 'round' },
                    fill: areaFill(),
                    markers: { size: 0, hover: { size: 5 } },
                    xaxis: { categories: rows.map(function (r) { return r.date || '-'; }), axisBorder: { show: false }, axisTicks: { show: false }, labels: axisLabels() },
                    /* dual axis so late-minutes never flatten the attendance line */
                    yaxis: [
                        { seriesName: I18N.attendance, min: 0, labels: axisLabels(function (v) { return Math.round(v); }) },
                        { seriesName: I18N.late, opposite: true, min: 0, labels: axisLabels(function (v) { return Math.round(v); }) }
                    ],
                    dataLabels: { enabled: false },
                    legend: legendTop(),
                    tooltip: { shared: true, intersect: false }
                }, 260, { legend: { position: 'bottom' } });
            }
        },

        departments: {
            el: 'dept_chart', shell: 'departments', api: 'departments',
            empty: ['لا توجد بيانات أقسام حالياً', 'لا توجد سجلات موظفين مرتبطة بالأقسام لعرضها.'],
            data: function () {
                return (state.data.departments || [])
                    .map(function (i) { return { name: i.name || '---', value: Number(i.employees_count || 0) }; })
                    .filter(function (i) { return i.value > 0; })
                    .sort(function (a, b) { return b.value - a.value; });
            },
            build: function (rows) {
                var top = rows.slice(0, 6);
                var rest = rows.slice(6).reduce(function (s, i) { return s + i.value; }, 0);
                if (rest > 0) top.push({ name: 'أخرى', value: rest });
                return donut({
                    labels: top.map(function (i) { return i.name; }),
                    series: top.map(function (i) { return i.value; }),
                    colors: [COLORS.blue, COLORS.amber, COLORS.teal, COLORS.orange, COLORS.red, COLORS.purple, COLORS.sky],
                    totalLabel: 'إجمالي الموظفين', size: '70%', strokeWidth: 4, legendSize: '11px'
                });
            }
        },

        monthly_transactions: {
            el: 'monthly_transactions_chart', shell: 'monthly_transactions', api: 'monthly_transactions',
            empty: ['لا توجد بيانات طلبات', 'لا توجد طلبات للفترة المعروضة.'],
            build: function (rows) {
                return decorate({
                    chart: baseChart('area', 320),
                    series: [
                        { name: 'مكتمل', data: rows.map(function (r) { return Number(r.completed || 0); }) },
                        { name: 'قيد الانتظار', data: rows.map(function (r) { return Number(r.pending || 0); }) }
                    ],
                    colors: [COLORS.teal, COLORS.amber],
                    stroke: { curve: 'smooth', width: 3, lineCap: 'round' },
                    fill: areaFill(),
                    markers: { size: 0, hover: { size: 6, strokeWidth: 3 } },
                    xaxis: { categories: rows.map(function (r) { return r.month || '-'; }), axisBorder: { show: false }, axisTicks: { show: false }, labels: axisLabels() },
                    yaxis: { min: 0, labels: axisLabels(function (v) { return Math.round(v); }) },
                    dataLabels: { enabled: false },
                    legend: legendTop(),
                    tooltip: { shared: true, intersect: false, y: { formatter: num } }
                }, 260, { legend: { position: 'bottom' } });
            }
        },

        monthly_revenues: {
            el: 'monthly_revenues_chart', shell: 'monthly_revenues', api: 'monthly_revenues',
            empty: ['لا توجد بيانات إيرادات', 'لا توجد سجلات إيرادات للفترة المعروضة.'],
            build: function (rows) {
                return decorate({
                    chart: baseChart('bar', 320),
                    series: [
                        { name: 'هندسية', data: rows.map(function (r) { return Number(r.engineering || 0); }) },
                        { name: 'حرفية', data: rows.map(function (r) { return Number(r.craft || 0); }) }
                    ],
                    colors: [COLORS.amber, COLORS.teal],
                    plotOptions: { bar: { horizontal: false, columnWidth: '50%', borderRadius: 8, borderRadiusApplication: 'end', dataLabels: { position: 'top' } } },
                    dataLabels: { enabled: rows.length <= 6, formatter: function (v) { return Number(v) > 0 ? compact(v) : ''; }, offsetY: -20, style: { fontFamily: FONT, fontSize: '11px', fontWeight: 700, colors: [labelColor()] }, background: { enabled: false } },
                    xaxis: { categories: rows.map(function (r) { return r.month || '-'; }), axisBorder: { show: false }, axisTicks: { show: false }, labels: axisLabels() },
                    yaxis: { min: 0, labels: axisLabels(compact) },
                    legend: legendTop(),
                    tooltip: { shared: true, intersect: false, y: { formatter: function (v) { return num(v) + ' ' + I18N.nis; } } }
                }, 260, { legend: { position: 'bottom' } });
            }
        },

        /* revenue = collected, expense = remaining (same keys, real data) */
        revenue_expenses: {
            el: 'revenue_expenses_chart', shell: 'revenue_expenses', api: 'revenue_expenses',
            empty: ['لا توجد بيانات مالية', 'لا توجد سجلات مالية لعرضها.'],
            build: function (rows) {
                return decorate({
                    chart: baseChart('bar', 320),
                    series: [
                        { name: 'محصّل', data: rows.map(function (r) { return Number(r.revenue || 0); }) },
                        { name: 'متبقي', data: rows.map(function (r) { return Number(r.expense || 0); }) }
                    ],
                    colors: [COLORS.teal, COLORS.amber],
                    plotOptions: { bar: { horizontal: true, borderRadius: 8, borderRadiusApplication: 'end', barHeight: '40%', dataLabels: { position: 'right' } } },
                    dataLabels: { enabled: true, formatter: function (v) { return Number(v) > 0 ? compact(v) : ''; }, offsetX: 8, style: { fontFamily: FONT, fontSize: '11px', fontWeight: 700, colors: [labelColor()] }, background: { enabled: false } },
                    /* horizontal bars: xaxis = value axis (bottom), yaxis = category labels */
                    xaxis: { categories: rows.map(function (r) { return r.category || '-'; }), min: 0, labels: axisLabels(compact), axisBorder: { show: false }, axisTicks: { show: false } },
                    yaxis: { labels: Object.assign(axisLabels(), { maxWidth: 110 }) },
                    grid: { borderColor: gridColor(), strokeDashArray: 4, padding: { left: 8, right: 24 } },
                    legend: legendTop(),
                    tooltip: { shared: true, intersect: false, y: { formatter: function (v) { return num(v) + ' ' + I18N.nis; } } }
                }, 260, { legend: { position: 'bottom' } });
            }
        },

        status_distribution: {
            el: 'status_distribution_chart', shell: 'status_distribution', api: 'status_distribution',
            empty: ['لا توجد بيانات حالات', 'لا توجد سجلات حالات للفترة المعروضة.'],
            build: function (rows) {
                return donut({
                    labels: rows.map(function (r) { return r.status || '---'; }),
                    series: rows.map(function (r) { return Number(r.count || 0); }),
                    colors: [COLORS.blue, COLORS.teal, COLORS.amber, COLORS.red, COLORS.purple, COLORS.green],
                    totalLabel: 'إجمالي الطلبات', size: '72%'
                });
            }
        },

        employee_status: {
            el: 'employee_status_chart', shell: 'employee_status', api: 'employee_status',
            empty: ['لا توجد بيانات حالة', 'لا توجد سجلات حالة للموظفين.'],
            build: function (rows) {
                return donut({
                    pie: true,
                    labels: rows.map(function (r) { return r.status || '---'; }),
                    series: rows.map(function (r) { return Number(r.count || 0); }),
                    colors: [COLORS.green, COLORS.blue, COLORS.amber, COLORS.red, COLORS.purple]
                });
            }
        },

        dept_performance: {
            el: 'dept_performance_chart', shell: 'dept_performance', api: 'dept_performance',
            empty: ['لا توجد بيانات أداء', 'لا توجد بيانات أداء للأقسام.'],
            build: function (rows) {
                return decorate({
                    chart: baseChart('bar', 320),
                    series: [{ name: 'معدل الحضور', data: rows.map(function (r) { return Number(r.attendance_rate || 0); }) }],
                    colors: [COLORS.amber],
                    plotOptions: { bar: { horizontal: true, borderRadius: 8, borderRadiusApplication: 'end', barHeight: '40%', dataLabels: { position: 'right' } } },
                    dataLabels: { enabled: true, formatter: function (v) { return Number(v) > 0 ? Number(v).toFixed(1) + '%' : ''; }, offsetX: 8, style: { fontFamily: FONT, fontSize: '11px', fontWeight: 700, colors: [labelColor()] }, background: { enabled: false } },
                    /* value axis is xaxis in horizontal bars */
                    xaxis: { categories: rows.map(function (r) { return r.department || '---'; }), min: 0, max: 100, labels: axisLabels(function (v) { return Math.round(v) + '%'; }), axisBorder: { show: false }, axisTicks: { show: false } },
                    yaxis: { labels: Object.assign(axisLabels(), { maxWidth: 150 }) },
                    grid: { borderColor: gridColor(), strokeDashArray: 4, padding: { left: 8, right: 24 } },
                    legend: { show: false },
                    tooltip: { y: { formatter: function (v) { return Number(v).toFixed(1) + '%'; } } }
                }, 260);
            }
        },

        request_types: {
            el: 'request_types_chart', shell: 'request_types', api: 'request_types',
            empty: ['لا توجد بيانات أنواع', 'لا توجد بيانات أنواع الطلبات.'],
            build: function (rows) {
                return donut({
                    labels: rows.map(function (r) { return r.type || '---'; }),
                    series: rows.map(function (r) { return Number(r.count || 0); }),
                    colors: [COLORS.blue, COLORS.amber, COLORS.teal, COLORS.orange, COLORS.red, COLORS.green, COLORS.purple, COLORS.sky],
                    totalLabel: 'إجمالي', size: '65%', legendSize: '11px'
                });
            }
        },

        request_trends: {
            el: 'request_trends_chart', shell: 'request_trends', api: 'request_trends',
            empty: ['لا توجد بيانات اتجاهات', 'لا توجد بيانات اتجاهات الطلبات.'],
            build: function (rows) {
                return decorate({
                    chart: baseChart('area', 320),
                    series: [{ name: 'عدد الطلبات', data: rows.map(function (r) { return Number(r.count || 0); }) }],
                    colors: [COLORS.purple],
                    stroke: { curve: 'smooth', width: 3, lineCap: 'round' },
                    fill: areaFill(),
                    markers: { size: 0, hover: { size: 6, strokeWidth: 3 } },
                    xaxis: { categories: rows.map(function (r) { return r.period || '-'; }), axisBorder: { show: false }, axisTicks: { show: false }, labels: Object.assign(axisLabels(null, '11px'), { rotate: -45 }) },
                    yaxis: { min: 0, labels: axisLabels(function (v) { return Math.round(v); }) },
                    dataLabels: { enabled: false },
                    legend: { show: false },
                    tooltip: { shared: true, intersect: false, y: { formatter: num } }
                }, 260);
            }
        }
    };

    /* Default data accessor: rows straight from state.data[api] */
    Object.keys(CHARTS).forEach(function (key) {
        var def = CHARTS[key];
        if (!def.data) def.data = function () { return Array.isArray(state.data[def.api]) ? state.data[def.api] : []; };
    });

    /* ---------- Render / destroy ---------- */
    function destroyChart(key) {
        if (state.instances[key]) { state.instances[key].destroy(); state.instances[key] = null; }
    }

    function renderChart(key) {
        var def = CHARTS[key];
        var el = def && document.getElementById(def.el);
        if (!el) return;

        destroyChart(key);
        clearChartState(def.el);
        state.rendered[key] = true;

        var Apex = window.ApexCharts;
        if (!Apex) {
            showChartState(def.el, 'error', ERR_TITLE, ERR_DESC);
            finishChartLoading(def.shell);
            return;
        }

        var rows = def.data();
        if (!rows.length) {
            showChartState(def.el, 'empty', def.empty[0], def.empty[1]);
            finishChartLoading(def.shell);
            return;
        }

        try {
            var chart = new Apex(el, def.build(rows));
            state.instances[key] = chart;
            chart.render().then(function () { finishChartLoading(def.shell); }).catch(function () {
                finishChartLoading(def.shell);
                showChartState(def.el, 'error', 'تعذر تحميل البيانات', 'حدث خطأ أثناء عرض المخطط.');
            });
        } catch (e) {
            finishChartLoading(def.shell);
            showChartState(def.el, 'error', 'تعذر تحميل البيانات', 'حدث خطأ أثناء عرض المخطط.');
        }
    }

    function showAllChartsError() {
        Object.keys(CHARTS).forEach(function (key) {
            var def = CHARTS[key];
            showChartState(def.el, 'error', ERR_TITLE, ERR_DESC);
            finishChartLoading(def.shell);
        });
    }

    /* Lazy render: a chart is drawn only when its panel is near the viewport */
    function initDashboardCharts() {
        if (!('IntersectionObserver' in window)) {
            Object.keys(CHARTS).forEach(renderChart);
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                io.unobserve(entry.target);
                renderChart(entry.target.getAttribute('data-chart-key'));
            });
        }, { rootMargin: '250px 0px' });

        Object.keys(CHARTS).forEach(function (key) {
            var shell = document.querySelector('[data-chart-shell="' + CHARTS[key].shell + '"]');
            if (!shell) return;
            shell.setAttribute('data-chart-key', key);
            io.observe(shell);
        });
    }

    function rerenderVisibleCharts() {
        Object.keys(state.rendered).forEach(function (key) { if (state.rendered[key]) renderChart(key); });
    }

    /* ---------- KPI counters ---------- */
    function formatKpiValue(value, el) {
        return Number(value).toLocaleString('en-US', { maximumFractionDigits: 0 }) + (el.getAttribute('data-suffix') || '');
    }

    function animateCounter(el, to) {
        var from = Number(el.__counterValue || 0);
        var target = Number(to);
        if (!Number.isFinite(target)) return;
        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || from === target) {
            el.textContent = formatKpiValue(target, el);
            el.__counterValue = target;
            return;
        }
        var startedAt = null, duration = 1100;
        function frame(ts) {
            if (startedAt === null) startedAt = ts;
            var p = Math.min(1, (ts - startedAt) / duration);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = formatKpiValue(from + (target - from) * eased, el);
            if (p < 1) window.requestAnimationFrame(frame);
            else el.__counterValue = target;
        }
        window.requestAnimationFrame(frame);
    }

    function pulseKpi(el, increased) {
        el.classList.remove('kpi-flash-up', 'kpi-flash-down');
        void el.offsetWidth;
        el.classList.add(increased ? 'kpi-flash-up' : 'kpi-flash-down');
        window.setTimeout(function () { el.classList.remove('kpi-flash-up', 'kpi-flash-down'); }, 650);
    }

    function initializeKpis() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-kpi][data-value]'), function (el) {
            var key = el.getAttribute('data-kpi');
            var value = Number(el.getAttribute('data-value'));
            if (!Number.isFinite(value)) return;
            el.__counterValue = 0;
            if (typeof state.kpi[key] === 'undefined') state.kpi[key] = value;
            animateCounter(el, value);
        });
    }

    function applyLiveKpis(kpis) {
        if (!kpis || typeof kpis !== 'object') return;
        Object.keys(kpis).forEach(function (key) {
            var next = Number(kpis[key]);
            if (!Number.isFinite(next)) return;
            var previous = Object.prototype.hasOwnProperty.call(state.kpi, key) ? Number(state.kpi[key]) : next;
            /* Unchanged value: leave the DOM (and any running intro animation) alone */
            if (previous === next) { state.kpi[key] = next; return; }
            Array.prototype.forEach.call(document.querySelectorAll('[data-kpi="' + key + '"]'), function (el) {
                el.__counterValue = previous;
                el.setAttribute('data-value', String(next));
                animateCounter(el, next);
                pulseKpi(el, next > previous);
            });
            state.kpi[key] = next;
        });
    }

    /* ---------- Live updates ---------- */
    function updateDepartmentSummary(departments) {
        var summary = document.getElementById('deptPanelSummary');
        if (!summary || !Array.isArray(departments)) return;
        var total = departments.reduce(function (s, i) { return s + Number(i.employees_count || 0); }, 0);
        var top = departments.slice().sort(function (a, b) { return Number(b.employees_count || 0) - Number(a.employees_count || 0); })[0];
        var text = 'الإجمالي: ' + num(total);
        if (top && total > 0) text += ' — ' + (top.name || '---') + ' ' + Math.round((Number(top.employees_count || 0) / total) * 100) + '%';
        summary.textContent = text;
    }

    function updateLiveCharts(data) {
        Object.keys(CHARTS).forEach(function (key) {
            var def = CHARTS[key];
            if (!def.api) return;
            var next = data[def.api];
            if (!Array.isArray(next)) return;
            var fp = JSON.stringify(next);
            if (fp === state.fp[key]) return;
            state.fp[key] = fp;
            state.data[def.api] = next;
            if (key === 'departments') updateDepartmentSummary(next);
            if (state.rendered[key]) renderChart(key);
        });
    }

    function snapshotFingerprints() {
        Object.keys(CHARTS).forEach(function (key) {
            var def = CHARTS[key];
            if (def.api) state.fp[key] = JSON.stringify(state.data[def.api] || []);
        });
    }

    /* ---------- Live status / clock / polling ---------- */
    function setLiveStatus(mode, serverTime) {
        var pill = document.getElementById('livePill');
        var status = document.getElementById('liveStatus');
        var updated = document.getElementById('liveUpdated');
        var refresh = document.getElementById('dashboardRefresh');
        if (refresh) refresh.classList.toggle('is-spinning', mode === 'updating');

        if (mode === 'live') {
            if (pill) pill.style.display = 'inline-flex';
            if (status) status.style.display = 'none';
            if (updated) updated.textContent = serverTime || new Date().toLocaleTimeString('en-US');
            return;
        }
        if (pill) pill.style.display = 'none';
        if (status) {
            status.style.display = 'inline-flex';
            status.classList.toggle('is-error', mode === 'error');
            status.classList.toggle('is-updating', mode === 'updating');
            status.textContent = mode === 'error' ? 'انقطع الاتصال' : 'جارٍ التحديث';
        }
    }

    function updateLiveClock() {
        var clock = document.getElementById('liveClock');
        if (!clock) return;
        var icon = clock.querySelector('svg');
        clock.textContent = '';
        if (icon) clock.appendChild(icon);
        clock.appendChild(document.createTextNode(' ' + new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true })));
    }

    function schedulePoll(delay) {
        if (state.pollTimer) window.clearTimeout(state.pollTimer);
        if (document.hidden) return;
        state.pollTimer = window.setTimeout(pollDashboard, delay);
    }

    function pollDashboard() {
        if (document.hidden || state.isPolling) return;
        state.isPolling = true;
        setLiveStatus('updating');

        fetch(liveStatsUrl, {
            method: 'GET', credentials: 'same-origin', cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (response.status === 401 || response.status === 419) {
                window.location.reload();
                throw new Error('Session expired');
            }
            if (!response.ok) throw new Error('Stats request failed: ' + response.status);
            return response.json();
        }).then(function (data) {
            applyLiveKpis(data.kpis || {});
            updateLiveCharts(data);
            setLiveStatus('live', data.server_time);
            state.backoff = state.pollInterval;
            schedulePoll(state.pollInterval);
        }).catch(function () {
            setLiveStatus('error');
            state.backoff = Math.min(Math.max(state.pollInterval, state.backoff * 2), state.maxBackoff);
            schedulePoll(state.backoff);
        }).then(function () {
            state.isPolling = false;
        });
    }

    /* ---------- Theme ---------- */
    function applyTheme(theme, skipRender) {
        var dark = theme === 'dark';
        document.body.classList.toggle('dashboard-dark', dark);
        document.body.classList.toggle('app-theme-dark', dark);

        var button = document.getElementById('dashboardThemeToggle');
        if (button) {
            var icon = button.querySelector('.theme-icon use');
            if (icon) icon.setAttribute('href', dark ? '#icon-sun' : '#icon-moon');
            button.setAttribute('aria-pressed', dark ? 'true' : 'false');
            button.setAttribute('title', dark ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الليلي');
        }

        try {
            localStorage.setItem(state.themeKey, dark ? 'dark' : 'light');
            localStorage.setItem('theme', dark ? 'dark' : 'light');
        } catch (e) {}

        /* Charts bake colors at render time → re-render only what's already drawn */
        if (!skipRender && window.ApexCharts) setTimeout(rerenderVisibleCharts, 80);
    }

    function initTheme() {
        var saved = null;
        try { saved = localStorage.getItem(state.themeKey); } catch (e) {}
        var systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        applyTheme(saved || (systemDark ? 'dark' : 'light'), true);
    }

    /* ---------- ApexCharts loader (local first, CDN fallback) ---------- */
    function loadScript(src, onLoad, onError) {
        var existing = document.querySelector('script[data-dashboard-apex="' + src + '"]');
        if (existing) {
            if (window.ApexCharts) onLoad();
            else existing.addEventListener('load', onLoad, { once: true });
            return;
        }
        var script = document.createElement('script');
        script.src = src;
        script.async = true;
        script.setAttribute('data-dashboard-apex', src);
        script.onload = onLoad;
        script.onerror = onError;
        document.head.appendChild(script);
    }

    function ensureApexCharts() {
        if (window.ApexCharts) { initDashboardCharts(); return; }

        var cdn = 'https://cdn.jsdelivr.net/npm/apexcharts@3.45.1/dist/apexcharts.min.js';
        var local = "{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}";

        function tryCdn() {
            loadScript(cdn, function () {
                if (window.ApexCharts) initDashboardCharts();
                else showAllChartsError();
            }, showAllChartsError);
        }

        loadScript(local, function () {
            if (window.ApexCharts) initDashboardCharts();
            else tryCdn();
        }, tryCdn);
    }

    /* ---------- Boot ---------- */
    document.addEventListener('DOMContentLoaded', function () {
        initializeKpis();
        snapshotFingerprints();
        updateLiveClock();
        window.setInterval(updateLiveClock, 30000);
        initTheme();

        var toggle = document.getElementById('dashboardThemeToggle');
        if (toggle) toggle.addEventListener('click', function () { applyTheme(themeName() === 'dark' ? 'light' : 'dark'); });

        var refresh = document.getElementById('dashboardRefresh');
        if (refresh) refresh.addEventListener('click', function () {
            if (state.pollTimer) window.clearTimeout(state.pollTimer);
            pollDashboard();
        });

        ensureApexCharts();
        /* First poll is delayed so it doesn't interrupt the intro counter animation */
        schedulePoll(2500);

        document.addEventListener('visibilitychange', function () {
            if (state.pollTimer) window.clearTimeout(state.pollTimer);
            if (!document.hidden) pollDashboard();
        });
    });
})();
</script>
@endsection
