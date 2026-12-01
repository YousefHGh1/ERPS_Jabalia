<?php

namespace App\Http\Controllers;

use App\Models\CraftLicense;
use App\Models\Employee;
use App\Models\EmployeeHoliday;
use App\Models\EmployeePermission;
use App\Models\Engineering;
use App\Models\ImprisonmentOrder;
use App\Models\Notice;
use App\Models\Notification;
use Spatie\Activitylog\Models\Activity;
use App\Models\Request as RequestModel;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\facades\Cache;
use Illuminate\Support\facades\DB;
use Illuminate\Support\facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

class RealTimeDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:index real_time_dashboards')->only(['index', 'getRealTimeStats', 'getLiveUpdates']);
    }

    public function index()
    {
        return view('dashboard.realtime');
    }

    public function activityLog(Request $request)
    {
        abort_unless($this->isDashboardAdmin(), 403);

        $activities = Activity::with('causer')
            ->latest('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('dashboard.activity-log', compact('activities'));
    }

    public function getRealTimeStats()
    {
        // Prevent cache stampede under high traffic right after cache expiry.
        $cacheKey = 'dashboard_stats';
        $lockKey = 'dashboard_stats_lock';
        $ttlSeconds = 300;
        $lockSeconds = 15;

        // Fast path
        if (Cache::has($cacheKey)) {
            $cachedStats = Cache::get($cacheKey);
            if ($this->isDashboardAdmin()) {
                $cachedStats['timeline'] = $this->getTimelineData();
            }
            return response()->json($cachedStats);
        }

        // If someone else is recomputing, avoid forcing all requests to do heavy work.
        if (Cache::has($lockKey)) {
            $fallbackStats = $this->getRealTimeStatsFallback();
            if ($this->isDashboardAdmin()) {
                $fallbackStats['timeline'] = $this->getTimelineData();
            }
            return response()->json($fallbackStats);
        }

        Cache::put($lockKey, 1, $lockSeconds);

        try {
            // Recompute once, cache for the usual TTL
            $stats = Cache::remember($cacheKey, $ttlSeconds, function () {
                $helpers = [
                    'employees' => fn () => $this->getEmployeeStats(),
                    'requests' => fn () => $this->getRequestStats(),
                    'crafts' => fn () => $this->getCraftStats(),
                    'engineering' => fn () => $this->getEngineeringStats(),
                    'holidays' => fn () => $this->getHolidayStats(),
                    'notifications' => fn () => $this->getNotificationStats(),
                    'reservations' => fn () => $this->getReservationStats(),
                    'notices' => fn () => $this->getNoticeStats(),
                    'imprisonment' => fn () => $this->getImprisonmentStats(),
                    'heatmap' => fn () => $this->getHeatmapData(),
                    'timeline' => fn () => $this->isDashboardAdmin() ? [] : $this->getTimelineData(),
                    'system_alerts' => fn () => $this->getSystemAlerts(),
                    'monthly_trends' => fn () => $this->getMonthlyTrendsData(),
                    'revenue_comparison' => fn () => $this->getRevenueComparisonData(),
                    'status_distribution' => fn () => $this->getStatusDistributionData(),
                    'most_used_services' => fn () => $this->getMostUsedServicesData(),
                    'internal_actions' => fn () => $this->getInternalActionsData(),
                    'weekly_activity' => fn () => $this->getWeeklyActivityData(),
                    'quick_stats' => fn () => $this->getQuickStatsData(),
                ];

                $stats = [];
                $emptyCounts = [
                    'total' => 0,
                    'pending' => 0,
                    'active' => 0,
                    'new_today' => 0,
                    'unread' => 0,
                    'today' => 0,
                    'this_week' => 0,
                    'present_today' => 0,
                    'attendance_rate' => 0,
                    'completion_rate' => 0,
                    'revenue' => 0,
                    'expired' => 0,
                    'renewal_pending' => 0,
                    'pending_holidays' => 0,
                    'pending_permissions' => 0,
                    'approved_today' => 0,
                    'completed' => 0,
                    'pending_payments' => 0,
                    'total_revenue' => 0,
                    'new_this_month' => 0,
                    'urgent' => 0,
                ];

                $emptyArrays = [
                    'heatmap', 'timeline', 'system_alerts', 'monthly_trends',
                    'revenue_comparison', 'status_distribution', 'most_used_services', 'internal_actions'
                ];

                foreach ($helpers as $key => $callable) {
                    try {
                        $stats[$key] = $callable();
                    } catch (\Throwable $e) {
                        Log::warning('RealTimeDashboard stats failed: ' . $key, ['message' => $e->getMessage()]);
                        $stats[$key] = in_array($key, $emptyArrays, true) ? [] : $emptyCounts;
                    }
                }

                return $stats;
            });

            // Keep the administrator activity feed fresh even while the heavier dashboard metrics stay cached.
            if ($this->isDashboardAdmin()) {
                $stats['timeline'] = $this->getTimelineData();
            }

            return response()->json($stats);
        } finally {
            // Let the TTL do its job; also attempt to release lock early.
            Cache::forget($lockKey);
        }
    }

    private function getRealTimeStatsFallback(): array
    {
        return [
            'employees' => ['total' => 0, 'present_today' => 0, 'active' => 0, 'new_this_month' => 0, 'attendance_rate' => 0],
            'requests' => ['total' => 0, 'pending' => 0, 'urgent' => 0, 'new_today' => 0, 'completion_rate' => 0],
            'crafts' => ['total' => 0, 'active' => 0, 'expired' => 0, 'renewal_pending' => 0, 'revenue' => 0],
            'engineering' => ['total' => 0, 'active' => 0, 'completed' => 0, 'pending_payments' => 0, 'total_revenue' => 0],
            'holidays' => ['pending_holidays' => 0, 'pending_permissions' => 0, 'approved_today' => 0],
            'notifications' => ['total' => 0, 'unread' => 0, 'new_today' => 0],
            'reservations' => ['total' => 0, 'today' => 0, 'this_week' => 0],
            'notices' => ['total' => 0, 'new_today' => 0],
            'imprisonment' => ['total' => 0, 'new_today' => 0],
            'heatmap' => [],
            'timeline' => [],
            'system_alerts' => [],
            'monthly_trends' => [],
            'revenue_comparison' => [],
            'status_distribution' => [],
            'most_used_services' => [],
            'internal_actions' => [],
            'weekly_activity' => [],
            'quick_stats' => [],
        ];
    }

    private function getEmployeeStats()
    {
        return Cache::remember('dashboard_employee_stats', 300, function () {
            $totalEmployees = Employee::count();

            $presentToday = (int) DB::table('z_k_data')
                ->whereDate('arrival_time', Carbon::today())
                ->selectRaw('count(distinct emp_id) as c')
                ->value('c');

            $activeEmployees = Employee::where('status', 'active')->count();
            $newEmployeesThisMonth = Employee::whereMonth('created_at', Carbon::now()->month)->count();

            return [
                'total' => $totalEmployees,
                'present_today' => $presentToday,
                'active' => $activeEmployees,
                'new_this_month' => $newEmployeesThisMonth,
                'attendance_rate' => $totalEmployees > 0 ? round(($presentToday / $totalEmployees) * 100, 1) : 0,
            ];
        });
    }

    private function getRequestStats()
    {
        return Cache::remember('dashboard_request_stats', 300, function () {
            $totalRequests = RequestModel::count();

            $pendingStatusId = \App\Models\RequestStatus::where('name', 'قيد الانتظار')->first()?->id;
            $pendingRequests = $pendingStatusId ? RequestModel::where('status_id', $pendingStatusId)->count() : 0;
            $urgentRequests = RequestModel::where('is_urgent', true)->count();
            $newToday = RequestModel::whereDate('created_at', Carbon::today())->count();

            return [
                'total' => $totalRequests,
                'pending' => $pendingRequests,
                'urgent' => $urgentRequests,
                'new_today' => $newToday,
                'completion_rate' => $totalRequests > 0 ? round((($totalRequests - $pendingRequests) / $totalRequests) * 100, 1) : 0,
            ];
        });
    }

    private function getCraftStats()
    {
        return Cache::remember('dashboard_craft_stats', 300, function () {
            $totalLicenses = CraftLicense::count();
            $activeLicenses = CraftLicense::where('status', 'active')->count();

            return [
                'total' => $totalLicenses,
                'active' => $activeLicenses,
                'expired' => 0,
                'renewal_pending' => 0,
                'revenue' => (float) (DB::table('payments')->sum('amount') ?? 0),
            ];
        });
    }

    private function getEngineeringStats()
    {
        return Cache::remember('dashboard_engineering_stats', 300, function () {
            $totalFiles = Engineering::count();
            $pendingPayments = Engineering::where('remaining_amount', '>', 0)->count();
            $completedFiles = Engineering::where('remaining_amount', '<=', 0)->count();

            return [
                'total' => $totalFiles,
                'active' => $totalFiles,
                'completed' => $completedFiles,
                'pending_payments' => $pendingPayments,
                'total_revenue' => (float) (DB::table('payment_engineerings')->sum('amount') ?? 0),
            ];
        });
    }

    private function getHolidayStats()
    {
        return Cache::remember('dashboard_holiday_stats', 300, function () {
            $pendingHolidays = EmployeeHoliday::where('status', 'pending')->count();
            $pendingPermissions = EmployeePermission::where('status', 'pending')->count();
            $approvedToday = EmployeeHoliday::where('status', 'accepted')
                ->whereDate('updated_at', Carbon::today())
                ->count();

            return [
                'pending_holidays' => $pendingHolidays,
                'pending_permissions' => $pendingPermissions,
                'approved_today' => $approvedToday,
            ];
        });
    }

    private function getNotificationStats()
    {
        return Cache::remember('dashboard_notification_stats', 300, function () {
            $totalNotifications = Notification::count();
            $unreadNotifications = Notification::whereNull('read_at')->count();
            $newToday = Notification::whereDate('created_at', Carbon::today())->count();

            return [
                'total' => $totalNotifications,
                'unread' => $unreadNotifications,
                'new_today' => $newToday,
            ];
        });
    }

    private function getReservationStats()
    {
        return Cache::remember('dashboard_reservation_stats', 300, function () {
            $total = Reservation::count();
            $today = Reservation::whereDate('reservation_date', Carbon::today())->count();
            $thisWeek = Reservation::whereBetween('reservation_date', [Carbon::today(), Carbon::today()->endOfWeek()])->count();

            return [
                'total' => $total,
                'today' => $today,
                'this_week' => $thisWeek,
            ];
        });
    }

    private function getNoticeStats()
    {
        return Cache::remember('dashboard_notice_stats', 300, function () {
            $total = Notice::count();
            $newToday = Notice::whereDate('created_at', Carbon::today())->count();

            return [
                'total' => $total,
                'new_today' => $newToday,
            ];
        });
    }

    private function getImprisonmentStats()
    {
        return Cache::remember('dashboard_imprisonment_stats', 300, function () {
            $total = ImprisonmentOrder::count();
            $newToday = ImprisonmentOrder::whereDate('created_at', Carbon::today())->count();

            return [
                'total' => $total,
                'new_today' => $newToday,
            ];
        });
    }

    private function getHeatmapData()
    {
        return Cache::remember('dashboard_heatmap_data', 300, function () {
            $departments = DB::table('departments')
                ->leftJoin('employees', 'departments.id', '=', 'employees.department_id')
                ->select('departments.name as area', DB::raw('COUNT(employees.id) as count'))
                ->groupBy('departments.id', 'departments.name')
                ->get();

            return $departments->map(function ($dept) {
                return [
                    'area' => $dept->area ?? '---',
                    'count' => (int) $dept->count,
                    'intensity' => min((int) $dept->count * 10, 100),
                ];
            });
        });
    }

    private function getMonthlyTrendsData()
    {
        return Cache::remember('dashboard_monthly_trends', 300, function () {
            $pendingStatusId = \App\Models\RequestStatus::where('name', 'قيد الانتظار')->first()?->id;
            $completedStatusId = \App\Models\RequestStatus::where('name', 'مكتمل')->first()?->id;

            $data = RequestModel::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month')
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN status_id = ? THEN 1 ELSE 0 END) as pending', [$pendingStatusId])
                ->selectRaw('SUM(CASE WHEN status_id = ? THEN 1 ELSE 0 END) as completed', [$completedStatusId])
                ->where('created_at', '>=', now()->subMonths(6))
                ->groupBy('month')
                ->orderBy('month')
                ->get()
                ->map(fn ($row) => [
                    'month' => $row->month,
                    'completed' => (int) ($row->completed ?? 0),
                    'pending' => (int) ($row->pending ?? 0),
                ])
                ->values()
                ->toArray();

            return $data;
        });
    }

    private function getRevenueComparisonData()
    {
        return Cache::remember('dashboard_revenue_comparison', 300, function () {
            $engineeringData = DB::table('payment_engineerings')
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month')
                ->selectRaw('SUM(amount) as engineering')
                ->where('status', 'active')
                ->where('created_at', '>=', now()->subMonths(6))
                ->groupBy('month')
                ->pluck('engineering', 'month')
                ->toArray();

            $craftData = DB::table('payments')
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month')
                ->selectRaw('SUM(amount) as craft')
                ->where('created_at', '>=', now()->subMonths(6))
                ->groupBy('month')
                ->pluck('craft', 'month')
                ->toArray();

            $months = [];
            for ($i = 5; $i >= 0; $i--) {
                $months[] = now()->subMonths($i)->format('Y-m');
            }

            $data = [];
            foreach ($months as $month) {
                $data[] = [
                    'month' => $month,
                    'engineering' => (float) ($engineeringData[$month] ?? 0),
                    'craft' => (float) ($craftData[$month] ?? 0),
                ];
            }

            return $data;
        });
    }

    private function getStatusDistributionData()
    {
        return Cache::remember('dashboard_status_distribution', 300, function () {
            $statusCounts = RequestModel::join('request_statuses', 'requests.status_id', '=', 'request_statuses.id')
                ->selectRaw('request_statuses.name as status, COUNT(*) as count')
                ->groupBy('request_statuses.id', 'request_statuses.name')
                ->get()
                ->map(fn ($row) => [
                    'status' => $row->status,
                    'count' => (int) $row->count,
                ])
                ->values()
                ->toArray();

            return $statusCounts;
        });
    }

    private function getMostUsedServicesData()
    {
        return Cache::remember('dashboard_most_used_services', 300, function () {
            return RequestModel::join('request_types', 'requests.request_type_id', '=', 'request_types.id')
                ->selectRaw('request_types.name as name, COUNT(*) as count')
                ->groupBy('request_types.id', 'request_types.name')
                ->orderByDesc('count')
                ->limit(5)
                ->get()
                ->map(fn ($row) => [
                    'service' => $row->name,
                    'count' => (int) $row->count,
                ])
                ->toArray();
        });
    }

    private function getInternalActionsData()
    {
        return Cache::remember('dashboard_internal_actions', 300, function () {
            // Placeholder for internal actions
            return [
                [
                    'action' => 'تحديث النظام',
                    'description' => 'تم تحديث قاعدة البيانات',
                    'time' => now()->subHours(2)->diffForHumans(),
                ],
                [
                    'action' => 'نسخ احتياطي',
                    'description' => 'تم إنشاء نسخة احتياطية',
                    'time' => now()->subHours(6)->diffForHumans(),
                ],
                [
                    'action' => 'صيانة مجدولة',
                    'description' => 'فحص دوري للنظام',
                    'time' => now()->subHours(12)->diffForHumans(),
                ],
            ];
        });
    }

    private function getWeeklyActivityData()
    {
        return Cache::remember('dashboard_weekly_activity', 300, function () {
            $days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            $data = [];

            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $dayIndex = $date->dayOfWeek === 0 ? 6 : $date->dayOfWeek - 1;
                $dayName = $days[$dayIndex];

                $data[] = [
                    'day' => $dayName,
                    'requests' => RequestModel::whereDate('created_at', $date)->count(),
                    'completed' => RequestModel::whereDate('updated_at', $date)->where('status_id', 2)->count(),
                ];
            }

            return $data;
        });
    }

    private function getQuickStatsData()
    {
        return Cache::remember('dashboard_quick_stats', 300, function () {
            return [
                'today_requests' => RequestModel::whereDate('created_at', today())->count(),
                'today_completed' => RequestModel::whereDate('updated_at', today())->where('status_id', 2)->count(),
                'pending_count' => RequestModel::where('status_id', 1)->count(),
                'avg_completion_time' => 2.5, // Placeholder: average days to complete
            ];
        });
    }

    private function getTimelineData()
    {
        if ($this->isDashboardAdmin()) {
            return Activity::with('causer')
                ->latest('created_at')
                ->limit(15)
                ->get()
                ->map(function (Activity $activity) {
                    $subjectLabel = $activity->subject_type
                        ? \App\Services\ModelAuditLabels::get($activity->subject_type)
                        : null;

                    return [
                        'type' => 'activity',
                        'title' => $activity->description ?: 'حركة مسجلة في النظام',
                        'description' => $subjectLabel
                            ? $subjectLabel . ($activity->subject_id ? ' رقم ' . $activity->subject_id : '')
                            : ($activity->log_name ?: 'النظام'),
                        'user' => $activity->causer?->name ?? 'النظام',
                        'time' => $activity->created_at?->diffForHumans(),
                        'sort_ts' => $activity->created_at?->timestamp ?? 0,
                        'priority' => 'normal',
                    ];
                })
                ->values();
        }

        // Keep timeline relatively cheap.
        // (This is called only after cache miss for the whole payload.)
        $items = collect();

        RequestModel::with(['creator:id,name'])
            ->select(['id', 'text', 'created_at', 'creator_id', 'is_urgent'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->each(function ($request) use ($items) {
                $items->push([
                    'type' => 'request',
                    'title' => 'طلب جديد',
                    'description' => Str::limit($request->text ?? '', 50),
                    'user' => $request->creator->name ?? 'النظام',
                    'time' => $request->created_at?->diffForHumans(),
                    'sort_ts' => $request->created_at?->timestamp ?? 0,
                    'priority' => $request->is_urgent ? 'high' : 'normal',
                ]);
            });

        EmployeeHoliday::with(['employee:id,name'])
            ->select(['id', 'employee_id', 'start_date', 'end_date', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->each(function ($holiday) use ($items) {
                $items->push([
                    'type' => 'holiday',
                    'title' => 'طلب إجازة',
                    'description' => ($holiday->employee->name ?? '') . ' - ' . ($holiday->start_date ?? '') . ' إلى ' . ($holiday->end_date ?? ''),
                    'user' => $holiday->employee->name ?? '---',
                    'time' => $holiday->created_at?->diffForHumans(),
                    'sort_ts' => $holiday->created_at?->timestamp ?? 0,
                    'priority' => 'normal',
                ]);
            });

        Reservation::select(['id', 'reservation_number', 'subject', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->each(function ($reservation) use ($items) {
                $items->push([
                    'type' => 'reservation',
                    'title' => 'حجز جديد',
                    'description' => ($reservation->reservation_number ?? '') . ' - ' . ($reservation->subject ?? ''),
                    'user' => 'النظام',
                    'time' => $reservation->created_at?->diffForHumans(),
                    'sort_ts' => $reservation->created_at?->timestamp ?? 0,
                    'priority' => 'normal',
                ]);
            });

        Notice::select(['id', 'notice_number', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->each(function ($notice) use ($items) {
                $items->push([
                    'type' => 'notice',
                    'title' => 'إخطار جديد',
                    'description' => $notice->notice_number ?? '---',
                    'user' => 'النظام',
                    'time' => $notice->created_at?->diffForHumans(),
                    'sort_ts' => $notice->created_at?->timestamp ?? 0,
                    'priority' => 'normal',
                ]);
            });

        return $items->sortByDesc('sort_ts')->values();
    }

    private function isDashboardAdmin(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'super-admin', 'super_user']) ?? false;
    }

    public function getLiveUpdates()
    {
        return response()->json([
            'timestamp' => now()->toISOString(),
            'updates' => [
                'new_requests' => RequestModel::whereDate('created_at', Carbon::today())->count(),
                'pending_tasks' => EmployeeHoliday::where('status', 'pending')->count() +
                    EmployeePermission::where('status', 'pending')->count(),
                'system_alerts' => $this->getSystemAlerts(),
            ],
        ]);
    }

    private function getSystemAlerts()
    {
        $alerts = collect();

        $expiredCount = CraftLicense::where('expiry_date', '<', Carbon::today())->count();
        if ($expiredCount > 0) {
            $alerts->push([
                'type' => 'warning',
                'message' => "يوجد {$expiredCount} رخصة منتهية الصلاحية",
                'action_url' => route('craft_licenses.index'),
            ]);
        }

        $pendingStatusId = \App\Models\RequestStatus::where('name', 'قيد الانتظار')->first()?->id;
        $urgentCount = $pendingStatusId
            ? RequestModel::where('is_urgent', true)->where('status_id', $pendingStatusId)->count()
            : 0;

        if ($urgentCount > 0) {
            $alerts->push([
                'type' => 'danger',
                'message' => "يوجد {$urgentCount} طلب عاجل في انتظار المعالجة",
                'action_url' => route('requests.index'),
            ]);
        }

        return $alerts;
    }
}
