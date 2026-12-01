<?php
namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDependent;
use App\Models\EmployeeJobHistory;
use App\Models\EmployeeJobInfo;
use App\Models\User;
use App\Support\DependentLifeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class EmployeeJobInfoController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:index job_info', ['only' => ['index']]);
        $this->middleware('permission:store job_info', ['only' => ['store', 'syncRelatedData']]);
        $this->middleware('permission:update job_info', ['only' => ['update']]);
        $this->middleware('permission:delete job_info', ['only' => ['destroy']]);
    }
    public function index()
    {
        $jobinfos  = EmployeeJobInfo::with('employee')->paginate(10);
        $employees = Employee::get(['id', 'name']);
        return view(
            'employee.jobinfo',
            compact('jobinfos', 'employees')
        );
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'emp_number'                 => 'required|unique:employee_job_infos,emp_number',
            'employee_id'                => 'required',
            'work_start_date'            => 'required',
            'ministry_date_appointment'  => 'required',
            'type'                       => 'required',
            'ministry_installation_date' => 'required',
            'current_job'                => 'required',
            'note'                       => 'nullable',
        ], [
            'required'      => __('required'),
            'validate_file' => __('validate_file'),
            'mimes'         => __('mimes'),
            'string'        => __('string'),
            'regex'         => __('regex'),
            'numeric'       => __('numeric'),
        ]);
        $inserted = EmployeeJobInfo::create($validatedData);

        $inserted->shifts()->attach($request->shift_ids);

        $job_info = EmployeeJobInfo::where('employee_id', $inserted->employee_id)
            ->first('ministry_installation_date');

        $employee = Employee::where('id', $inserted->employee_id)
            ->first();
        
        // Log activity
        activity()
            ->performedOn($inserted)
            ->causedBy(auth()->user())
            ->log('تم إضافة بيانات وظيفية للموظف: ' . $employee->name);

        $ministryInstallationDate = date('Y-m-d', strtotime($job_info->ministry_installation_date));
        $today                    = date('Y-m-d');
        $diff                     = abs(strtotime($today) - strtotime($ministryInstallationDate));
        $yearsOfService           = floor($diff / (60 * 60 * 24 * 365));

        $birthdate = date('Y-m-d', strtotime($employee->birthdate));
        $today     = date('Y-m-d');

        $diff = abs(strtotime($today) - strtotime($birthdate));
        $age  = floor($diff / (60 * 60 * 24 * 365));

        $vacationDays                   = ($age >= 50 && $yearsOfService >= 15) ? 35 : 30;
        $validatedData['vacation_days'] = $vacationDays;
        $inserted->update([
            'vacation_days'  => $vacationDays,
            "current_degree" => $employee->job->category->start_degree,
        ]);

        User::updateOrCreate(
            ['employee_id' => $inserted->employee_id],
            [
                'name'            => $employee->name,
                'email'           => $employee->email ?? $inserted->emp_number . '@jabalia.gov.ps',
                'employee_number' => $inserted->emp_number,
                'password'        => Hash::make($inserted->emp_number),
            ]
        );

        $this->createDependentsIfMissing($employee);
        $this->createJobHistoryIfMissing($employee);

        return redirect()->back()
            ->with('success', __('saved successfully'));
    }

    public function update(Request $request, $id)
    {
        $jobinfo       = EmployeeJobInfo::findOrfail($id);
        $validatedData = $request->validate([
            'emp_number'                 => 'required|unique:employee_job_infos,emp_number,' . $id,
            'employee_id'                => 'required',
            'work_start_date'            => 'required',
            'ministry_date_appointment'  => 'required',
            'type'                       => 'required',
            'ministry_installation_date' => 'required',
            'current_job'                => 'required',
            'note'                       => 'nullable',
        ], [
            'required'      => __('required'),
            'validate_file' => __('validate_file'),
            'mimes'         => __('mimes'),
            'string'        => __('string'),
            'regex'         => __('regex'),
            'numeric'       => __('numeric'),
        ]);

        $jobinfo->update($validatedData);
        $jobinfo->shifts()->sync($request->shift_ids);

        $employee     = Employee::where('id', $jobinfo->employee_id)->first();
        
        // Log activity
        activity()
            ->performedOn($jobinfo)
            ->causedBy(auth()->user())
            ->log('تم تعديل بيانات وظيفية للموظف: ' . $employee->name);
        User::updateOrCreate(
            ['employee_id' => $jobinfo->employee_id],
            [
                'name'            => $employee->name,
                'email'           => $employee->email ?? $jobinfo->emp_number . '@jabalia.gov.ps',
                'employee_number' => $jobinfo->emp_number,
            ]
        );

        $this->createDependentsIfMissing($employee);
        $this->createJobHistoryIfMissing($employee);

        return redirect()->back()
            ->with('success', __('updated successfully'));
    }

    protected function createJobHistory(Employee $employee): void
    {
        $category = $employee->job->category;

        EmployeeJobHistory::create([
            'type'          => 'assigned',
            'status'        => 'Active',
            'employee_id'   => $employee->id,
            'job'           => $employee->job->name,
            'category'      => optional($category)->name,
            'degree'        => optional($category)->start_degree,
            'section'       => $employee->section?->name,
            'department'    => $employee->department?->name,
            'branch'        => $employee->branch?->name,
            'bonus_percent' => optional($category)->bonus_percent ?? '0',
            'date'          => now()->format('Y-m-d'),
        ]);
    }

    public function createDependentsIfMissing(Employee $employee, bool $updateExistingOnly = false): array
    {
        $summary = ['employee_status_updated' => false, 'dependents_created' => 0, 'dependents_updated' => 0, 'errors' => 0];
        if (empty($employee->czn_id)) {
            return $summary;
        }

        try {
            $citizenController = app(CitizenController::class);
            $apiRequest = Request::create('/', 'GET', ['czn_id' => $employee->czn_id]);
            $accessToken = null;
            $citizenRecord = $citizenController->getCitizenDataForSync($employee->czn_id, $apiRequest, $accessToken);
        } catch (\Throwable $e) {
            Log::warning("EmployeeJobInfoController: failed to fetch citizen relations", [
                'employee_id' => $employee->id,
                'czn_id'      => $employee->czn_id,
                'error'       => $e->getMessage(),
            ]);
            $summary['errors']++;
            return $summary;
        }

        if (! is_array($citizenRecord)) {
            $summary['errors']++;
            return $summary;
        }

        $summary['employee_status_updated'] = $this->syncLifeStatus($employee, $citizenRecord['basic'] ?? []);
        $relativesData = $citizenRecord['relatives'] ?? [];

        if (empty($relativesData) || ! is_array($relativesData)) {
            return $summary;
        }

        foreach ($relativesData as $relative) {
            $relativeCzn = $relative['IDNO_RELATIVE'] ?? '';

            // Skip if czn_id is empty
            if (empty($relativeCzn)) {
                continue;
            }

            // Match each relative by national ID before refreshing their citizen data.
            $dependent = EmployeeDependent::withTrashed()
                ->where('employee_id', $employee->id)
                ->where('czn_id', $relativeCzn)
                ->first();

            // Do not recreate a relative that was deliberately soft-deleted.
            if ($dependent?->trashed()) {
                continue;
            }

            if ($updateExistingOnly && ! $dependent) {
                continue;
            }

            try {
                $dependentRecord = $citizenController->getCitizenDataForSync($relativeCzn, $apiRequest, $accessToken);
            } catch (\Throwable $e) {
                Log::warning('EmployeeJobInfoController: failed to fetch dependent life status', [
                    'employee_id' => $employee->id,
                    'error' => $e->getMessage(),
                ]);
                $dependentRecord = null;
                $summary['errors']++;
            }

            $relativeAttributes = $this->dependentAttributesFromRelative($relative, (string) $relativeCzn);
            $lifeStatusAttributes = DependentLifeStatus::attributesFromCitizenBasic($dependentRecord['basic'] ?? []);

            if ($dependent) {
                $updates = array_merge($relativeAttributes, $lifeStatusAttributes);
                $changes = [];
                foreach ($updates as $key => $value) {
                    if ($value !== null && $value !== '' && $dependent->getAttribute($key) != $value) {
                        $changes[$key] = $value;
                    }
                }
                if ($changes) {
                    $dependent->update($changes);
                    $summary['dependents_updated']++;
                }
                continue;
            }

            EmployeeDependent::create(array_merge($relativeAttributes, [
                'status'      => 'Active',
                'employee_id' => $employee->id,
            ], $lifeStatusAttributes));
            $summary['dependents_created']++;
        }

        return $summary;
    }

    protected function dependentAttributesFromRelative(array $relative, string $cznId): array
    {
        $socialStatus = $relative['SOCIAL_STATUS']
            ?? $relative['SOCIAL_STATUS_DESC']
            ?? $relative['social_status']
            ?? $relative['socialStatus']
            ?? $relative['SOCIALSTATUS']
            ?? $relative['MARITAL_STATUS']
            ?? $relative['marital_status']
            ?? null;

        $birth = $relative['BIRTH_DT'] ?? null;
        if ($birth) {
            try {
                $birth = preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', (string) $birth)
                    ? \Carbon\Carbon::createFromFormat('d/m/Y', $birth)->toDateString()
                    : \Carbon\Carbon::parse($birth)->toDateString();
            } catch (\Throwable $e) {
                $birth = null;
            }
        }

        return array_filter([
            'name' => $relative['FULLNAME'] ?? null,
            'czn_id' => $cznId,
            'gender' => $relative['SEX'] ?? null,
            'birth' => $birth,
            'relation' => $relative['RELATIVE_DESC'] ?? null,
            'social_status' => $socialStatus,
        ], fn ($value) => $value !== null && $value !== '');
    }

    protected function syncLifeStatus(Model $model, array $basic): bool
    {
        $attributes = DependentLifeStatus::attributesFromCitizenBasic($basic);
        $updates = [];

        foreach ($attributes as $key => $value) {
            if ($model->getAttribute($key) !== $value) {
                $updates[$key] = $value;
            }
        }

        if ($updates) {
            $model->update($updates);
            return true;
        }

        return false;
    }

    public function createUserIfMissing(Employee $employee): void
    {
        $jobInfo = $employee->EmployeeJobInfo;

        if (! $jobInfo) {
            return;
        }

        // Check if another user already holds this employee_number
        $existingWithSameNumber = User::where('employee_number', $jobInfo->emp_number)
            ->where('employee_id', '!=', $employee->id)
            ->exists();

        if ($existingWithSameNumber) {
            Log::warning('createUserIfMissing: duplicate employee_number, skipping', [
                'employee_id'     => $employee->id,
                'employee_number' => $jobInfo->emp_number,
            ]);
            return;
        }

        User::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'name'            => $employee->name,
                'email'           => $employee->email ?? $jobInfo->emp_number . '@jabalia.gov.ps',
                'employee_number' => $jobInfo->emp_number,
                'password'        => \Illuminate\Support\Facades\Hash::make($jobInfo->emp_number),
            ]
        );
    }

    public function createJobHistoryIfMissing(Employee $employee): void
    {
        if ($employee->employeeJobHistories()->exists()) {
            return;
        }

        $employee->load(['job.category', 'section', 'department', 'branch']);
        $category = $employee->job->category;

        EmployeeJobHistory::create([
            'type'          => 'assigned',
            'status'        => 'Active',
            'employee_id'   => $employee->id,
            'job'           => $employee->job->name,
            'category'      => optional($category)->name,
            'degree'        => optional($category)->start_degree,
            'section'       => $employee->section?->name,
            'department'    => $employee->department?->name,
            'branch'        => $employee->branch?->name,
            'bonus_percent' => optional($category)->bonus_percent ?? '0',
            'date'          => now()->format('Y-m-d'),
        ]);
    }

    public function syncRelatedData(Employee $employee)
    {
        $this->createDependentsIfMissing($employee);
        $this->createJobHistoryIfMissing($employee);

        return redirect()->back()
            ->with('success', __('Related data synchronized successfully'));
    }

    public function destroy($id)
    {
        $jobinfo = EmployeeJobInfo::findOrfail($id);
        $employee = Employee::where('id', $jobinfo->employee_id)->first();
        
        // Log activity before delete
        activity()
            ->performedOn($jobinfo)
            ->causedBy(auth()->user())
            ->log('تم حذف بيانات وظيفية للموظف: ' . $employee->name);
        
        $jobinfo->delete();
        return redirect()->route('jobinfo.index')
            ->with('success', __('deleted successfully'));
    }
}
