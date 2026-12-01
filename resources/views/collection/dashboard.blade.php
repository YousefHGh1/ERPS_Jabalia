@extends('layout.master')
@section('title', 'لوحة تحكم الجباية')
@section('page_title', 'لوحة تحكم الجباية')
@section('sub_title', 'مؤشرات التحصيل')
@section('content')
<main class="container-fluid collection-page" dir="rtl">
    <header class="collection-hero collection-dashboard-hero d-flex justify-content-between align-items-center flex-wrap">
        <div class="collection-dashboard-heading"><span class="collection-dashboard-eyebrow"><i class="fas fa-chart-pie ml-1"></i>المؤشرات المالية</span><h1>لوحة تحكم الجباية</h1><p>نظرة سريعة على حركة الأموال والاستحقاقات · {{ now()->translatedFormat('l، d F Y') }}</p></div>
        <div class="collection-hero-actions">
            <a href="{{ route('collection.index') }}" class="btn btn-light"><i class="fas fa-users ml-1"></i> المكلفون والدفاتر</a>
            @can('collection.view_reports')<a href="{{ route('collection.reports') }}" class="btn btn-outline-light">التقارير <i class="fas fa-arrow-left mr-1"></i></a>@endcan
        </div>
    </header>

    <section class="row mb-3" aria-label="مؤشرات الجباية">
        @foreach([
            ['تحصيل اليوم', $stats['today'], 'عدد السندات: '.$stats['today_count'], 'fa-coins','today'],
            ['تحصيل الشهر', $stats['month'], 'خصومات الشهر: '.number_format($stats['month_discount'],2).' ₪', 'fa-calendar-check','month'],
            ['الذمم المتبقية', max(0,$stats['receivables']), 'صافي الاستحقاقات بعد المقبوض والخصم', 'fa-file-invoice-dollar','receivable'],
            ['المكلفون', $stats['mokalafs'], 'سندات بانتظار المراجعة: '.$stats['pending'], 'fa-user-group','people'],
        ] as [$label,$value,$note,$icon])
            <div class="col-6 col-xl-3 mb-3"><article class="collection-kpi collection-dashboard-kpi collection-dashboard-kpi--{{ $loop->index }}"><span class="collection-dashboard-kpi-icon"><i class="fas {{ $icon }}"></i></span><span class="kpi-label">{{ $label }}</span><strong class="kpi-value">{{ $label==='المكلفون' ? number_format($value) : number_format((float)$value,2) }} <small class="text-muted font-size-xs">{{ $label==='المكلفون'?'':'₪' }}</small></strong><span class="kpi-note">{{ $note }}</span></article></div>
        @endforeach
    </section>

    <section class="row mb-3">
        <div class="col-xl-8 mb-3"><article class="collection-panel collection-dashboard-panel collection-dashboard-trend">
            <div class="collection-panel-head"><div class="collection-dashboard-panel-title"><span class="collection-dashboard-panel-icon collection-dashboard-panel-icon--teal"><i class="fas fa-chart-area"></i></span><div><h3>حركة التحصيل اليومية</h3><small>مجموع المقبوض المعتمد خلال آخر 14 يوماً</small></div></div><span class="collection-status collection-status--posted"><i class="fas fa-circle"></i> بيانات معتمدة</span></div>
            <div class="collection-panel-body"><div id="collection-trend-chart" class="collection-chart" role="img" aria-label="رسم بياني لحركة التحصيل اليومية"></div><div id="collection-trend-empty" class="collection-empty d-none"><i class="fas fa-chart-line"></i>لا توجد حركة تحصيل خلال الفترة المحددة.</div></div>
        </article></div>
        <div class="col-xl-4 mb-3"><article class="collection-panel collection-dashboard-panel">
            <div class="collection-panel-head"><div class="collection-dashboard-panel-title"><span class="collection-dashboard-panel-icon collection-dashboard-panel-icon--blue"><i class="fas fa-wallet"></i></span><div><h3>حسب طريقة الدفع</h3><small>توزيع المقبوض المعتمد</small></div></div></div>
            <div class="collection-panel-body">
                @php($methodTotal = array_sum(array_map('floatval', $methods->toArray())))
                @forelse(config('collection.methods') as $key=>$label)
                    @php($amount = (float)($methods[$key] ?? 0))
                    <div class="collection-service-row collection-dashboard-breakdown-row"><span>{{ $label }}</span><div class="collection-service-track"><div class="collection-service-fill" style="width:{{ $methodTotal > 0 ? min(100, $amount / $methodTotal * 100) : 0 }}%"></div></div><strong class="text-nowrap">{{ number_format($amount,2) }}<small>₪</small><em>{{ $methodTotal > 0 ? number_format($amount / $methodTotal * 100,0) : 0 }}٪</em></strong></div>
                @empty<p class="collection-empty">لا توجد بيانات بعد.</p>@endforelse
                @if($methodTotal <= 0)<p class="collection-subtext mt-3 mb-0">ستظهر بيانات التوزيع بعد تسجيل أول سند معتمد.</p>@endif
            </div>
        </article></div>
    </section>

    <section class="row mb-3">
        <div class="col-lg-5 mb-3"><article class="collection-panel collection-dashboard-panel">
            <div class="collection-panel-head"><div class="collection-dashboard-panel-title"><span class="collection-dashboard-panel-icon collection-dashboard-panel-icon--gold"><i class="fas fa-layer-group"></i></span><div><h3>التحصيل حسب الخدمة</h3><small>توزيع المقبوض النقدي منذ بدء التسجيل</small></div></div></div>
            <div class="collection-panel-body">
                @php($serviceTotal = (float)$services->sum())
                @foreach(config('collection.services') as $key=>$label)
                    @php($amount = (float)($services[$key] ?? 0))
                    <div class="collection-service-row collection-dashboard-breakdown-row"><span>{{ $label }}</span><div class="collection-service-track"><div class="collection-service-fill" style="width:{{ $serviceTotal > 0 ? min(100, $amount / $serviceTotal * 100) : 0 }}%"></div></div><strong class="text-nowrap">{{ number_format($amount,2) }}<small>₪</small><em>{{ $serviceTotal > 0 ? number_format($amount / $serviceTotal * 100,0) : 0 }}٪</em></strong></div>
                @endforeach
                @if($serviceTotal <= 0)<p class="collection-subtext mt-3 mb-0">لا توجد تحصيلات معتمدة لعرضها.</p>@endif
            </div>
        </article></div>
        <div class="col-lg-7 mb-3"><article class="collection-panel collection-dashboard-panel">
            <div class="collection-panel-head"><div class="collection-dashboard-panel-title"><span class="collection-dashboard-panel-icon collection-dashboard-panel-icon--green"><i class="fas fa-receipt"></i></span><div><h3>آخر سندات القبض</h3><small>أحدث الحركات المعتمدة في النظام</small></div></div><a href="{{ route('collection.reports') }}" class="btn btn-sm btn-outline-primary">عرض التقارير</a></div>
            <div class="table-responsive"><table class="table collection-table"><thead><tr><th>رقم السند</th><th>المكلف</th><th>التاريخ</th><th>المقبوض</th><th></th></tr></thead><tbody>
                @forelse($recentPayments as $payment)<tr><td class="font-weight-bold">{{ $payment->receipt_no }}</td><td><span class="collection-name">{{ $payment->mokalaf?->name ?? 'مكلف محذوف' }}</span><div class="collection-subtext">رقم {{ $payment->mokalaf_id }}</div></td><td>{{ $payment->paid_at?->format('Y-m-d') }}</td><td class="collection-amount">{{ number_format($payment->total,2) }}</td><td><a class="btn btn-sm btn-light" href="{{ route('collection.receipt',$payment) }}" aria-label="فتح السند">فتح</a></td></tr>
                @empty<tr><td colspan="5"><div class="collection-empty"><i class="fas fa-receipt"></i>لا توجد سندات معتمدة حتى الآن.</div></td></tr>@endforelse
            </tbody></table></div>
        </article></div>
    </section>

    <section class="collection-dashboard-shortcuts mb-3" aria-label="اختصارات الجباية"><div class="collection-dashboard-shortcuts-heading"><span>إجراءات الجباية</span><small>الوصول السريع للأعمال الشائعة</small></div><div class="collection-quicklinks">
        <a class="collection-quicklink" href="{{ route('collection.index') }}"><i class="fas fa-magnifying-glass"></i> البحث عن مكلف</a>
        @can('collection.approve_discount')<a class="collection-quicklink" href="{{ route('collection.approvals') }}"><i class="fas fa-user-check"></i> مراجعة الاعتمادات <span class="badge badge-warning">{{ $stats['pending'] }}</span></a>@endcan
        @can('collection.manage_discounts')<a class="collection-quicklink" href="{{ route('collection.discount-rules.index') }}"><i class="fas fa-percent"></i> إدارة قواعد الخصم</a>@endcan
        @can('collection.view_reports')<a class="collection-quicklink" href="{{ route('collection.reports') }}"><i class="fas fa-chart-column"></i> تقارير الجباية</a>@endcan
    </div></section>
