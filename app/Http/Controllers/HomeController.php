<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Job;
use App\Models\Section;
use App\Models\ZKData;
use App\Models\EmployeeHoliday;
use App\Models\EmployeePermission;
use App\Models\CraftLicense;
use App\Models\Vehicle;
use App\Models\Engineering;
use App\Models\PaymentEngineering;
use App\Models\Payment;
use App\Models\Request as RequestModel;
use App\Models\RequestStatus;
use App\Models\Reservation;
use App\Models\Notice;
use App\Models\ImprisonmentOrder;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /* =====================================================================
     |  Helpers
     | ===================================================================== */

    /**
     * Last $n calendar months (oldest first), each at the start of its month.
     * Using startOfMonth() avoids Carbon's month-overflow bug (e.g. 31 Dec - 1 month).
     */
    private function lastMonths(int $n)
    {
        $start = now()->startOfMonth();

        return collect(range($n - 1, 0))->map(fn ($i) => $start->copy()->subMonths($i));
    }

    /* =====================================================================
     |  KPIs (shared cache; permission filtering happens later)
     | ===================================================================== */

    private function buildStats(): array
    {
        return Cache::remember('dashboard_stats_v6', 30, function () {
            $pendingStatusId = RequestStatus::where('name', 'قيد الانتظار')->value('id');

            return [
                'employees_count' => Employee::count(),
                'departments_count' => Department::count(),
                'sections_count' => Section::count(),
                'jobs_count' => Job::count(),
                'craft_licenses_count' => CraftLicense::count(),
                'vehicles_count' => Vehicle::count(),
                'engineering_count' => Engineering::count(),
                'engineering_payments_count' => PaymentEngineering::where('status', 'active')->count(),
                'engineering_revenue' => (float) PaymentEngineering::where('status', 'active')->sum('amount'),
                'pending_payments' => Engineering::where('remaining_amount', '>', 0)->count(),
                'craft_payments_count' => Payment::count(),
                'craft_revenue' => (float) Payment::sum('amount'),
                'unpaid_licenses' => CraftLicense::where('remaining', '>', 0)->count(),
                'requests_count' => RequestModel::count(),
                'pending_requests_count' => $pendingStatusId
                    ? RequestModel::where('status_id', $pendingStatusId)->count()
                    : 0,
                'reservations_count' => Reservation::count(),
                'notices_count' => Notice::count(),
                'imprisonment_orders_count' => ImprisonmentOrder::count(),
                // Distinct employees who checked in today (not raw punches)
                'today_attendance' => ZKData::whereDate('arrival_time', today())->distinct()->count('emp_id'),
                'pending_holidays' => EmployeeHoliday::where('status', 'pending')->count(),
                'pending_permissions' => EmployeePermission::where('status', 'pending')->count(),
            ];
        });
    }

    /* =====================================================================
     |  Charts
     | ===================================================================== */

    /** Attendance for the last 7 days (distinct employees per day, missing days = 0). */
    private function getAttendanceData(): array
    {
        return Cache::remember('attendance_chart_v5', 60, function () {
            $from = today()->subDays(6);

            $rows = ZKData::selectRaw('DATE(arrival_time) as d, COUNT(DISTINCT emp_id) as cnt, COALESCE(SUM(late_minutes), 0) as late')
                ->where('arrival_time', '>=', $from)
                ->groupBy('d')
                ->get()
                ->keyBy('d');

            return collect(range(0, 6))->map(function ($i) use ($from, $rows) {
                $day = $from->copy()->addDays($i);
                $r = $rows->get($day->toDateString());

                return [
                    'date' => $day->format('m/d'),
                    'count' => (int) ($r->cnt ?? 0),
                    'total_late' => (int) ($r->late ?? 0),
                ];
            })->all();
        });
    }

    /** Employees per department (unassigned employees grouped explicitly). */
    private function getDepartmentData(): array
    {
        return Cache::remember('dept_distribution_v3', 60, function () {
            return Employee::query()
                ->leftJoin('departments', function ($join) {
                    $join->on('departments.id', '=', 'employees.department_id')
                        ->whereNull('departments.deleted_at');
                })
                ->selectRaw("CASE
                    WHEN employees.department_id IS NULL OR departments.id IS NULL THEN 'غير محدد'
                    ELSE departments.name
                END AS name")
                ->selectRaw('COUNT(employees.id) AS employees_count')
                ->groupByRaw("CASE
                    WHEN employees.department_id IS NULL OR departments.id IS NULL THEN 'غير محدد'
                    ELSE departments.name
                END, employees.department_id, departments.id")
                ->get()
                ->map(fn ($row) => [
                    'name' => (string) $row->name,
                    'employees_count' => (int) $row->employees_count,
                ])
                ->filter(fn ($row) => $row['employees_count'] > 0)
                ->values()
                ->toArray();
        });
    }

    /** Completed vs pending requests per month (last 6 months, gaps filled). */
    private function getMonthlyTransactionsData(): array
    {
        return Cache::remember('monthly_transactions_v3', 60, function () {
            $pendingId = RequestStatus::where('name', 'قيد الانتظار')->value('id');
            $completedId = RequestStatus::where('name', 'مكتمل')->value('id');
            $months = $this->lastMonths(6);

            $rows = RequestModel::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as m')
                ->selectRaw('SUM(CASE WHEN status_id = ? THEN 1 ELSE 0 END) as pending', [$pendingId])
                ->selectRaw('SUM(CASE WHEN status_id = ? THEN 1 ELSE 0 END) as completed', [$completedId])
                ->where('created_at', '>=', $months->first())
                ->groupBy('m')
                ->get()
                ->keyBy('m');

            return $months->map(fn ($m) => [
                'month' => $m->translatedFormat('F'),
                'completed' => (int) ($rows[$m->format('Y-m')]->completed ?? 0),
                'pending' => (int) ($rows[$m->format('Y-m')]->pending ?? 0),
            ])->all();
        });
    }

    /** Monthly revenues (engineering + craft), last 6 months, gaps filled. */
    private function getMonthlyRevenuesData(): array
    {
        return Cache::remember('monthly_revenues_v3', 60, function () {
            $months = $this->lastMonths(6);
            $from = $months->first();

            $engineeringData = PaymentEngineering::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(amount) as total')
                ->where('status', 'active')
                ->where('created_at', '>=', $from)
                ->groupBy('month')
                ->pluck('total', 'month');

            $craftData = Payment::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(amount) as total')
                ->where('created_at', '>=', $from)
                ->groupBy('month')
                ->pluck('total', 'month');

            return $months->map(fn ($m) => [
                'month' => $m->translatedFormat('F'),
                'engineering' => (float) ($engineeringData[$m->format('Y-m')] ?? 0),
                'craft' => (float) ($craftData[$m->format('Y-m')] ?? 0),
            ])->all();
        });
    }

    /**
     * Collected vs remaining amounts per file type.
     * (Real data only - the 'revenue' / 'expense' keys are kept so the front-end contract is unchanged:
     *  revenue = collected, expense = remaining.)
     */
    private function getRevenueExpensesData(): array
    {
        return Cache::remember('collected_vs_remaining_v1', 60, function () {
            return [
                [
                    'category' => 'هندسية',
                    'revenue' => (float) PaymentEngineering::where('status', 'active')->sum('amount'),
                    'expense' => (float) Engineering::sum('remaining_amount'),
                ],
                [
                    'category' => 'حرفية',
                    'revenue' => (float) Payment::sum('amount'),
                    'expense' => (float) CraftLicense::sum('remaining'),
                ],
            ];
        });
    }

    /** Requests by status. */
    private function getStatusDistributionData(): array
    {
        return Cache::remember('status_distribution_v2', 60, function () {
            return RequestModel::join('request_statuses', 'requests.status_id', '=', 'request_statuses.id')
                ->selectRaw('request_statuses.name as status, COUNT(*) as count')
                ->groupBy('request_statuses.id', 'request_statuses.name')
                ->get()
                ->map(fn ($row) => [
                    'status' => $row->status,
                    'count' => (int) $row->count,
                ])
                ->values()
                ->toArray();
        });
    }

    /** Employees by status. */
    private function getEmployeeStatusData(): array
    {
        return Cache::remember('employee_status_distribution', 60, function () {
            return Employee::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get()
                ->map(fn ($row) => [
                    'status' => $row->status ?? 'غير محدد',
                    'count' => (int) $row->count,
                ])
                ->values()
                ->toArray();
        });
    }

    /** Today's attendance rate per department (2 queries, no N+1). */
    private function getDepartmentPerformanceData(): array
    {
        return Cache::remember('department_performance_v2', 60, function () {
            $present = ZKData::join('employees', 'z_k_data.emp_id', '=', 'employees.id')
                ->whereDate('z_k_data.arrival_time', today())
                ->selectRaw('employees.department_id, COUNT(DISTINCT z_k_data.emp_id) as present')
                ->groupBy('employees.department_id')
                ->pluck('present', 'department_id');

            return Department::withCount('employees')
                ->whereHas('employees')
                ->get()
                ->map(fn ($d) => [
                    'department' => $d->name,
                    'employees' => $d->employees_count,
                    'attendance_rate' => $d->employees_count > 0
                        ? round(min(100, ($present[$d->id] ?? 0) / $d->employees_count * 100), 1)
                        : 0,
                ])
                ->sortByDesc('attendance_rate')
                ->take(5)
                ->values()
                ->all();
        });
    }

    /** Request types distribution. */
    private function getRequestTypesData(): array
    {
        return Cache::remember('request_types_distribution', 60, function () {
            return RequestModel::join('request_types', 'requests.request_type_id', '=', 'request_types.id')
                ->selectRaw('request_types.name as type, COUNT(*) as count')
                ->groupBy('request_types.id', 'request_types.name')
                ->orderByDesc('count')
                ->limit(8)
                ->get()
                ->map(fn ($row) => [
                    'type' => $row->type,
                    'count' => (int) $row->count,
                ])
                ->values()
                ->toArray();
        });
    }

    /** Requests per month for the last 12 months (gaps filled with 0). */
    private function getRequestTrendsData(): array
    {
        return Cache::remember('request_trends_v2', 60, function () {
            $months = $this->lastMonths(12);

            $rows = RequestModel::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as m, COUNT(*) as cnt')
                ->where('created_at', '>=', $months->first())
                ->groupBy('m')
                ->pluck('cnt', 'm');

            return $months->map(fn ($m) => [
                'period' => $m->format('Y/m'),
                'count' => (int) ($rows[$m->format('Y-m')] ?? 0),
            ])->all();
        });
    }

    /* =====================================================================
     |  Feeds
     | ===================================================================== */

    private function getMostUsedServices()
    {
        return RequestModel::join('request_types', 'requests.request_type_id', '=', 'request_types.id')
            ->selectRaw('request_types.name as name, COUNT(*) as count')
            ->groupBy('request_types.id', 'request_types.name')
            ->orderByDesc('count')
            ->limit(5)
            ->get();
    }

    /**
     * No real source yet (e.g. an activity log) - return an empty collection so the panel is hidden
     * instead of showing fake records. Replace with a real query when available.
     */
    private function getInternalActions()
    {
        return collect();
    }

    /** Latest notifications of the current user (standard Laravel database notifications). */
    private function getLatestNotifications()
    {
        return auth()->user()->notifications()->latest()->take(5)->get();
    }

    /* =====================================================================
     |  Pages
     | ===================================================================== */

    public function index()
    {
        $sections = $this->getDashboardSections();
        $stats = $this->buildStats();

        $employeesVisible = $sections['index_employees'] ?? false;
        $zkVisible = $sections['index_zk'] ?? false;
        $requestsVisible = $sections['index_requests'] ?? false;
        $engVisible = $sections['index_engineerings'] ?? false;
        $craftVisible = $sections['index_craft_licenses'] ?? false;
        $financeVisible = $engVisible || $craftVisible;

        return view('home', [
            'dashboardSections' => $sections,
            'stats' => $stats,

            // Charts
            'attendance_data' => $zkVisible ? $this->getAttendanceData() : [],
            'dept_distribution' => $employeesVisible ? $this->getDepartmentData() : [],
            'monthly_transactions' => $requestsVisible ? $this->getMonthlyTransactionsData() : [],
            'status_distribution' => $requestsVisible ? $this->getStatusDistributionData() : [],
            'request_types' => $requestsVisible ? $this->getRequestTypesData() : [],
            'request_trends' => $requestsVisible ? $this->getRequestTrendsData() : [],
            'monthly_revenues' => $financeVisible ? $this->getMonthlyRevenuesData() : [],
            'revenue_expenses' => $financeVisible ? $this->getRevenueExpensesData() : [],
            'employee_status' => $employeesVisible ? $this->getEmployeeStatusData() : [],
            'dept_performance' => ($employeesVisible && $zkVisible) ? $this->getDepartmentPerformanceData() : [],

            // Feeds (queried only when permitted)
            'latest_employees' => $employeesVisible
                ? Employee::with('job')->latest()->take(5)->get()
                : collect(),
            'latest_holidays' => ($sections['index_employee_holiday'] ?? false)
                ? EmployeeHoliday::with(['employee', 'holiday'])->latest()->take(5)->get()
                : collect(),
            'latest_engineering_files' => $engVisible
                ? Engineering::latest()->take(5)->get()
                : collect(),
            'latest_craft_licenses' => $craftVisible
                ? CraftLicense::latest()->take(5)->get()
                : collect(),
            'latest_requests' => $requestsVisible
                ? RequestModel::with(['creator', 'status', 'requestType'])->latest()->take(5)->get()
                : collect(),
            'most_used_services' => $requestsVisible ? $this->getMostUsedServices() : collect(),
            'internal_actions' => $this->getInternalActions(),
            'latest_notifications' => ($sections['index_notifications'] ?? false)
                ? $this->getLatestNotifications()
                : collect(),
        ]);
    }

    /**
     * Live dashboard stats for AJAX polling.
     * Permission filtering is applied per request, same rules as index().
     */
    public function stats()
    {
        $sections = $this->getDashboardSections();
        $stats = $this->buildStats();

        $permissionMap = [
            'employees_count' => 'index_employees',
            'today_attendance' => 'index_zk',
            'pending_holidays' => 'index_employee_holiday',
            'pending_permissions' => 'index_EmployeePermissions',
            'jobs_count' => 'index_jobs',
            'vehicles_count' => 'index_vehicle',
            'departments_count' => 'index_departments',
            'sections_count' => 'index_sections',
            'engineering_count' => 'index_engineerings',
            'engineering_payments_count' => 'index_engineerings',
            'engineering_revenue' => 'index_engineerings',
            'pending_payments' => 'index_engineerings',
            'craft_licenses_count' => 'index_craft_licenses',
            'craft_payments_count' => 'index_craft_licenses',
            'craft_revenue' => 'index_craft_licenses',
            'unpaid_licenses' => 'index_craft_licenses',
            'requests_count' => 'index_requests',
            'pending_requests_count' => 'index_requests',
            'reservations_count' => 'index_reservations',
            'notices_count' => 'index_notices',
            'imprisonment_orders_count' => 'index_imprisonment_orders',
        ];

        $kpis = [];
        foreach ($permissionMap as $key => $permission) {
            if ($sections[$permission] ?? false) {
                $kpis[$key] = $stats[$key] ?? 0;
            }
        }

        $employeesVisible = $sections['index_employees'] ?? false;
        $zkVisible = $sections['index_zk'] ?? false;
        $requestsVisible = $sections['index_requests'] ?? false;
        $engVisible = $sections['index_engineerings'] ?? false;
        $craftVisible = $sections['index_craft_licenses'] ?? false;
        $financeVisible = $engVisible || $craftVisible;

        if ($financeVisible) {
            $kpis['visible_revenue_total'] =
                ($engVisible ? (float) ($stats['engineering_revenue'] ?? 0) : 0) +
                ($craftVisible ? (float) ($stats['craft_revenue'] ?? 0) : 0);
        }

        $response = [
            'kpis' => $kpis,
            'attendance' => $zkVisible ? $this->getAttendanceData() : [],
            'departments' => $employeesVisible ? $this->getDepartmentData() : [],
            'monthly_transactions' => $requestsVisible ? $this->getMonthlyTransactionsData() : [],
            'monthly_revenues' => $financeVisible ? $this->getMonthlyRevenuesData() : [],
            'revenue_expenses' => $financeVisible ? $this->getRevenueExpensesData() : [],
            'status_distribution' => $requestsVisible ? $this->getStatusDistributionData() : [],
            'employee_status' => $employeesVisible ? $this->getEmployeeStatusData() : [],
            'dept_performance' => ($employeesVisible && $zkVisible) ? $this->getDepartmentPerformanceData() : [],
            'request_types' => $requestsVisible ? $this->getRequestTypesData() : [],
            'request_trends' => $requestsVisible ? $this->getRequestTrendsData() : [],
            'server_time' => now()->format('h:i:s A'),
        ];

        return response()->json($response)->header('Cache-Control', 'no-store');
    }

    /**
     * Dashboard sections permission map (mirrors HomeDashboardComposer).
     */
    private function getDashboardSections(): array
    {
        $user = auth()->user();
        if ($user === null) {
            return [];
        }

        $permissions = [
            'index_employees' => 'index employees',
            'index_zk' => 'index zk',
            'index_employee_holiday' => 'index employee_holiday',
            'index_EmployeePermissions' => 'index EmployeePermissions',
            'index_jobs' => 'index jobs',
            'index_vehicle' => 'index vehicle',
            'index_departments' => 'index departments',
            'index_sections' => 'index sections',
            'index_engineerings' => 'index engineerings',
            'export_engineerings' => 'export engineerings',
            'index_craft_licenses' => 'index craft_licenses',
            'export_craft_licenses' => 'export craft_licenses',
            'index_requests' => 'index requests',
            'index_reservations' => 'index reservations',
            'index_notices' => 'index notices',
            'index_imprisonment_orders' => 'index imprisonment_orders',
            'index_notifications' => 'index notifications',
            'create_craft_licenses' => 'create craft_licenses',
            'index_employee_reports' => 'index employee_reports',
            'store_requests' => 'store requests',
        ];

        $sections = [];
        foreach ($permissions as $key => $permission) {
            $sections[$key] = $user->can($permission);
        }

        return $sections;
    }

    public function zk()
    {
        $logs = ZKData::with('employee.employee')->latest('arrival_time')->paginate(10);

        return view('attendance.index', compact('logs'));
    }

    public function getSectionsList($id)
    {
        $department = Department::findOrFail($id);

        $options = '<option value="">إختر</option>';
        foreach ($department->sections as $section) {
            $options .= '<option value="' . $section->id . '">' . e($section->name) . '</option>';
        }

        return response()->json(['options' => $options]);
    }

    public function get_branches_list($id)
    {
        $section = Section::findOrFail($id);

        $options = '<option value="">إختر</option>';
        foreach ($section->branches as $branch) {
            $options .= '<option value="' . $branch->id . '">' . e($branch->name) . '</option>';
        }

        return response()->json(['options' => $options]);
    }
}