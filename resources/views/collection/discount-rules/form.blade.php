@extends('layout.master')
@section('title',$rule->exists?'تعديل قاعدة الخصم':'إضافة قاعدة خصم')
@section('page_title',$rule->exists?'تعديل قاعدة الخصم':'إضافة قاعدة خصم')
@section('sub_title','قواعد الخصم')
@section('content')
<main class="container collection-page" dir="rtl">
    <header class="collection-hero d-flex justify-content-between align-items-center flex-wrap"><div><h1>{{ $rule->exists?'تعديل قاعدة الخصم':'إضافة قاعدة خصم' }}</h1><p>حدد نطاق الخدمة وقيمة الخصم وشروط اعتماده.</p></div><a href="{{ route('collection.discount-rules.index') }}" class="btn btn-outline-light"><i class="fas fa-arrow-right ml-1"></i> العودة للقواعد</a></header>
    @if($errors->any())<div class="alert alert-danger"><strong>يرجى مراجعة الحقول التالية:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $rule->exists?route('collection.discount-rules.update',$rule):route('collection.discount-rules.store') }}">
        @csrf @if($rule->exists)@method('PUT')@endif
        <section class="collection-panel mb-3"><div class="collection-panel-head"><div><h3>بيانات القاعدة</h3><small>الاسم ونطاق التطبيق</small></div></div><div class="collection-panel-body"><div class="form-row">
            <div class="form-group col-lg-6"><label for="rule-name">اسم القاعدة</label><input id="rule-name" required name="name" class="form-control" value="{{ old('name',$rule->name) }}" placeholder="مثال: خصم السداد الكامل"></div>
            <div class="form-group col-lg-3"><label for="rule-service">الخدمة</label><select id="rule-service" name="service_type" class="custom-select"><option value="">كل الخدمات</option>@foreach(config('collection.services') as $key=>$label)<option value="{{ $key }}" @selected(old('service_type',$rule->service_type)===$key)>{{ $label }}</option>@endforeach</select></div>
            <div class="form-group col-lg-3"><label for="rule-min">الحد الأدنى للرصيد</label><div class="input-group"><input id="rule-min" type="number" min="0" step="0.01" name="min_amount" value="{{ old('min_amount',$rule->min_amount??0) }}" class="form-control"><div class="input-group-append"><span class="input-group-text">₪</span></div></div></div>
        </div></div></section>
        <section class="collection-panel mb-3"><div class="collection-panel-head"><div><h3>قيمة الخصم وشروطه</h3><small>حدد طريقة الحساب والرصيد المستهدف</small></div></div><div class="collection-panel-body"><div class="form-row">
            <div class="form-group col-md-3"><label for="rule-type">نوع الخصم</label><select id="rule-type" name="type" class="custom-select"><option value="percent" @selected(old('type',$rule->type??'percent')==='percent')>نسبة مئوية</option><option value="fixed" @selected(old('type',$rule->type)==='fixed')>مبلغ ثابت</option></select></div>
            <div class="form-group col-md-3"><label for="rule-value">قيمة الخصم</label><input id="rule-value" required type="number" min="0.01" step="0.01" name="value" value="{{ old('value',$rule->value) }}" class="form-control"></div>
            <div class="form-group col-md-3"><label for="rule-applies">يطبق على</label><select id="rule-applies" name="applies_to" class="custom-select"><option value="arrears" @selected(old('applies_to',$rule->applies_to??'arrears')==='arrears')>المتأخرات فقط</option><option value="all" @selected(old('applies_to',$rule->applies_to)==='all')>كامل الرصيد</option></select></div>
            <div class="form-group col-md-3"><label for="rule-cap">أقصى نسبة للخصم (اختياري)</label><div class="input-group"><input id="rule-cap" type="number" min="0" max="100" step="0.01" name="max_percent" class="form-control" value="{{ old('max_percent',$rule->max_percent) }}"><div class="input-group-append"><span class="input-group-text">٪</span></div></div></div>
        </div><div class="form-row mt-2">
            <div class="form-group col-md-6"><label for="rule-from">سارية من</label><input id="rule-from" type="date" name="valid_from" class="form-control" value="{{ old('valid_from',$rule->valid_from?->format('Y-m-d')) }}"></div>
            <div class="form-group col-md-6"><label for="rule-to">سارية حتى</label><input id="rule-to" type="date" name="valid_to" class="form-control" value="{{ old('valid_to',$rule->valid_to?->format('Y-m-d')) }}"></div>
        </div></div></section>
        <section class="collection-panel mb-3"><div class="collection-panel-head"><div><h3>الاعتماد والتفعيل</h3><small>الضوابط التي تطبق على السند</small></div></div><div class="collection-panel-body"><div class="row">
            @foreach([['requires_full_payment','يتطلب سداد رصيد الخدمة كاملاً','لا يقترح الخصم عند الدفع الجزئي',$rule->requires_full_payment],['requires_approval','يتطلب اعتماداً','يبقى السند معلقاً حتى موافقة المخول',$rule->requires_approval],['is_active','القاعدة مفعلة','تدخل ضمن القواعد المستخدمة للتحصيل',$rule->exists?$rule->is_active:true]] as [$key,$label,$hint,$checked])
                <div class="col-lg-4 mb-2"><label class="d-flex align-items-start p-3 border rounded" for="{{ $key }}"><input id="{{ $key }}" class="mt-1 ml-2" type="checkbox" name="{{ $key }}" value="1" @checked(old($key,$checked))><span><strong>{{ $label }}</strong><small class="d-block text-muted mt-1">{{ $hint }}</small></span></label></div>
            @endforeach
        </div><div class="d-flex justify-content-end flex-wrap" style="gap:8px"><a href="{{ route('collection.discount-rules.index') }}" class="btn btn-light">إلغاء</a><button class="btn btn-success px-4"><i class="fas fa-floppy-disk ml-1"></i> حفظ القاعدة</button></div></div></section>
    </form>
</main>
@endsection