</main>
@endsection
@push('vendor')<script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>@endpush
@push('js')
<script>
(() => {
    const labels = @json($trendLabels); const values = @json($trendValues);
    const target = document.querySelector('#collection-trend-chart');
    if (!target) return;
    if (!window.ApexCharts || values.every(value => Number(value) === 0)) {
        target.classList.add('d-none'); document.querySelector('#collection-trend-empty')?.classList.remove('d-none'); return;
    }
    const dark = document.body.classList.contains('app-theme-dark');
    new ApexCharts(target, {
        chart:{type:'area',height:285,toolbar:{show:false},fontFamily:'Cairo, sans-serif',zoom:{enabled:false},animations:{enabled:true,speed:650}},
        series:[{name:'المقبوض النقدي',data:values}],
        colors:['#078b82'], stroke:{curve:'smooth',width:3,lineCap:'round'},
        fill:{type:'gradient',gradient:{shadeIntensity:1,opacityFrom:.32,opacityTo:.025,stops:[0,88,100]}},
        markers:{size:0,hover:{size:5, sizeOffset:3}},
        dataLabels:{enabled:false}, grid:{borderColor:dark?'#344452':'#e7eef1',strokeDashArray:4,padding:{left:8,right:12}},
        xaxis:{categories:labels,axisBorder:{show:false},axisTicks:{show:false},labels:{style:{colors:dark?'#bcc9d3':'#738799',fontSize:'11px'}}},
        yaxis:{labels:{formatter:value=>new Intl.NumberFormat('ar',{maximumFractionDigits:0}).format(value),style:{colors:dark?'#bcc9d3':'#738799',fontSize:'11px'}}},
        tooltip:{y:{formatter:value=>new Intl.NumberFormat('ar',{minimumFractionDigits:2}).format(value)+' ₪'}},
        noData:{text:'لا توجد بيانات خلال هذه الفترة'}
    }).render();
})();
</script>
@endpush
