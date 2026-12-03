<?php

namespace App\Http\Controllers;

use App\Models\CollectionCharge;
use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;
use App\Models\Mokalaf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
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

        // استخدام Cache للبيانات الثقيلة
        $receivables = Cache::remember('collection.receivables', now()->addMinutes(30), function () use ($paidTotals) {
            return (float) CollectionCharge::sum('amount') - (float) (clone $paidTotals)
                ->sum(DB::raw('collection_payment_items.amount + collection_payment_items.discount'));
        });

        // حركة التحصيل اليومية (آخر 14 يوم) - مع Cache قصير
        $trendFrom = $today->copy()->subDays(13)->startOfDay();
        $dailyRows = Cache::remember("collection.daily_trend.{$today->toDateString()}", now()->addMinutes(15), function () use ($posted, $trendFrom, $today) {
            return (clone $posted)->whereBetween('paid_at', [$trendFrom, $today->copy()->endOfDay()])
                ->selectRaw('DATE(paid_at) AS day, SUM(total) AS total')->groupBy('day')->pluck('total', 'day');
        });
        $trendLabels = [];
        $trendValues = [];
        for ($day = $trendFrom->copy(); $day <= $today; $day->addDay()) {
            $key = $day->toDateString();
            $trendLabels[] = $day->format('d/m');
            $trendValues[] = round((float) ($dailyRows[$key] ?? 0), 2);
        }

        // التحصيل حسب الخدمة - مع Cache
        $services = Cache::remember("collection.services.{$monthStart->toDateString()}", now()->addHours(1), function () use ($paidTotals) {
            return (clone $paidTotals)->selectRaw('collection_payment_items.service_type, SUM(collection_payment_items.amount) AS total')
                ->groupBy('collection_payment_items.service_type')->pluck('total', 'service_type');
        });

        // التحصيل حسب طريقة الدفع - مع Cache
        $methods = Cache::remember("collection.methods.{$monthStart->toDateString()}", now()->addHours(1), function () use ($posted, $monthStart, $today) {
            return (clone $posted)->whereBetween('paid_at', [$monthStart, $today->copy()->endOfDay()])
                ->selectRaw('method, SUM(total) AS total')->groupBy('method')->pluck('total', 'method');
        });

        // آخر السندات - مع Cache قصير جداً
        $recentPayments = Cache::remember('collection.recent_payments', now()->addMinutes(5), function () {
            return CollectionPayment::with(['mokalaf', 'creator'])->where('status', 'posted')->latest('paid_at')->limit(8)->get();
        });

        // إحصائيات أساسية
        $stats = [
            'today' => (float) $todayPayments->sum('total'),
            'month' => (float) $monthPayments->sum('total'),
            'month_discount' => (float) $monthPayments->sum('discount_total'),
            'receivables' => $receivables,
            'mokalafs' => Cache::remember('collection.mokalafs_count', now()->addHours(6), fn () => Mokalaf::count()),
            'pending' => Cache::remember('collection.pending_count', now()->addMinutes(10), fn () => CollectionPayment::where('status', 'pending_approval')->count()),
            'today_count' => $todayPayments->count(),
        ];

        // بيانات إضافية للرسوم البيانية المتقدمة - مع Cache
        $monthlyComparison = Cache::remember("collection.monthly_comparison.{$today->format('Y-m')}", now()->addHours(2), fn () => $this->getMonthlyComparison($today));
        $weeklyBreakdown = Cache::remember("collection.weekly_breakdown.{$today->toDateString()}", now()->addMinutes(30), fn () => $this->getWeeklyBreakdown($today));
        $discountAnalysis = Cache::remember("collection.discount_analysis.{$monthStart->toDateString()}", now()->addHours(2), fn () => $this->getDiscountAnalysis($monthStart, $today));
        $topMokalafs = Cache::remember("collection.top_mokalafs.{$monthStart->toDateString()}", now()->addHours(2), fn () => $this->getTopMokalafs($monthStart, $today));
        $serviceTrend = Cache::remember("collection.service_trend.{$monthStart->toDateString()}", now()->addHours(2), fn () => $this->getServiceTrend($monthStart, $today));
        $arrearsStats = Cache::remember('collection.arrears_stats', now()->addHours(6), fn () => $this->getArrearsStats());

        return view('collection.dashboard', compact(
            'stats',
            'trendLabels',
            'trendValues',
            'services',
            'methods',
            'recentPayments',
            'monthlyComparison',
            'weeklyBreakdown',
            'discountAnalysis',
            'topMokalafs',
            'serviceTrend',
            'arrearsStats',
            'today'
        ));
    }

    /**
     * مقارنة الشهر الحالي مع الشهر السابق
     */
    private function getMonthlyComparison($today): array
    {
        $currentMonthStart = $today->copy()->startOfMonth();
        $previousMonthStart = $today->copy()->subMonth()->startOfMonth();
        $previousMonthEnd = $today->copy()->subMonth()->endOfMonth();

        $currentMonthTotal = CollectionPayment::where('status', 'posted')
            ->whereBetween('paid_at', [$currentMonthStart, $today->copy()->endOfDay()])
            ->sum('total');

        $previousMonthTotal = CollectionPayment::where('status', 'posted')
            ->whereBetween('paid_at', [$previousMonthStart, $previousMonthEnd])
            ->sum('total');

        $previousMonthSamePeriod = CollectionPayment::where('status', 'posted')
            ->whereBetween('paid_at', [
                $previousMonthStart,
                $previousMonthStart->copy()->addDays($today->day - 1)->endOfDay(),
            ])
            ->sum('total');

        $growthRate = $previousMonthSamePeriod > 0
            ? (($currentMonthTotal - $previousMonthSamePeriod) / $previousMonthSamePeriod) * 100
            : 0;

        return [
            'current_month' => (float) $currentMonthTotal,
            'previous_month' => (float) $previousMonthTotal,
            'previous_month_same_period' => (float) $previousMonthSamePeriod,
            'growth_rate' => round($growthRate, 2),
            'growth_positive' => $growthRate >= 0,
        ];
    }

    /**
     * التحصيل الأسبوعي
     */
    private function getWeeklyBreakdown($today): array
    {
        $weekStart = $today->copy()->startOfWeek();
        $weeklyData = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);
            $dayName = $day->translatedFormat('D');
            $total = CollectionPayment::where('status', 'posted')
                ->whereDate('paid_at', $day)
                ->sum('total');

            $weeklyData[] = [
                'day' => $dayName,
                'amount' => (float) $total,
                'date' => $day->format('Y-m-d'),
            ];
        }

        return $weeklyData;
    }

    /**
     * تحليل الخصومات للشهر الحالي
     */
    private function getDiscountAnalysis($monthStart, $today): array
    {
        $monthPayments = CollectionPayment::where('status', 'posted')
            ->whereBetween('paid_at', [$monthStart, $today->copy()->endOfDay()]);

        $totalDiscount = (float) $monthPayments->sum('discount_total');
        $totalPayments = (float) $monthPayments->sum('total');
        $discountRate = $totalPayments > 0 ? ($totalDiscount / $totalPayments) * 100 : 0;

        // توزيع الخصومات حسب القواعد
        $discountByRule = CollectionPaymentItem::query()
            ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
            ->where('collection_payments.status', 'posted')
            ->whereBetween('collection_payments.paid_at', [$monthStart, $today->copy()->endOfDay()])
            ->whereNotNull('discount_rule_id')
            ->selectRaw('discount_rule_id, SUM(discount) AS total')
            ->groupBy('discount_rule_id')
            ->with('discountRule')
            ->get();

        return [
            'total_discount' => $totalDiscount,
            'total_payments' => $totalPayments,
            'discount_rate' => round($discountRate, 2),
            'by_rule' => $discountByRule,
        ];
    }

    /**
     * أعلى المكلفين دفعاً في الشهر
     */
    private function getTopMokalafs($monthStart, $today): array
    {
        return CollectionPayment::with('mokalaf')
            ->where('status', 'posted')
            ->whereBetween('paid_at', [$monthStart, $today->copy()->endOfDay()])
            ->selectRaw('mokalaf_id, SUM(total) AS total, COUNT(*) AS payment_count')
            ->groupBy('mokalaf_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(function ($payment) {
                return [
                    'mokalaf_id' => $payment->mokalaf_id,
                    'name' => $payment->mokalaf?->name ?? 'مكلف محذوف',
                    'total' => (float) $payment->total,
                    'payment_count' => $payment->payment_count,
                ];
            })
            ->toArray();
    }

    /**
     * اتجاه التحصيل حسب الخدمة خلال الشهر
     */
    private function getServiceTrend($monthStart, $today): array
    {
        $weeks = ceil($today->day / 7);
        $serviceTrend = [];

        foreach (config('collection.services', []) as $service => $label) {
            $weeklyData = [];
            for ($week = 1; $week <= $weeks; $week++) {
                $weekStart = $monthStart->copy()->addWeeks($week - 1);
                $weekEnd = $weekStart->copy()->addWeek()->subDay();

                $total = CollectionPaymentItem::query()
                    ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
                    ->where('collection_payments.status', 'posted')
                    ->where('collection_payment_items.service_type', $service)
                    ->whereBetween('collection_payments.paid_at', [$weekStart, $weekEnd])
                    ->sum('collection_payment_items.amount');

                $weeklyData[] = [
                    'week' => $week,
                    'amount' => (float) $total,
                ];
            }

            $serviceTrend[$service] = [
                'label' => $label,
                'data' => $weeklyData,
            ];
        }

        return $serviceTrend;
    }

    /**
     * إحصائيات المتأخرات
     */
    private function getArrearsStats(): array
    {
        $today = today();
        $totalArrears = 0;
        $mokalafsWithArrears = 0;
        $arrearsByDelay = [
            '1-30_days' => 0,
            '31-60_days' => 0,
            '61-90_days' => 0,
            '90+_days' => 0,
        ];

        Mokalaf::query()
            ->select('mokalafs.id')
            ->withCollectionBalance()
            ->addSelect([
                'last_posted_payment_at' => CollectionPayment::query()
                    ->select('paid_at')
                    ->whereColumn('mokalaf_id', 'mokalafs.id')
                    ->where('status', 'posted')
                    ->latest('paid_at')
                    ->limit(1),
            ])
            ->chunk(500, function ($mokalafs) use ($today, &$totalArrears, &$mokalafsWithArrears, &$arrearsByDelay) {
                foreach ($mokalafs as $mokalaf) {
                    $balance = round(
                        (float) ($mokalaf->collection_charges_total ?? 0)
                            - (float) ($mokalaf->collection_payments_total ?? 0),
                        2
                    );

                    if ($balance <= 0) {
                        continue;
                    }

                    $mokalafsWithArrears++;
                    $totalArrears += $balance;
                    $daysSincePayment = $mokalaf->last_posted_payment_at
                        ? $today->diffInDays(Carbon::parse($mokalaf->last_posted_payment_at))
                        : 365;

                    if ($daysSincePayment <= 30) {
                        $arrearsByDelay['1-30_days'] += $balance;
                    } elseif ($daysSincePayment <= 60) {
                        $arrearsByDelay['31-60_days'] += $balance;
                    } elseif ($daysSincePayment <= 90) {
                        $arrearsByDelay['61-90_days'] += $balance;
                    } else {
                        $arrearsByDelay['90+_days'] += $balance;
                    }
                }
            });

        return [
            'total_mokalafs_with_arrears' => $mokalafsWithArrears,
            'total_arrears' => $totalArrears,
            'by_delay_period' => $arrearsByDelay,
        ];
    }
}
