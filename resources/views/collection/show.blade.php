@extends('layout.master')
@section('title', 'دفتر المكلف')
@section('page_title', 'دفتر المكلف')
@section('sub_title', $mokalaf->name)
@section('content')
<main class="container-fluid collection-page" dir="rtl">
    <header class="collection-hero d-flex justify-content-between align-items-center flex-wrap">
        <div><h1>دفتر المكلف</h1><p>مراجعة الأرصدة وتسجيل الحركات · رقم المكلف {{ $mokalaf->id }}</p></div>
        <div class="collection-hero-actions"><a href="{{ route('collection.index') }}" class="btn btn-outline-light"><i class="fas fa-arrow-right ml-1"></i> العودة للقائمة</a><a href="{{ route('collection.dashboard') }}" class="btn btn-light">لوحة الجباية</a></div>
    </header>

    @php
        $totalDebt = collect($balances)->filter(fn ($balance) => (float) $balance > 0)->sum();
        $totalCredit = abs(collect($balances)->filter(fn ($balance) => (float) $balance < 0)->sum());
        $netBalance = $totalDebt - $totalCredit;
        $balanceMagnitude = $totalDebt + $totalCredit;
        $debtShare = $balanceMagnitude > 0 ? ($totalDebt / $balanceMagnitude) * 100 : 0;
        $creditShare = $balanceMagnitude > 0 ? ($totalCredit / $balanceMagnitude) * 100 : 0;
        $serviceIcons = ['property_tax'=>'fa-house','rats'=>'fa-bug','sewage'=>'fa-water','sanitation'=>'fa-broom','water'=>'fa-droplet','misc'=>'fa-layer-group'];
    @endphp
    <section class="collection-ledger-identity mb-3">
        <div class="collection-avatar"><i class="fas fa-user"></i></div>
        <div class="flex-grow-1 min-width-0">
            <div class="d-flex align-items-center flex-wrap" style="gap:8px"><h2 class="h5 mb-0 font-weight-bold">{{ $mokalaf->name }}</h2><span class="collection-status collection-status--posted">مكلف رقم {{ $mokalaf->id }}</span></div>
            <div class="collection-identity-grid mt-3">
                <span><i class="far fa-id-card ml-1"></i><small>رقم الهوية</small><strong>{{ $mokalaf->identity_number ?: 'غير مسجل' }}</strong></span>
                <span><i class="fas fa-hashtag ml-1"></i><small>رقم الخدمة القديم</small><strong>{{ $mokalaf->collection_old_service_no ?: $mokalaf->license_number ?: 'غير مسجل' }}</strong></span>
                <span><i class="far fa-folder ml-1"></i><small>رقم الملف</small><strong>{{ $mokalaf->collection_file_no ?: 'غير مسجل' }}</strong></span>
                <span><i class="fas fa-phone ml-1"></i><small>رقم الهاتف</small><strong>{{ $mokalaf->mobile ?: 'غير مسجل' }}</strong></span>
            </div>
        </div>
    </section>

    @can('collection.charge')
    <details class="collection-panel mb-3"><summary class="collection-panel-head" style="cursor:pointer"><div><h3>أرقام ملف الجباية</h3><small>تعديل رقم الخدمة القديم ورقم الملف</small></div><i class="fas fa-chevron-down"></i></summary><div class="collection-panel-body"><form method="POST" action="{{ route('collection.identifiers.update',$mokalaf) }}" class="form-row align-items-end">@csrf @method('PUT')<div class="form-group col-md-5 mb-2"><label>رقم الخدمة القديم</label><input class="form-control" name="collection_old_service_no" value="{{ old('collection_old_service_no',$mokalaf->collection_old_service_no) }}"></div><div class="form-group col-md-5 mb-2"><label>رقم الملف</label><input class="form-control" name="collection_file_no" value="{{ old('collection_file_no',$mokalaf->collection_file_no) }}"></div><div class="form-group col-md-2 mb-2"><button class="btn btn-outline-primary btn-block">حفظ الأرقام</button></div></form></div></details>
    @endcan

    <section class="collection-finance-overview mb-4" aria-label="نظرة مالية على حساب المكلف">
        <div class="collection-finance-heading"><div><span class="collection-eyebrow">كشف الحساب</span><h2>الحركة المالية</h2><p>ملخص الاستحقاقات والتحصيل وصافي الرصيد الحالي</p></div><div class="collection-finance-heading-icon"><i class="fas fa-chart-line"></i></div></div>
        <div class="collection-finance-metrics">
            <article class="collection-finance-metric collection-finance-metric--debt"><span class="finance-metric-icon"><i class="fas fa-file-invoice-dollar"></i></span><div><small>الاستحقاقات القائمة</small><strong>{{ number_format($totalDebt,2) }} <span>₪</span></strong><em>مبالغ مستحقة على المكلف</em></div></article>
            <article class="collection-finance-metric collection-finance-metric--paid"><span class="finance-metric-icon"><i class="fas fa-arrow-down"></i></span><div><small>الرصيد الدائن</small><strong>{{ number_format($totalCredit,2) }} <span>₪</span></strong><em>مبالغ مدفوعة مقدماً</em></div></article>
            <article class="collection-finance-metric collection-finance-metric--net"><span class="finance-metric-icon"><i class="fas fa-scale-balanced"></i></span><div><small>{{ $netBalance > 0 ? 'صافي المطلوب' : ($netBalance < 0 ? 'رصيد لصالح المكلف' : 'الحساب متوازن') }}</small><strong>{{ number_format(abs($netBalance),2) }} <span>₪</span></strong><em>{{ $netBalance > 0 ? 'ذمة مستحقة للتحصيل' : ($netBalance < 0 ? 'رصيد دائن' : 'لا يوجد رصيد مستحق') }}</em></div></article>
        </div>
        <div class="collection-flow-summary">
            <div class="collection-flow-title"><strong>توازن الحساب</strong><span>{{ $balanceMagnitude > 0 ? number_format($debtShare,0).'٪ استحقاقات · '.number_format($creditShare,0).'٪ رصيد دائن' : 'لا توجد حركات مالية بعد' }}</span></div>
            <div class="collection-flow-track" role="img" aria-label="الاستحقاقات {{ number_format($debtShare,0) }} بالمئة، والرصيد الدائن {{ number_format($creditShare,0) }} بالمئة"><span class="collection-flow-debt" style="width:{{ $debtShare }}%"></span><span class="collection-flow-credit" style="width:{{ $creditShare }}%"></span></div>
            <div class="collection-flow-legend"><span><i class="flow-dot flow-dot--debt"></i>استحقاقات</span><span><i class="flow-dot flow-dot--credit"></i>رصيد دائن</span></div>
        </div>
    </section>

    <div class="collection-section-title"><span><i class="fas fa-layer-group ml-1"></i>الأرصدة حسب الخدمة</span><small>متابعة الذمم والأرصدة الدائنة لكل بند جباية</small></div>
    <section class="row mb-3" aria-label="أرصدة الخدمات">
        @foreach(config('collection.services') as $key=>$label)
            @php($balance=(float)($balances[$key]??0))
            <div class="col-6 col-md-4 col-xl-2 mb-3"><article class="collection-balance-card {{ $balance<0?'collection-balance-card--credit':'' }}"><div class="d-flex justify-content-between align-items-center"><small>{{ $label }}</small><i class="fas {{ $serviceIcons[$key]??'fa-receipt' }} collection-balance-icon"></i></div><strong class="{{ $balance<0?'text-success':'' }}">{{ number_format($balance,2) }} <span class="font-size-xs text-muted">₪</span></strong><span class="collection-subtext">{{ $balance<0?'رصيد دائن':'رصيد مستحق' }}</span></article></div>
        @endforeach
    </section>

    <div class="collection-section-title collection-section-title--finance"><span><i class="fas fa-right-left ml-1"></i>تسجيل الحركات المالية</span><small>إضافة استحقاق أو تسجيل دفعة واردة</small></div>
    <section class="row mb-3">
        <div class="col-xl-6 mb-3"><article class="collection-panel collection-action-panel collection-action-panel--payment">
            <div class="collection-panel-head"><div class="collection-panel-title-icon"><i class="fas fa-cash-register"></i></div><div class="flex-grow-1"><h3>تسجيل سند قبض</h3><small>تسجيل دفعة وتوزيعها على الخدمات</small></div>@can('collection.pay')<button type="button" id="fill-balances" class="btn btn-sm btn-outline-primary"><i class="fas fa-wand-magic-sparkles ml-1"></i> تعبئة الأرصدة</button>@endcan</div>
            <div class="collection-panel-body">@can('collection.pay')<form method="POST" action="{{ route('collection.payments.store',$mokalaf) }}" id="payment-form">@csrf
                <div class="form-row"><div class="form-group col-md-4"><label>تاريخ السند</label><input class="form-control" type="datetime-local" name="paid_at" value="{{ now()->format('Y-m-d\TH:i') }}" required id="paid_at"></div><div class="form-group col-md-4"><label>طريقة الدفع</label><select class="custom-select" name="method">@foreach(config('collection.methods') as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div><div class="form-group col-md-4"><label>رقم المرجع</label><input class="form-control" name="reference" placeholder="اختياري"></div></div>

                <!-- اقتراحات سريعة -->
                <div class="mb-3">
                    <label class="small text-muted mb-2">اقتراحات سريعة:</label>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary quick-fill" data-percentage="100">
                            <i class="fas fa-check-double ml-1"></i> الدفع الكامل
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary quick-fill" data-percentage="75">
                            <i class="fas fa-percentage ml-1"></i> 75%
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary quick-fill" data-percentage="50">
                            <i class="fas fa-percentage ml-1"></i> 50%
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary quick-fill" data-percentage="25">
                            <i class="fas fa-percentage ml-1"></i> 25%
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning quick-fill" data-percentage="0">
                            <i class="fas fa-eraser ml-1"></i> مسح
                        </button>
                    </div>
                </div>

                <div class="table-responsive"><table class="table table-sm collection-table mb-3"><thead><tr><th>الخدمة</th><th>الرصيد الحالي</th><th>المقبوض</th><th>الخصم</th><th>الحالة</th></tr></thead><tbody>
                    @foreach(config('collection.services') as $key=>$label)
                        @php($balance=(float)($balances[$key]??0))
                        <tr data-service="{{ $key }}" data-balance="{{ $balance }}">
                            <td><span class="font-weight-bold">{{ $label }}</span><input type="hidden" name="items[{{ $loop->index }}][service_type]" value="{{ $key }}"></td>
                            <td class="text-nowrap">{{ number_format($balance,2) }}</td>
                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm pay-amount" name="items[{{ $loop->index }}][amount]" value="0" aria-label="المقبوض من {{ $label }}"></td>
                            <td><div class="d-flex" style="gap:5px"><select class="custom-select custom-select-sm discount-type" name="items[{{ $loop->index }}][discount_type]" aria-label="نوع الخصم من {{ $label }}"><option value="auto">تلقائي</option><option value="none">بدون</option>@can('collection.discount')<option value="manual">يدوي</option>@endcan</select><input type="number" step="0.01" min="0" class="form-control form-control-sm manual-discount d-none" name="items[{{ $loop->index }}][manual_discount]" value="0" placeholder="يدوي" aria-label="خصم يدوي"></div><input class="form-control form-control-sm mt-1 discount-reason d-none" name="items[{{ $loop->index }}][discount_reason]" placeholder="سبب الخصم اليدوي"></td>
                            <td class="text-center">
                                <span class="balance-status badge badge-secondary" data-service="{{ $key }}">-</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody></table></div>

                <!-- رسائل التحذير والمعلومات -->
                <div id="payment-alerts" class="mb-3"></div>

                <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px">
                    <div>
                        <i class="fas fa-circle-info text-info ml-1"></i>
                        <span id="discount-preview" class="text-muted">الخصم الآلي المتوقع: 0.00 ₪</span>
                        <br>
                        <small id="available-discounts" class="text-muted"></small>
                    </div>
                    <div class="text-left">
                        <div class="small text-muted">المقبوض النقدي</div>
                        <strong class="h4 mb-0"><span id="payment-total">0.00</span> ₪</strong>
                    </div>
                </div>

                <div class="form-group"><label>ملاحظات السند</label><textarea class="form-control" name="notes" rows="2" placeholder="ملاحظات إضافية (اختياري)"></textarea></div>
                <button type="submit" class="btn btn-success px-4" id="submit-payment"><i class="fas fa-floppy-disk ml-1"></i> حفظ السند</button>
            </form>@else<span class="text-muted">لا تملك صلاحية تسجيل سند قبض.</span>@endcan</div>
        </article></div>

        @can('collection.charge')<div class="col-xl-6 mb-3"><article id="charge-form" class="collection-panel collection-action-panel collection-action-panel--charge"><div class="collection-panel-head"><div class="collection-panel-title-icon"><i class="fas fa-file-circle-plus"></i></div><div><h3>إضافة استحقاق</h3><small>فاتورة أو رصيد افتتاحي أو تسوية</small></div></div><div class="collection-panel-body"><form method="POST" action="{{ route('collection.charges.store',$mokalaf) }}">@csrf
            <div class="form-group"><label>الخدمة</label><select class="custom-select" name="service_type">@foreach(config('collection.services') as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
            <div class="form-row"><div class="form-group col-6"><label>المبلغ</label><input required type="number" step="0.01" name="amount" class="form-control"></div><div class="form-group col-6"><label>النوع</label><select name="kind" class="custom-select"><option value="invoice">فاتورة</option><option value="adjustment">تسوية</option><option value="opening">رصيد افتتاحي</option></select></div></div>
            <div class="form-group"><label>التاريخ</label><input required type="date" name="period_date" value="{{ today()->toDateString() }}" class="form-control"></div><div class="form-group"><label>وصف الاستحقاق</label><input name="description" class="form-control" placeholder="اختياري"></div><button class="btn btn-primary btn-block">تسجيل الاستحقاق</button>
        </form></div></article></div>@endcan
    </section>

    <div class="collection-section-title collection-section-title--finance"><span><i class="fas fa-clock-rotate-left ml-1"></i>سجل التدفق والحركات</span><small>الاستحقاقات المسجلة وسندات القبض السابقة</small></div>
    <section class="row">
        <div class="col-xl-6 mb-3"><article class="collection-panel collection-history-panel"><div class="collection-panel-head"><div class="collection-panel-title-icon collection-panel-title-icon--paid"><i class="fas fa-arrow-down"></i></div><div><h3>سجل سندات القبض</h3><small>{{ number_format($payments->total()) }} سند مسجل</small></div><span class="collection-subtext">الأحدث أولاً</span></div><div class="table-responsive"><table class="table collection-table"><thead><tr><th>السند والتاريخ</th><th>طريقة الدفع</th><th>المقبوض</th><th>الخصم</th><th>الحالة</th><th>الإجراء</th></tr></thead><tbody>
            @forelse($payments as $payment)
                <tr><td><a class="collection-name" href="{{ route('collection.receipt',$payment) }}">{{ $payment->receipt_no }}</a><div class="collection-subtext">{{ $payment->paid_at?->format('Y-m-d H:i') }}</div></td><td>{{ config('collection.methods.'.$payment->method) }}</td><td class="collection-amount">{{ number_format($payment->total,2) }}</td><td>{{ number_format($payment->discount_total,2) }}</td><td><span class="collection-status {{ $payment->status==='posted'?'collection-status--posted':($payment->status==='pending_approval'?'collection-status--pending':'collection-status--cancelled') }}">{{ ['posted'=>'معتمد','pending_approval'=>'معلق','cancelled'=>'ملغى'][$payment->status]??$payment->status }}</span></td><td>@if($payment->status!=='cancelled')@can('collection.cancel')<details><summary class="btn btn-sm btn-outline-danger">إلغاء السند</summary><form method="POST" action="{{ route('collection.payments.cancel',$payment) }}" class="mt-2" style="min-width:200px">@csrf<input required minlength="3" name="cancel_reason" class="form-control form-control-sm mb-1" placeholder="سبب الإلغاء"><button class="btn btn-sm btn-danger btn-block">تأكيد الإلغاء</button></form></details>@endcan @else<span class="collection-subtext">{{ $payment->cancel_reason }}</span>@endif</td></tr>
            @empty<tr><td colspan="6"><div class="collection-empty"><i class="fas fa-receipt"></i>لا توجد سندات لهذا المكلف.</div></td></tr>@endforelse
        </tbody></table></div>@if($payments->hasPages())<div class="p-3 border-top">{{ $payments->links() }}</div>@endif</article></div>
        @can('collection.charge')<div class="col-xl-6 mb-3"><article class="collection-panel collection-history-panel"><div class="collection-panel-head"><div class="collection-panel-title-icon collection-panel-title-icon--debt"><i class="fas fa-file-invoice"></i></div><div><h3>سجل الاستحقاقات</h3><small>{{ number_format($charges->total()) }} حركة استحقاق</small></div></div><div class="collection-ledger-history">
            @forelse($charges as $charge)<div class="collection-history-item"><div class="d-flex justify-content-between"><strong>{{ config('collection.services.'.$charge->service_type) }}</strong><strong>{{ number_format($charge->amount,2) }}</strong></div><div class="collection-subtext">{{ ['opening'=>'رصيد افتتاحي','invoice'=>'فاتورة','adjustment'=>'تسوية'][$charge->kind]??$charge->kind }} · {{ $charge->period_date?->format('Y-m-d') }}</div>@if($charge->description)<div class="collection-subtext mt-1">{{ $charge->description }}</div>@endif</div>
            @empty<div class="collection-empty"><i class="fas fa-file-circle-plus"></i>لا توجد استحقاقات مسجلة.</div>@endforelse
        </div>@if($charges->hasPages())<div class="p-3 border-top">{{ $charges->links() }}</div>@endif</article></div>@endcan
    </section>

    <section class="row justify-content-center mb-3" aria-label="ملخص الرصيد">
        <div class="col-xl-6"><article class="collection-panel"><div class="collection-panel-head"><div><h3>ملخص الرصيد</h3><small>صافي الرصيد عبر الخدمات الست</small></div></div><div class="collection-panel-body"><div class="d-flex justify-content-between align-items-end"><span class="collection-subtext">صافي الذمة</span><strong class="h4 mb-0 {{ $netBalance<0?'text-success':'' }}">{{ number_format($netBalance,2) }} ₪</strong></div><hr><div class="collection-quicklinks">@can('collection.pay')<a href="#payment-form" class="collection-quicklink"><i class="fas fa-cash-register"></i> سند قبض</a>@endcan @can('collection.charge')<a href="#charge-form" class="collection-quicklink"><i class="fas fa-plus"></i> استحقاق</a>@endcan</div></div></article></div>
    </section>
</main>
@endsection
@push('js')
<script>
(() => {
    const form = document.querySelector('#payment-form');
    if (!form) return;

    const totalEl = document.querySelector('#payment-total');
    const previewEl = document.querySelector('#discount-preview');
    const availableDiscountsEl = document.querySelector('#available-discounts');
    const alertsEl = document.querySelector('#payment-alerts');
    const submitBtn = document.querySelector('#submit-payment');
    let timer;

    // الحصول على الأرصدة من الجدول
    const getBalances = () => {
        const balances = {};
        form.querySelectorAll('tbody tr').forEach(row => {
            const service = row.dataset.service;
            const balance = parseFloat(row.dataset.balance) || 0;
            balances[service] = balance;
        });
        return balances;
    };

    // تحديث المجموع
    const updateTotal = () => {
        const amount = [...form.querySelectorAll('.pay-amount')]
            .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        totalEl.textContent = amount.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        return amount;
    };

    // التحقق من الرصيد
    const validateBalances = () => {
        const balances = getBalances();
        const alerts = [];
        let hasError = false;
        let hasWarning = false;

        form.querySelectorAll('tbody tr').forEach(row => {
            const service = row.dataset.service;
            const balance = balances[service];
            const amount = parseFloat(row.querySelector('.pay-amount').value) || 0;
            const discountType = row.querySelector('.discount-type').value;
            const manualDiscount = parseFloat(row.querySelector('.manual-discount').value) || 0;
            const statusEl = row.querySelector('.balance-status');

            const totalDeduction = amount + manualDiscount;

            if (totalDeduction > balance && balance > 0) {
                hasError = true;
                statusEl.className = 'balance-status badge badge-danger';
                statusEl.textContent = 'تجاوز الرصيد';
                alerts.push(`الخدمة "${service}": المبلغ (${totalDeduction}) يتجاوز الرصيد (${balance})`);
            } else if (totalDeduction === balance && balance > 0) {
                statusEl.className = 'balance-status badge badge-success';
                statusEl.textContent = 'دفع كامل';
            } else if (totalDeduction > 0 && totalDeduction < balance) {
                statusEl.className = 'balance-status badge badge-info';
                statusEl.textContent = 'دفع جزئي';
                hasWarning = true;
                alerts.push(`الخدمة "${service}": دفع جزئي (${totalDeduction} من ${balance})`);
            } else {
                statusEl.className = 'balance-status badge badge-secondary';
                statusEl.textContent = '-';
            }
        });

        // عرض التنبيهات
        if (alerts.length > 0) {
            const alertClass = hasError ? 'alert-danger' : 'alert-warning';
            const alertIcon = hasError ? 'fa-times-circle' : 'fa-exclamation-triangle';
            const alertTitle = hasError ? 'خطأ:' : 'تنبيه:';

            alertsEl.innerHTML = `
                <div class="alert ${alertClass} border">
                    <i class="fas ${alertIcon} ml-1"></i>
                    <strong>${alertTitle}</strong>
                    <ul class="mb-0 mt-1">
                        ${alerts.map(alert => `<li>${alert}</li>`).join('')}
                    </ul>
                </div>
            `;
            submitBtn.disabled = hasError;
        } else {
            alertsEl.innerHTML = '';
            submitBtn.disabled = false;
        }

        return !hasError;
    };

    // تحديث معاينة الخصم
    const updatePreview = async () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const amounts = {};
            form.querySelectorAll('tbody tr').forEach(row => {
                const service = row.querySelector('[name$="[service_type]"]').value;
                const amount = row.querySelector('.pay-amount').value;
                const discountType = row.querySelector('.discount-type').value;
                amounts[service] = {
                    amount: amount,
                    discount_type: discountType
                };
            });

            try {
                const response = await fetch(@json(route('collection.preview-discount', $mokalaf)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        amounts,
                        paid_at: form.querySelector('[name="paid_at"]').value
                    })
                });

                if (!response.ok) return;

                const data = await response.json();
                const totalDiscount = Object.values(data).reduce((sum, item) => sum + Number(item.discount || 0), 0);
                previewEl.textContent = 'الخصم الآلي المتوقع: ' + totalDiscount.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' ₪';

                // عرض الخصومات المتاحة لكل خدمة مع مؤشرات
                const discountInfo = Object.entries(data)
                    .filter(([service, item]) => item.discount > 0)
                    .map(([service, item]) => {
                        const serviceName = form.querySelector(`tr[data-service="${service}"]`)?.querySelector('td:first-child span')?.textContent || service;
                        const requiresApproval = item.requires_approval ? ' (يحتاج موافقة)' : '';
                        return `${serviceName}: ${item.discount} ₪${requiresApproval}`;
                    });

                if (discountInfo.length > 0) {
                    availableDiscountsEl.innerHTML = 'الخصومات المتاحة: ' + discountInfo.join('، ');
                } else {
                    availableDiscountsEl.textContent = '';
                }

                // تحديث حالات الأزرار لعرض الخصومات المتاحة
                Object.entries(data).forEach(([service, item]) => {
                    const row = form.querySelector(`tr[data-service="${service}"]`);
                    if (row && item.discount > 0) {
                        const discountTypeSelect = row.querySelector('.discount-type');
                        if (discountTypeSelect.value === 'none') {
                            // اقتراح بتغيير النوع إلى تلقائي إذا كان هناك خصم متاح
                            const tooltip = row.querySelector('.discount-tooltip');
                            if (!tooltip) {
                                const tooltipDiv = document.createElement('div');
                                tooltipDiv.className = 'discount-tooltip text-muted small mt-1';
                                tooltipDiv.innerHTML = `<i class="fas fa-info-circle ml-1"></i> خصم متاح: ${item.discount} ₪`;
                                row.querySelector('td:nth-child(4)').appendChild(tooltipDiv);
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('Error fetching discount preview:', error);
            }
        }, 300);
    };

    // تعبئة النسبة المحددة
    const fillPercentage = (percentage) => {
        form.querySelectorAll('tbody tr').forEach(row => {
            const balance = parseFloat(row.dataset.balance) || 0;
            const amountInput = row.querySelector('.pay-amount');

            if (percentage === 0) {
                amountInput.value = '';
            } else {
                amountInput.value = (balance * percentage / 100).toFixed(2);
            }
        });

        updateTotal();
        validateBalances();
        updatePreview();
    };

    // أزرار الاقتراحات السريعة
    document.querySelectorAll('.quick-fill').forEach(btn => {
        btn.addEventListener('click', () => {
            const percentage = parseInt(btn.dataset.percentage);
            fillPercentage(percentage);
        });
    });

    // زر تعبئة الأرصدة الكاملة
    document.querySelector('#fill-balances')?.addEventListener('click', () => {
        fillPercentage(100);
    });

    // أحداث الإدخال
    form.addEventListener('input', event => {
        if (event.target.classList.contains('pay-amount')) {
            updateTotal();
            validateBalances();
            updatePreview();
        }
    });

    // أحداث التغيير
    form.addEventListener('change', event => {
        if (event.target.classList.contains('discount-type')) {
            const row = event.target.closest('tr');
            row.querySelector('.manual-discount').classList.toggle('d-none', event.target.value !== 'manual');
            row.querySelector('.discount-reason').classList.toggle('d-none', event.target.value !== 'manual');
            validateBalances();
            updatePreview();
        }

        if (event.target.id === 'paid_at') {
            updatePreview();
        }
    });

    // تهيئة أولية
    updateTotal();
    validateBalances();
})();
</script>
@endpush
