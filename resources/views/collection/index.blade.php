@extends('layout.master')
@section('title', 'المكلفون والدفاتر')
@section('page_title', 'المكلفون والدفاتر')
@section('sub_title', 'البحث والتحصيل')
@section('content')
<main class="container-fluid collection-page" dir="rtl">
    <header class="collection-hero d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <span class="collection-eyebrow">نظام الجباية</span>
            <h1>المكلفون والدفاتر</h1>
            <p>اعثر على المكلف بسرعة، وراجع رصيده، ثم افتح دفتره لمتابعة التحصيل.</p>
        </div>
        <div class="collection-hero-actions">
            <a href="{{ route('collection.dashboard') }}" class="btn btn-outline-light"><i class="fas fa-chart-line ml-1"></i> لوحة الجباية</a>
            @can('collection.view_reports')<a href="{{ route('collection.reports') }}" class="btn btn-light"><i class="fas fa-file-chart-column ml-1"></i> التقارير</a>@endcan
        </div>
    </header>

    <section class="row mb-2" aria-label="ملخص الجباية">
        @foreach([
            ['المكلفون المسجلون', $stats['mokalafs'], 'fa-users', 'count', 'من جدول المكلفين'],
            ['تحصيل اليوم', $stats['today'], 'fa-coins', 'money', 'السندات المعتمدة اليوم'],
            ['صافي الذمم', $stats['receivables'], 'fa-file-invoice-dollar', 'money', 'الاستحقاقات بعد المقبوض والخصم'],
            ['بانتظار الاعتماد', $stats['pending'], 'fa-hourglass-half', 'count', 'سندات الخصم المعلقة'],
        ] as [$label,$value,$icon,$format,$note])
            <div class="col-6 col-xl-3 mb-3">
                <article class="collection-kpi collection-directory-kpi">
                    <span class="collection-kpi-icon"><i class="fas {{ $icon }}"></i></span>
                    <span class="kpi-label">{{ $label }}</span>
                    <strong class="kpi-value">{{ $format==='money' ? number_format((float)$value,2).' ₪' : number_format((int)$value) }}</strong>
                    <span class="kpi-note">{{ $note }}</span>
                </article>
            </div>
        @endforeach
    </section>

    <section class="collection-panel collection-directory-panel">
        <div class="collection-panel-head flex-wrap">
            <div>
                <h3>دليل المكلفين</h3>
                <small id="directory-summary">{{ number_format($mokalafs->total()) }} نتيجة · صفحة {{ $mokalafs->currentPage() }} من {{ max(1,$mokalafs->lastPage()) }}</small>
            </div>
            @can('collection.charge')
                <a class="btn btn-success" href="{{ route('mokalafs.create') }}"><i class="fas fa-user-plus ml-1"></i> إضافة مكلف</a>
            @endcan
        </div>

        <div class="collection-panel-body">
            <form method="GET" action="{{ route('collection.index') }}" class="collection-directory-filters">
                <label class="collection-search-box" for="mokalaf-search">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <input id="mokalaf-search" class="form-control" name="search" value="{{ request('search') }}" placeholder="ابحث بالاسم، رقم المكلف، الهوية، الملف أو الخدمة" autocomplete="off">
                    <button type="button" id="clear-directory-search" class="collection-search-clear {{ request('search')?'':'d-none' }}" aria-label="مسح البحث" title="مسح البحث"><i class="fas fa-xmark"></i></button>
                </label>
                <label class="collection-filter-control"><span>ترتيب حسب</span><select class="custom-select" name="sort"><option value="newest" @selected(request('sort','newest')==='newest')>الأحدث إضافة</option><option value="oldest" @selected(request('sort')==='oldest')>الأقدم إضافة</option><option value="name" @selected(request('sort')==='name')>الاسم أبجدياً</option></select></label>
                <label class="collection-filter-control collection-per-page"><span>عدد النتائج</span><select class="custom-select" name="per_page"><option value="25" @selected((int)request('per_page',25)===25)>25</option><option value="50" @selected((int)request('per_page',25)===50)>50</option><option value="100" @selected((int)request('per_page',25)===100)>100</option></select></label>
                <button class="btn btn-primary collection-search-submit"><i class="fas fa-search ml-1"></i> بحث</button>
            </form>
            <div id="directory-active-filter" class="collection-active-filter {{ request('search')?'':'d-none' }}"><i class="fas fa-circle-info ml-1"></i> نتائج البحث عن: <strong id="directory-search-term">{{ request('search') }}</strong></div>
            <div id="directory-status" class="collection-live-status" role="status" aria-live="polite"></div>
        </div>

        <div id="directory-results" aria-busy="false">@include('collection.partials.directory-results', ['mokalafs' => $mokalafs])</div>
    </section>
