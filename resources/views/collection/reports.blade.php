@extends('layout.master')
@section('title','تقارير الجباية')
@section('page_title','تقارير الجباية')
@section('sub_title','تحليل السندات المعتمدة')
@section('content')
<main class="container-fluid collection-page" dir="rtl">
    <header class="collection-hero d-flex justify-content-between align-items-center flex-wrap">
        <div><h1>تقارير الجباية</h1><p>راجع المقبوضات والخصومات حسب الفترة والخدمة وطريقة الدفع.</p></div>
        <a class="btn btn-light" href="{{ route('collection.dashboard') }}"><i class="fas fa-chart-line ml-1"></i> لوحة الجباية</a>
    </header>

    <form method="GET" action="{{ route('collection.reports') }}" class="collection-filterbar mb-3">
        <div class="collection-filter-grid">
            <div><label for="report-from">من تاريخ</label><input id="report-from" type="date" name="from" class="form-control" value="{{ $filters['from'] }}"></div>
            <div><label for="report-to">إلى تاريخ</label><input id="report-to" type="date" name="to" class="form-control" value="{{ $filters['to'] }}"></div>
            <div><label for="report-method">طريقة الدفع</label><select id="report-method" name="method" class="custom-select"><option value="">كل الطرق</option>@foreach(config('collection.methods') as $key=>$label)<option value="{{ $key }}" @selected($filters['method']===$key)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="report-service">الخدمة</label><select id="report-service" name="service" class="custom-select"><option value="">كل الخدمات</option>@foreach(config('collection.services') as $key=>$label)<option value="{{ $key }}" @selected($filters['service']===$key)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="report-search">بحث في السند أو المكلف</label><input id="report-search" name="search" class="form-control" value="{{ $filters['search'] }}" placeholder="رقم سند، اسم، هوية أو رقم مكلف"></div>
            <div class="d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="fas fa-filter ml-1"></i> تطبيق</button><a class="btn btn-light" href="{{ route('collection.reports') }}" title="مسح الفلاتر"><i class="fas fa-rotate-right"></i></a></div>
        </div>
        <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap">
            <small class="collection-subtext">تظهر السندات المعتمدة فقط · {{ $filters['from'] }} — {{ $filters['to'] }}</small>
            <a class="btn btn-sm btn-outline-success mt-2 mt-md-0" href="{{ route('collection.reports.export', request()->query()) }}"><i class="fas fa-file-excel ml-1"></i> تصدير Excel بالتصفية الحالية</a>
        </div>
    </form>

    <section class="row mb-3">
        @foreach([['عدد السندات',$totals['count'],'fa-receipt'],['المقبوض النقدي',$totals['cash'],'fa-money-bill-wave'],['إجمالي الخصومات',$totals['discount'],'fa-percent']] as [$label,$value,$icon])
            <div class="col-md-4 mb-3"><article class="collection-kpi"><i class="fas {{ $icon }} kpi-mark"></i><span class="kpi-label">{{ $label }}</span><strong class="kpi-value">{{ $label==='عدد السندات'?number_format($value):number_format($value,2).' ₪' }}</strong><span class="kpi-note">ضمن النتائج المطابقة للفلاتر</span></article></div>
        @endforeach
    </section>

    <section class="row mb-3">
        <div class="col-lg-6 mb-3"><article class="collection-panel"><div class="collection-panel-head"><div><h3>ملخص حسب الخدمة</h3><small>توزيع مبالغ البنود المطابقة للتصفية</small></div></div><div class="table-responsive"><table class="table collection-table"><thead><tr><th>الخدمة</th><th>عدد السندات</th><th>المقبوض النقدي</th><th>الخصم</th></tr></thead><tbody>@forelse($services as $row)<tr><td class="collection-name">{{ config('collection.services.'.$row->service_type) }}</td><td>{{ number_format($row->payments) }}</td><td class="collection-amount">{{ number_format($row->cash,2) }}</td><td>{{ number_format($row->discount,2) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted p-4">لا توجد بيانات خدمات لهذه التصفية.</td></tr>@endforelse</tbody></table></div></article></div>
        <div class="col-lg-6 mb-3"><article class="collection-panel"><div class="collection-panel-head"><div><h3>ملخص حسب طريقة الدفع</h3><small>عدد السندات والمبالغ المقبوضة</small></div></div><div class="table-responsive"><table class="table collection-table"><thead><tr><th>الطريقة</th><th>عدد السندات</th><th>المقبوض النقدي</th><th>الخصم</th></tr></thead><tbody>@forelse($methods as $row)<tr><td class="collection-name">{{ config('collection.methods.'.$row->method) }}</td><td>{{ number_format($row->payments) }}</td><td class="collection-amount">{{ number_format($row->cash,2) }}</td><td>{{ number_format($row->discount,2) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted p-4">لا توجد بيانات دفع لهذه التصفية.</td></tr>@endforelse</tbody></table></div></article></div>
    </section>

    <article class="collection-panel">
        <div class="collection-panel-head"><div><h3>تفاصيل السندات</h3><small>عدد النتائج في هذه الصفحة: {{ $payments->count() }}</small></div></div>
        <div class="table-responsive"><table class="table collection-table"><thead><tr><th>التاريخ</th><th>رقم السند</th><th>المكلف</th><th>طريقة الدفع</th><th>المبلغ النقدي</th><th>الخصم</th><th></th></tr></thead><tbody>
            @forelse($payments as $payment)@php($visibleItems=$filters['service']?$payment->items->where('service_type',$filters['service']):$payment->items)<tr><td>{{ $payment->paid_at?->format('Y-m-d H:i') }}</td><td class="font-weight-bold">{{ $payment->receipt_no }}</td><td><span class="collection-name">{{ $payment->mokalaf?->name ?? 'مكلف محذوف' }}</span><div class="collection-subtext">رقم المكلف {{ $payment->mokalaf_id }}</div></td><td>{{ config('collection.methods.'.$payment->method) }}</td><td class="collection-amount">{{ number_format($filters['service']?$visibleItems->sum('amount'):$payment->total,2) }} ₪</td><td>{{ number_format($filters['service']?$visibleItems->sum('discount'):$payment->discount_total,2) }} ₪</td><td><a class="btn btn-sm btn-light" href="{{ route('collection.receipt',$payment) }}">السند</a></td></tr>
            @empty<tr><td colspan="7"><div class="collection-empty"><i class="fas fa-magnifying-glass-chart"></i>لا توجد سندات مطابقة. جرّب تغيير الفترة أو خيارات البحث.</div></td></tr>@endforelse
        </tbody></table></div>
        @if($payments->hasPages())<div class="p-3 border-top">{{ $payments->links() }}</div>@endif
    </article>
</main>
@endsection
