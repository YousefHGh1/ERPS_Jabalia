@extends('layout.master')
@section('title','قواعد الخصم')
@section('page_title','قواعد الخصم')
@section('sub_title','إدارة الخصومات الآلية')
@section('content')
<main class="container-fluid collection-page" dir="rtl">
    <header class="collection-hero d-flex justify-content-between align-items-center flex-wrap"><div><h1>قواعد الخصم</h1><p>إدارة القواعد التي يقترحها النظام عند تحصيل الخدمات.</p></div><div class="collection-hero-actions"><a href="{{ route('collection.dashboard') }}" class="btn btn-outline-light">لوحة الجباية</a><a href="{{ route('collection.discount-rules.create') }}" class="btn btn-light"><i class="fas fa-plus ml-1"></i> قاعدة خصم جديدة</a></div></header>
    <article class="collection-panel"><div class="collection-panel-head"><div><h3>القواعد المسجلة</h3><small>{{ number_format($rules->total()) }} قاعدة</small></div></div>
        <div class="table-responsive"><table class="table collection-table"><thead><tr><th>اسم القاعدة</th><th>الخدمة</th><th>الخصم</th><th>شروط التطبيق</th><th>فترة الصلاحية</th><th>الحالة</th><th>الإجراءات</th></tr></thead><tbody>
            @forelse($rules as $rule)<tr><td class="collection-name">{{ $rule->name }}</td><td>{{ $rule->service_type?config('collection.services.'.$rule->service_type):'كل الخدمات' }}</td><td><strong>{{ $rule->type==='percent'?number_format($rule->value,2).'٪':number_format($rule->value,2).' ₪' }}</strong><div class="collection-subtext">{{ $rule->applies_to==='arrears'?'على المتأخرات':'على كامل الرصيد' }} · حد أدنى {{ number_format($rule->min_amount,2) }}</div></td><td>@if($rule->requires_full_payment)<span class="badge badge-info">سداد كامل</span>@endif @if($rule->requires_approval)<span class="badge badge-warning">يتطلب اعتماد</span>@endif @if(!$rule->requires_full_payment&&!$rule->requires_approval)<span class="collection-subtext">لا توجد شروط إضافية</span>@endif</td><td>{{ $rule->valid_from?->format('Y-m-d')??'—' }}<div class="collection-subtext">إلى {{ $rule->valid_to?->format('Y-m-d')??'مفتوح' }}</div></td><td><span class="collection-status {{ $rule->is_active?'collection-status--posted':'collection-status--cancelled' }}"><i class="fas {{ $rule->is_active?'fa-circle-check':'fa-circle-pause' }}"></i>{{ $rule->is_active?'مفعلة':'معطلة' }}</span></td><td><div class="d-flex" style="gap:6px"><a class="btn btn-sm btn-outline-primary" href="{{ route('collection.discount-rules.edit',$rule) }}">تعديل</a><form method="POST" action="{{ route('collection.discount-rules.toggle',$rule) }}">@csrf<button class="btn btn-sm btn-light">{{ $rule->is_active?'تعطيل':'تفعيل' }}</button></form></div></td></tr>
            @empty<tr><td colspan="7"><div class="collection-empty"><i class="fas fa-percent"></i>لم تُضف قواعد خصم بعد. أضف قاعدة لتفعيل الخصم الآلي.</div></td></tr>@endforelse
        </tbody></table></div>@if($rules->hasPages())<div class="p-3 border-top">{{ $rules->links() }}</div>@endif
    </article>
</main>
@endsection
