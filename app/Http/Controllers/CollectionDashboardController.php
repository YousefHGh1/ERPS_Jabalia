<?php

namespace App\Http\Controllers;

use App\Models\CollectionCharge;
use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;
use App\Models\Mokalaf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CollectionDashboardController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('collection.view'), 403);

        $today = today();
        $monthStart = $today->copy()->startOfMonth();
        $posted = CollectionPayment::where('status', 'posted');
        $todayPayments = (clone $posted)->whereDate('paid_at', $today);
        $monthPayments = (clone $posted)->whereBetween('paid_at', [$monthStart, $today->copy()->endOfDay()]);
        $paidTotals = CollectionPaymentItem::query()
            ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
            ->where('collection_payments.status', 'posted');

        $receivables = (float) CollectionCharge::sum('amount') - (float) (clone $paidTotals)
            ->sum(DB::raw('collection_payment_items.amount + collection_payment_items.discount'));

        $trendFrom = $today->copy()->subDays(13)->startOfDay();
        $dailyRows = (clone $posted)->whereBetween('paid_at', [$trendFrom, $today->copy()->endOfDay()])
            ->selectRaw('DATE(paid_at) AS day, SUM(total) AS total')->groupBy('day')->pluck('total', 'day');
        $trendLabels = [];
        $trendValues = [];
        for ($day = $trendFrom->copy(); $day <= $today; $day->addDay()) {
            $key = $day->toDateString();
            $trendLabels[] = $day->format('d/m');
            $trendValues[] = round((float) ($dailyRows[$key] ?? 0), 2);
        }

        $services = (clone $paidTotals)->selectRaw('collection_payment_items.service_type, SUM(collection_payment_items.amount) AS total')
            ->groupBy('collection_payment_items.service_type')->pluck('total', 'service_type');
        $methods = (clone $posted)->selectRaw('method, SUM(total) AS total')->groupBy('method')->pluck('total', 'method');
        $recentPayments = CollectionPayment::with(['mokalaf', 'creator'])->where('status', 'posted')->latest('paid_at')->limit(8)->get();

        $stats = [
            'today' => (float) $todayPayments->sum('total'),
            'month' => (float) $monthPayments->sum('total'),
            'month_discount' => (float) $monthPayments->sum('discount_total'),
            'receivables' => $receivables,
            'mokalafs' => Mokalaf::count(),
            'pending' => CollectionPayment::where('status', 'pending_approval')->count(),
            'today_count' => $todayPayments->count(),
        ];

        return view('collection.dashboard', compact('stats', 'trendLabels', 'trendValues', 'services', 'methods', 'recentPayments'));
    }
}
