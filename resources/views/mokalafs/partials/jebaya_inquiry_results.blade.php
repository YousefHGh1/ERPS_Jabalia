<div class="row">
    <div class="col-md-6 col-lg-3 mb-4">
        <div class="card card-custom gutter-b shadow-sm border-0 bg-light-primary">
            <div class="card-body text-center py-5">
                <div class="text-muted font-weight-bold">عدد الفواتير</div>
                <div class="font-size-h2 font-weight-bolder text-primary">{{ $totals['count'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-4">
        <div class="card card-custom gutter-b shadow-sm border-0 bg-light-warning">
            <div class="card-body text-center py-5">
                <div class="text-muted font-weight-bold">إجمالي المستحق</div>
                <div class="font-size-h2 font-weight-bolder text-warning">{{ number_format($totals['amt'], 2) }} ₪</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-4">
        <div class="card card-custom gutter-b shadow-sm border-0 bg-light-info">
            <div class="card-body text-center py-5">
                <div class="text-muted font-weight-bold">صافي المستحق</div>
                <div class="font-size-h2 font-weight-bolder text-info">{{ number_format($totals['net'], 2) }} ₪</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-4">
        <div class="card card-custom gutter-b shadow-sm border-0 bg-light-danger">
            <div class="card-body text-center py-5">
                <div class="text-muted font-weight-bold">المتأخرات</div>
                <div class="font-size-h2 font-weight-bolder text-danger">{{ number_format($totals['late'], 2) }} ₪</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-custom gutter-b shadow-sm border-0">
    <div class="card-header border-0 py-5">
        <h3 class="card-title font-weight-bolder text-dark">
            <i class="fas fa-file-invoice text-warning mr-2"></i> نتائج الاستعلام
            <span class="badge badge-warning ml-2">{{ $totals['count'] }}</span>
        </h3>
    </div>
    <div class="card-body pt-0">
        @if ($invoices->count() > 0)
            <div class="table-responsive">
                <table class="table table-head-custom table-vertical-center">
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>اسم المنتفع</th>
                            <th>رقم الهوية</th>
                            <th>رقم الاشتراك</th>
                            <th class="text-center">المستحق</th>
                            <th class="text-center">الصافي</th>
                            <th class="text-center">المتأخرات</th>
                            <th class="text-center">الخصم</th>
                            <th class="text-center">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $inv)
                            <tr>
                                <td>{{ $inv->arabic_name }}</td>
                                <td>{{ $inv->beneficiary_name ?? '-' }}</td>
                                <td>{{ $inv->identity_number ?? '-' }}</td>
                                <td>{{ $inv->agreement_id ?? '-' }}</td>
                                <td class="text-center">{{ number_format($inv->voucher_amt, 2) }}</td>
                                <td class="text-center">{{ number_format($inv->net_amt, 2) }}</td>
                                <td class="text-center">{{ number_format($inv->total_late, 2) }}</td>
                                <td class="text-center">{{ number_format($inv->auto_discount_ratio, 2) }}</td>
                                <td class="text-center">
                                    <a href="{{ route('collection.inquiry.show', $inv->id) }}" target="_blank" class="btn btn-sm btn-light-primary font-weight-bolder">
                                        <i class="fas fa-print"></i> طباعة
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {!! $invoices->withQueryString()->links('pagination::bootstrap-5') !!}
            </div>
        @else
            <p class="text-muted mb-0">
                لا توجد فواتير جباية مطابقة للبحث.
                <span class="d-block mt-1 small">تحقق من تهجئة الاسم أو جرّب البحث بكلمة واحدة أو برقم السند / رقم الاشتراك.</span>
            </p>
        @endif
    </div>
</div>
