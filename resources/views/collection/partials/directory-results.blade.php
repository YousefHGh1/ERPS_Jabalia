<div class="table-responsive collection-directory-desktop">
    <table class="table collection-table">
        <thead><tr><th>رقم المكلف</th><th>بيانات المكلف</th><th>رقم الهوية</th><th>الخدمة القديمة</th><th>رقم الملف</th><th class="text-left">صافي الرصيد</th><th>فتح الدفتر</th></tr></thead>
        <tbody>
            @forelse($mokalafs as $m)
                @php($balance=(float)$m->collection_charges_total-(float)$m->collection_payments_total)
                <tr>
                    <td><span class="collection-directory-id">{{ $m->id }}</span></td>
                    <td><span class="collection-name">{{ $m->name }}</span><div class="collection-subtext">{{ $m->mobile ?: 'لا يوجد رقم هاتف' }}</div></td>
                    <td>{{ $m->identity_number ?: '—' }}</td>
                    <td>{{ $m->collection_old_service_no ?: $m->license_number ?: '—' }}</td>
                    <td>{{ $m->collection_file_no ?: '—' }}</td>
                    <td class="text-left"><span class="collection-amount {{ $balance < 0 ? 'collection-credit' : '' }}">{{ number_format($balance,2) }} ₪</span><div class="collection-subtext">{{ $balance < 0 ? 'رصيد دائن' : ($balance > 0 ? 'مستحق' : 'مسدد') }}</div></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('collection.show',$m) }}"><i class="fas fa-book-open ml-1"></i> فتح الدفتر</a></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="collection-empty"><i class="fas {{ request('search')?'fa-magnifying-glass':'fa-users' }}"></i>{{ request('search')?'لا توجد نتائج مطابقة. جرّب اسماً أو رقماً آخر.':'لا توجد مكلفون في جدول المكلفين.' }} @if(request('search'))<div class="mt-2"><a href="{{ route('collection.index') }}">عرض جميع المكلفين</a></div>@endif</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="collection-directory-mobile">
    @forelse($mokalafs as $m)
        @php($balance=(float)$m->collection_charges_total-(float)$m->collection_payments_total)
        <article class="collection-directory-card">
            <div class="collection-directory-card-head"><div><span class="collection-name">{{ $m->name }}</span><small>مكلف رقم {{ $m->id }}</small></div><span class="collection-directory-card-balance {{ $balance<0?'collection-credit':'' }}">{{ number_format($balance,2) }} ₪<small>{{ $balance<0?'دائن':($balance>0?'مستحق':'مسدد') }}</small></span></div>
            <div class="collection-directory-card-meta"><span><small>الهوية</small>{{ $m->identity_number ?: '—' }}</span><span><small>رقم الملف</small>{{ $m->collection_file_no ?: '—' }}</span><span><small>الخدمة القديمة</small>{{ $m->collection_old_service_no ?: $m->license_number ?: '—' }}</span></div>
            <a class="btn btn-primary btn-block mt-3" href="{{ route('collection.show',$m) }}"><i class="fas fa-book-open ml-1"></i> فتح دفتر المكلف</a>
        </article>
    @empty
        <div class="collection-empty"><i class="fas {{ request('search')?'fa-magnifying-glass':'fa-users' }}"></i>{{ request('search')?'لا توجد نتائج مطابقة للبحث.':'لا توجد مكلفون في جدول المكلفين.' }} @if(request('search'))<div class="mt-2"><a href="{{ route('collection.index') }}">مسح البحث وعرض الجميع</a></div>@endif</div>
    @endforelse
</div>

@if($mokalafs->hasPages())
    <div class="collection-directory-pagination"><span>عرض {{ $mokalafs->firstItem() }}–{{ $mokalafs->lastItem() }} من {{ number_format($mokalafs->total()) }}</span>{{ $mokalafs->links() }}</div>
@endif