</main>
@endsection
@push('js')
<script>
(() => {
    const form = document.querySelector('.collection-directory-filters');
    const results = document.getElementById('directory-results');
    const search = document.getElementById('mokalaf-search');
    if (!form || !results || !search) return;

    const summary = document.getElementById('directory-summary');
    const activeFilter = document.getElementById('directory-active-filter');
    const searchTerm = document.getElementById('directory-search-term');
    const clearButton = document.getElementById('clear-directory-search');
    const status = document.getElementById('directory-status');
    let timer;
    let controller;

    const syncFormFromUrl = url => {
        const params = new URL(url, window.location.origin).searchParams;
        search.value = params.get('search') || '';
        form.elements.sort.value = params.get('sort') || 'newest';
        form.elements.per_page.value = params.get('per_page') || '25';
    };

    const updateUrl = url => window.history.replaceState({}, '', url);

    const loadResults = async (url = null) => {
        clearTimeout(timer);
        controller?.abort();
        const requestController = new AbortController();
        controller = requestController;
        const target = url || (() => {
            const params = new URLSearchParams(new FormData(form));
            params.delete('page');
            return `${form.action}?${params.toString()}`;
        })();

        results.setAttribute('aria-busy', 'true');
        results.classList.add('is-loading');
        status.textContent = 'جارٍ تحديث النتائج…';
        try {
            const response = await fetch(target, {
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                signal: requestController.signal
            });
            if (!response.ok) throw new Error('تعذر تحديث النتائج');
            const data = await response.json();
            results.innerHTML = data.html;
            summary.textContent = `${Number(data.total).toLocaleString('ar')} نتيجة · صفحة ${data.currentPage} من ${data.lastPage}`;
            searchTerm.textContent = search.value;
            activeFilter.classList.toggle('d-none', !search.value.trim());
            clearButton.classList.toggle('d-none', !search.value);
            updateUrl(target);
            status.textContent = `تم تحديث النتائج: ${Number(data.total).toLocaleString('ar')} مكلف`;
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'تعذر تحديث النتائج. تحقق من الاتصال ثم أعد المحاولة.';
        } finally {
            if (!requestController.signal.aborted && controller === requestController) {
                results.setAttribute('aria-busy', 'false');
                results.classList.remove('is-loading');
            }
        }
    };

    form.addEventListener('submit', event => { event.preventDefault(); loadResults(); });
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => loadResults(), 280); });
    form.elements.sort.addEventListener('change', () => loadResults());
    form.elements.per_page.addEventListener('change', () => loadResults());
    clearButton.addEventListener('click', () => { search.value = ''; search.focus(); loadResults(); });

    results.addEventListener('click', event => {
        const link = event.target.closest('.pagination a');
        if (!link) return;
        event.preventDefault();
        syncFormFromUrl(link.href);
        loadResults(link.href);
    });

    window.addEventListener('popstate', () => { syncFormFromUrl(window.location.href); loadResults(window.location.href); });
})();
</script>
@endpush
