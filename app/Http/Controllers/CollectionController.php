<?php

namespace App\Http\Controllers;

use App\Models\CollectionCharge;
use App\Models\CollectionDiscountRule;
use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;
use App\Models\Mokalaf;
use App\Models\User;
use App\Services\CollectionDiscountService;
use App\Http\Requests\StoreCollectionPaymentRequest;
use App\Http\Requests\StoreCollectionChargeRequest;
use App\Http\Requests\UpdateMokalafIdentifiersRequest;
use App\Notifications\CollectionPaymentCreated;
use App\Notifications\CollectionPaymentCancelled;
use App\Notifications\LargePaymentNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Str;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        $query = Mokalaf::query()->withCollectionBalance();
        $query->when($request->filled('search'), function ($q) use ($request) {
            $term = '%' . trim($request->search) . '%';
            $q->where(fn ($sub) => $sub->where('name', 'like', $term)
                ->orWhere('identity_number', 'like', $term)->orWhere('license_number', 'like', $term)
                ->orWhere('collection_file_no', 'like', $term)->orWhere('collection_old_service_no', 'like', $term)
                ->orWhere('id', is_numeric($request->search) ? (int) $request->search : -1));
        });
        $perPage = (int) $request->input('per_page', 25);
        if (! in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }
        match ($request->input('sort')) {
            'name' => $query->orderBy('name')->orderBy('id'),
            'oldest' => $query->orderBy('id'),
            default => $query->orderByDesc('id'),
        };
        $mokalafs = $query->paginate($perPage)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('collection.partials.directory-results', compact('mokalafs'))->render(),
                'total' => $mokalafs->total(),
                'currentPage' => $mokalafs->currentPage(),
                'lastPage' => max(1, $mokalafs->lastPage()),
                'firstItem' => $mokalafs->firstItem(),
                'lastItem' => $mokalafs->lastItem(),
            ]);
        }

        $stats = [
            'mokalafs' => Mokalaf::count(),
            'today' => (float) CollectionPayment::where('status', 'posted')->whereDate('paid_at', today())->sum('total'),
            'pending' => CollectionPayment::where('status', 'pending_approval')->count(),
            'receivables' => (float) CollectionCharge::sum('amount') - (float) CollectionPaymentItem::query()
                ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
                ->where('collection_payments.status', 'posted')
                ->sum(DB::raw('collection_payment_items.amount + collection_payment_items.discount')),
        ];
        return view('collection.index', compact('mokalafs', 'stats'));
    }

    public function show(Mokalaf $mokalaf)
    {
        $balances = $mokalaf->collectionBalances();
        $rules = CollectionDiscountRule::where('is_active', true)->get();
        $payments = $mokalaf->collectionPayments()
            ->with(['items.discountRule', 'creator'])
            ->latest('paid_at')
            ->paginate(12, ['*'], 'payments_page')
            ->withQueryString();
        $charges = $mokalaf->collectionCharges()
            ->with('creator')
            ->latest('period_date')
            ->paginate(12, ['*'], 'charges_page')
            ->withQueryString();

        return view('collection.show', compact('mokalaf', 'balances', 'rules', 'payments', 'charges'));
    }

    public function updateIdentifiers(UpdateMokalafIdentifiersRequest $request, Mokalaf $mokalaf)
    {
        $data = $request->validated();
        DB::transaction(fn () => $mokalaf->update($data));
        activity()->performedOn($mokalaf)->causedBy($request->user())->withProperties($data)->log('تحديث أرقام ملف الجباية للمكلف');
        return back()->with('success', 'تم تحديث أرقام ملف الجباية للمكلف.');
    }

    public function storeCharge(StoreCollectionChargeRequest $request, Mokalaf $mokalaf)
    {
        $data = $request->validated();
        $charge = DB::transaction(fn () => $mokalaf->collectionCharges()->create($data + ['created_by' => $request->user()->id]));
        activity()->performedOn($charge)->causedBy($request->user())->log('إضافة استحقاق جباية');
        return back()->with('success', 'تم تسجيل الاستحقاق.');
    }

    public function previewDiscount(Request $request, Mokalaf $mokalaf, CollectionDiscountService $discounts)
    {
        $data = $request->validate(['amounts' => ['array']]);
        return response()->json($discounts->preview($mokalaf, $data['amounts'] ?? [], $request->input('paid_at')));
    }

    /**
     * الحصول على الخصومات المتاحة لكل خدمة
     */
    public function getAvailableDiscounts(Request $request, Mokalaf $mokalaf, CollectionDiscountService $discounts)
    {
        $balances = $mokalaf->collectionBalances();
        $paidAt = $request->input('paid_at', now()->toDateString());

        $availableDiscounts = [];
        foreach (config('collection.services', []) as $service => $label) {
            $balance = max(0, (float) ($balances[$service] ?? 0));

            if ($balance > 0) {
                $preview = $discounts->preview($mokalaf, [$service => ['amount' => $balance]], $paidAt);
                $availableDiscounts[$service] = [
                    'label' => $label,
                    'balance' => $balance,
                    'available_discount' => $preview[$service]['discount'] ?? 0,
                    'requires_approval' => $preview[$service]['requires_approval'] ?? false,
                    'rule_id' => $preview[$service]['rule_id'] ?? null,
                ];
            }
        }

        return response()->json($availableDiscounts);
    }

    public function storePayment(StoreCollectionPaymentRequest $request, Mokalaf $mokalaf, CollectionDiscountService $discounts)
    {
        $data = $request->validated();
        $payment = DB::transaction(function () use ($mokalaf, $request, $data, $discounts) {
            $mokalaf = Mokalaf::whereKey($mokalaf->id)->lockForUpdate()->firstOrFail();
            $balances = $mokalaf->collectionBalances();
            $auto = $discounts->preview($mokalaf, collect($data['items'])->keyBy('service_type')->map(fn ($i) => ['amount' => $i['amount']])->all(), $data['paid_at']);
            $total = 0.0; $discountTotal = 0.0; $pending = false; $lines = [];
            foreach ($data['items'] as $item) {
                $service = $item['service_type']; $amount = round((float) $item['amount'], 2);
                if ($amount < 0) throw ValidationException::withMessages(['items' => 'المبلغ النقدي لا يجوز أن يكون سالباً.']);
                $type = $item['discount_type'] ?? 'auto'; $discount = 0.0; $ruleId = null; $reason = null;
                if ($type === 'manual') {
                    $check = $discounts->applyManual((float) ($item['manual_discount'] ?? 0), max(0, (float) ($balances[$service] ?? 0)), $item['discount_reason'] ?? null, $request->user()->can('collection.discount'));
                    $discount = $check['amount']; $pending = $pending || $check['requires_approval']; $reason = $item['discount_reason'];
                } elseif ($type !== 'none') {
                    $discount = (float) ($auto[$service]['discount'] ?? 0); $ruleId = $auto[$service]['rule_id'] ?? null; $pending = $pending || (bool) ($auto[$service]['requires_approval'] ?? false);
                }
                if ($discount > max(0, (float) ($balances[$service] ?? 0))) throw ValidationException::withMessages(['items' => 'الخصم لا يمكن أن يتجاوز رصيد الخدمة.']);
                if ($discount > max(0, (float) ($balances[$service] ?? 0) - min($amount, max(0, (float) ($balances[$service] ?? 0))))) {
                    throw ValidationException::withMessages(['items' => 'مجموع النقد والخصم لا يجوز أن يتجاوز رصيد الخدمة.']);
                }
                if ($amount > 0 || $discount > 0) $lines[] = compact('service', 'amount', 'discount', 'ruleId', 'reason');
                $total += $amount; $discountTotal += $discount;
            }
            if ($total <= 0 || !$lines) throw ValidationException::withMessages(['items' => 'يجب أن يتضمن السند مبلغاً نقدياً أكبر من صفر.']);
            $payment = CollectionPayment::create([
                'receipt_no' => 'TMP-' . (string) Str::uuid(), 'mokalaf_id' => $mokalaf->id,
                'paid_at' => $data['paid_at'], 'total' => round($total, 2), 'discount_total' => round($discountTotal, 2),
                'method' => $data['method'], 'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null,
                'status' => $pending ? 'pending_approval' : 'posted', 'created_by' => $request->user()->id,
                'approved_by' => $pending ? null : $request->user()->id, 'approved_at' => $pending ? null : now(),
            ]);
            $payment->update(['receipt_no' => \Illuminate\Support\Carbon::parse($data['paid_at'])->format('Y') . '-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);
            foreach ($lines as $line) $payment->items()->create([
                'service_type' => $line['service'], 'amount' => $line['amount'], 'discount' => $line['discount'],
                'discount_rule_id' => $line['ruleId'], 'discount_reason' => $line['reason'],
            ]);
            return $payment;
        });
        activity()->performedOn($payment)->causedBy($request->user())->withProperties(['status' => $payment->status, 'total' => $payment->total, 'discount_total' => $payment->discount_total])->log('إنشاء سند جباية');

        // إرسال إشعارات
        if ($payment->status === 'pending_approval') {
            // إشعار للموظفين الذين لديهم صلاحية اعتماد الخصومات
            $approvers = User::permission('collection.approve_discount')->get();
            Notification::send($approvers, new CollectionPaymentCreated($payment));
        } else {
            // إشعار للإدارة عن الدفعات الكبيرة
            $largePaymentThreshold = config('collection.large_payment_threshold', 5000);
            if ($payment->total >= $largePaymentThreshold) {
                $admins = User::permission('collection.view')->get();
                Notification::send($admins, new LargePaymentNotification($payment, $largePaymentThreshold));
            }
        }

        return redirect()->route('collection.receipt', $payment)->with('success', $payment->status === 'pending_approval' ? 'حُفظ السند بانتظار الاعتماد.' : 'تم إنشاء سند القبض.');
    }

    public function receipt(CollectionPayment $payment)
    {
        abort_unless(request()->user()->can('collection.view') || request()->user()->can('collection.pay'), 403);
        $payment->load(['mokalaf', 'items.discountRule', 'creator']);
        return view('collection.receipt', compact('payment'));
    }

    public function cancelPayment(Request $request, CollectionPayment $payment)
    {
        abort_unless($request->user()->can('collection.cancel'), 403);
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:3', 'max:1000']]);
        DB::transaction(function () use ($payment, $request, $data) {
            $payment = CollectionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === 'cancelled') throw ValidationException::withMessages(['payment' => 'السند ملغى مسبقاً.']);
            $payment->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $request->user()->id, 'cancel_reason' => $data['cancel_reason']]);
        });
        activity()->performedOn($payment)->causedBy($request->user())->withProperties(['reason' => $data['cancel_reason']])->log('إلغاء سند جباية');

        // إشعار للإدارة عن إلغاء السند
        $admins = User::permission('collection.view')->get();
        Notification::send($admins, new CollectionPaymentCancelled($payment, $data['cancel_reason']));

        return back()->with('success', 'تم إلغاء السند وإرجاع أثره إلى الرصيد.');
    }

    public function pendingApprovals(Request $request)
    {
        abort_unless($request->user()->can('collection.approve_discount'), 403);
        $payments = CollectionPayment::with(['mokalaf', 'items.discountRule', 'creator'])->where('status', 'pending_approval')->latest()->paginate(30);
        return view('collection.approvals', compact('payments'));
    }

    public function approve(Request $request, CollectionPayment $payment)
    {
        abort_unless($request->user()->can('collection.approve_discount'), 403);
        DB::transaction(function () use ($payment, $request) {
            $locked = CollectionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending_approval', 422);
            $mokalaf = Mokalaf::whereKey($locked->mokalaf_id)->lockForUpdate()->firstOrFail();
            $balances = $mokalaf->collectionBalances();
            foreach ($locked->items as $item) {
                $available = max(0, (float) ($balances[$item->service_type] ?? 0));
                if ((float) $item->discount > max(0, $available - min((float) $item->amount, $available))) {
                    throw ValidationException::withMessages(['payment' => 'تغير رصيد الخدمة ولا يمكن اعتماد الخصم الحالي. ألغِ السند وسجّله من جديد.']);
                }
            }
            $locked->update(['status' => 'posted', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        });
        activity()->performedOn($payment)->causedBy($request->user())->log('اعتماد خصم جباية');
        return back()->with('success', 'تم اعتماد السند.');
    }

    public function reject(Request $request, CollectionPayment $payment)
    {
        abort_unless($request->user()->can('collection.approve_discount'), 403);
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:3', 'max:1000']]);
        DB::transaction(function () use ($payment, $request, $data) {
            $locked = CollectionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending_approval', 422);
            $locked->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $request->user()->id,
                'cancel_reason' => $data['cancel_reason'],
            ]);
        });
        activity()->performedOn($payment)->causedBy($request->user())->withProperties(['reason' => $data['cancel_reason']])->log('رفض سند خصم');
        return back()->with('success', 'تم رفض السند وإلغاؤه.');
    }
}
