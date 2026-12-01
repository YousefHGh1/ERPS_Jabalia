@extends('layout.master')
@section('title','اعتماد السندات')
@section('page_title','اعتماد السندات')
@section('sub_title','مراجعة الخصومات')
@section('content')
<main class="container-fluid collection-page" dir="rtl">
    <header class="collection-hero d-flex justify-content-between align-items-center flex-wrap">
        <div><h1>اعتماد السندات</h1><p>راجع السندات المعلقة وأسباب الخصم قبل ترحيلها إلى رصيد المكلف.</p></div><a href="{{ route('collection.dashboard') }}" class="btn btn-outline-light">لوحة الجباية</a>
    </header>
    <article class="collection-panel">
        <div class="collection-panel-head"><div><h3>السندات بانتظار المراجعة</h3><small>{{ number_format($payments->total()) }} طلب اعتماد</small></div><span class="collection-status collection-status--pending"><i class="fas fa-clock"></i> إجراء مطلوب</span></div>
        <div class="table-responsive"><table class="table collection-table"><thead><tr><th>السند والتاريخ</th><th>المكلف</th><th>المبالغ</th><th>تفاصيل الخصم</th><th>أُنشئ بواسطة</th><th>الإجراء</th></tr></thead><tbody>
            @forelse($payments as $payment)
                <tr><td><span class="collection-name">{{ $payment->receipt_no }}</span><div class="collection-subtext">{{ $payment->paid_at?->format('Y-m-d H:i') }}</div></td>
                    <td><span class="collection-name">{{ $payment->mokalaf?->name ?? 'مكلف محذوف' }}</span><div class="collection-subtext">رقم المكلف {{ $payment->mokalaf_id }} · {{ $payment->mokalaf?->identity_number ?? 'لا توجد هوية' }}</div></td>
                    <td><div class="collection-amount">نقداً {{ number_format($payment->total,2) }} ₪</div><div class="text-danger">خصم {{ number_format($payment->discount_total,2) }} ₪</div></td>
                    <td>@foreach($payment->items->where('discount','>',0) as $item)<div class="mb-1"><strong>{{ config('collection.services.'.$item->service_type) }}</strong><span> · {{ number_format($item->discount,2) }}</span><div class="collection-subtext">{{ $item->discount_reason ?? $item->discountRule?->name ?? 'خصم' }}</div></div>@endforeach</td>
                    <td>{{ $payment->creator?->name ?? '—' }}</td>
                    <td><div class="d-flex flex-column" style="min-width:135px;gap:6px"><form method="POST" action="{{ route('collection.payments.approve',$payment) }}">@csrf<button class="btn btn-sm btn-success btn-block"><i class="fas fa-check ml-1"></i> اعتماد السند</button></form><form method="POST" action="{{ route('collection.payments.reject',$payment) }}">@csrf<input required name="cancel_reason" minlength="3" placeholder="سبب الرفض" class="form-control form-control-sm mb-1"><button class="btn btn-sm btn-outline-danger btn-block"><i class="fas fa-xmark ml-1"></i> رفض</button></form></div></td>
                </tr>
            @empty<tr><td colspan="6"><div class="collection-empty"><i class="fas fa-circle-check"></i>لا توجد سندات بانتظار الاعتماد.</div></td></tr>@endforelse
        </tbody></table></div>
        @if($payments->hasPages())<div class="p-3 border-top">{{ $payments->links() }}</div>@endif
    </article>
</main>
@endsection
