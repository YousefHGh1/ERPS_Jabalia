@extends('layout.master')

@section('title', 'الاستعلام عن فواتير الجباية')
@section('page_title', 'قلم الجمهور')
@section('sub_title', 'الاستعلام عن فواتير الجباية')

@section('content')
    <div class="container-fluid" dir="rtl">
        @if (session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
        @endif

        <div class="card card-custom gutter-b shadow-sm border-0">
            <div class="card-header border-0 py-4">
                <h3 class="card-title font-weight-bolder text-dark">
                    <i class="fas fa-file-invoice-dollar text-warning mr-2"></i> الاستعلام عن فواتير الجباية
                </h3>
            </div>
            <div class="card-body pt-0">
                <form id="collection-inquiry-form" method="GET" action="{{ route('collection.inquiry') }}" class="row align-items-end">
                    <div class="col-md-3 mb-3">
                        <label class="font-weight-bold text-dark">نوع البحث</label>
                        <select id="collection-inquiry-type" name="search_type" class="form-control form-control-solid">
                            <option value="all" {{ $search_type === 'all' || $search_type === '' ? 'selected' : '' }}>الكل (بحث عام)</option>
                            <option value="name" {{ $search_type === 'name' ? 'selected' : '' }}>الاسم</option>
                            <option value="identity" {{ $search_type === 'identity' ? 'selected' : '' }}>رقم الهوية</option>
                            <option value="mobile" {{ $search_type === 'mobile' ? 'selected' : '' }}>رقم الجوال</option>
                            <option value="voucher" {{ $search_type === 'voucher' ? 'selected' : '' }}>رقم السند</option>
                            <option value="agreement" {{ $search_type === 'agreement' ? 'selected' : '' }}>رقم الاشتراك</option>
                        </select>
                    </div>
                    <div class="col-md-7 mb-6">
                        <label class="font-weight-bold text-dark">البحث</label>
                        <input id="collection-inquiry-search" type="text" name="search" value="{{ $search }}" autocomplete="off" aria-controls="collection-inquiry-results"
                            class="form-control form-control-solid"
                            placeholder="أدخل الاسم أو رقم الهوية أو رقم الجوال أو رقم السند أو رقم الاشتراك">
                        <span class="form-text text-muted">
                            <i class="fas fa-info-circle mr-1"></i>
                            البحث بالاسم لا يتأثر باختلاف الحروف (أ/إ/آ = ا، ة = ه، ى = ي) .
                        </span>
                    </div>
                    <div class="col-md-2 mb-3 text-left">
                        <button type="submit" class="btn btn-primary font-weight-bolder">
                            <i class="fas fa-search"></i> استعلام
                        </button>
                        <a id="collection-inquiry-print" data-base-url="{{ route('collection.inquiry.print') }}" href="{{ route('collection.inquiry.print', ['search' => $search, 'search_type' => $search_type]) }}" target="_blank"
                            class="btn btn-light-success font-weight-bolder mr-2 {{ $search === '' ? 'd-none' : '' }}" aria-label="طباعة نتائج الاستعلام">
                            <i class="fas fa-print"></i> طباعة
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div id="collection-inquiry-loading" class="text-center text-muted py-4 d-none" role="status" aria-live="polite">
            <span class="spinner-border spinner-border-sm ml-2" aria-hidden="true"></span> جارٍ البحث عن الفواتير...
        </div>
        <div id="collection-inquiry-results" aria-live="polite" aria-busy="false">
            @if ($search !== '')
                @include('mokalafs.partials.jebaya_inquiry_results', compact('search', 'invoices', 'totals'))
            @else
                <div class="alert alert-light-info border-0 mb-0">
                    <i class="fas fa-keyboard ml-2"></i> ابدأ الكتابة لعرض نتائج الاستعلام مباشرة.
                </div>
            @endif
        </div>
    </div>
@endsection

@push('css')
    <style>
        #collection-inquiry-results.is-loading { opacity: .55; pointer-events: none; }
        #collection-inquiry-loading { min-height: 3rem; }
    </style>
@endpush

@section('scripts')
    <script>
        $(function () {
            var $form = $('#collection-inquiry-form');
            var $search = $('#collection-inquiry-search');
            var $type = $('#collection-inquiry-type');
            var $results = $('#collection-inquiry-results');
            var $loading = $('#collection-inquiry-loading');
            var $print = $('#collection-inquiry-print');
            var debounceTimer = null;
            var activeRequest = null;

            function makeUrl(search, type, page) {
                var url = new URL($form.attr('action'), window.location.href);
                if (search) url.searchParams.set('search', search);
                if (type) url.searchParams.set('search_type', type);
                if (page) url.searchParams.set('page', page);
                return url;
            }

            function syncLinks(search, type, page, updateHistory) {
                var url = makeUrl(search, type, page);
                var printUrl = new URL($print.data('base-url'), window.location.href);
                if (search) {
                    printUrl.searchParams.set('search', search);
                    printUrl.searchParams.set('search_type', type);
                    $print.attr('href', printUrl.toString()).removeClass('d-none');
                } else {
                    $print.addClass('d-none');
                }
                if (updateHistory) window.history.replaceState({}, '', url.toString());
            }

            function clearResults(message, updateHistory) {
                if (activeRequest) activeRequest.abort();
                activeRequest = null;
                $results.html('<div class="alert alert-light-info border-0 mb-0"><i class="fas fa-keyboard ml-2"></i>' + message + '</div>');
                $results.attr('aria-busy', 'false').removeClass('is-loading');
                $loading.addClass('d-none');
                syncLinks('', $type.val(), null, updateHistory !== false);
            }

            function loadResults(rawSearch, options) {
                options = options || {};
                var search = $.trim(rawSearch || '');
                var type = $type.val() || 'all';

                if (!search) {
                    clearResults('ابدأ الكتابة لعرض نتائج الاستعلام مباشرة.');
                    return;
                }
                if (search.length < 2) {
                    if (activeRequest) activeRequest.abort();
                    $results.html('<div class="alert alert-light-info border-0 mb-0">اكتب حرفين على الأقل لبدء البحث.</div>');
                    $results.attr('aria-busy', 'false').removeClass('is-loading');
                    $loading.addClass('d-none');
                    syncLinks(search, type, null, options.updateHistory !== false);
                    return;
                }

                var requestUrl = options.url ? new URL(options.url, window.location.href) : makeUrl(search, type, options.page);
                if (options.url) {
                    requestUrl.searchParams.set('search', search);
                    requestUrl.searchParams.set('search_type', type);
                }
                if (activeRequest) activeRequest.abort();
                $results.addClass('is-loading').attr('aria-busy', 'true');
                $loading.removeClass('d-none');
                syncLinks(search, type, requestUrl.searchParams.get('page'), options.updateHistory !== false);

                var request = $.ajax({
                    url: requestUrl.toString(),
                    method: 'GET',
                    dataType: 'html',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                });
                activeRequest = request;
                request.done(function (html) {
                    $results.html(html).removeClass('is-loading').attr('aria-busy', 'false');
                }).fail(function (xhr, status) {
                    if (status === 'abort') return;
                    $results.html('<div class="alert alert-danger mb-0">تعذر تحميل النتائج. حاول مرة أخرى.</div>').removeClass('is-loading').attr('aria-busy', 'false');
                }).always(function () {
                    if (activeRequest === request) $loading.addClass('d-none');
                });
            }

            $form.on('submit', function (event) {
                event.preventDefault();
                clearTimeout(debounceTimer);
                loadResults($search.val());
            });

            $search.on('input', function () {
                var value = this.value;
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () { loadResults(value); }, 350);
            });

            $type.on('change', function () {
                clearTimeout(debounceTimer);
                loadResults($search.val());
            });

            $(document).on('click', '#collection-inquiry-results .pagination a', function (event) {
                event.preventDefault();
                loadResults($search.val(), { url: $(this).attr('href') });
            });

            window.addEventListener('popstate', function () {
                var url = new URL(window.location.href);
                $search.val(url.searchParams.get('search') || '');
                $type.val(url.searchParams.get('search_type') || 'all');
                if ($search.val()) loadResults($search.val(), { url: url.toString(), updateHistory: false });
                else clearResults('ابدأ الكتابة لعرض نتائج الاستعلام مباشرة.', false);
            });
        });
    </script>
@endsection
