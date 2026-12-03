<?php

namespace Tests\Feature;

use App\Jobs\GenerateCollectionReportExport;
use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;
use App\Models\CollectionReportExport;
use App\Models\Employee;
use App\Models\Mokalaf;
use App\Models\User;
use App\Services\CollectionReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CollectionReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_is_queued_generated_and_downloaded_by_its_owner(): void
    {
        Storage::fake('local');

        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Report export test category',
            'start_degree' => 'A',
            'end_degree' => 'Z',
            'basic_salary' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('jobs')->insert([
            'name' => 'Report export test job',
            'category_id' => $categoryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $employee = Employee::factory()->create();
        $user = User::create([
            'name' => 'Report Export Tester',
            'email' => 'report-export@example.com',
            'password' => Hash::make('password'),
            'employee_number' => 'REPORT-EXPORT-001',
            'employee_id' => $employee->id,
        ]);
        $user->givePermissionTo(Permission::findOrCreate('collection.view_reports', 'web'));

        $mokalaf = Mokalaf::factory()->create();
        $payment = CollectionPayment::create([
            'receipt_no' => 'REPORT-EXPORT-001',
            'mokalaf_id' => $mokalaf->id,
            'paid_at' => now(),
            'total' => 75,
            'discount_total' => 5,
            'method' => 'cash',
            'status' => 'posted',
        ]);
        CollectionPaymentItem::create([
            'payment_id' => $payment->id,
            'service_type' => 'property_tax',
            'amount' => 75,
            'discount' => 5,
        ]);

        $filters = [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
            'method' => 'cash',
            'service' => 'property_tax',
            'search' => '',
        ];

        $this->actingAs($user)
            ->post(route('collection.reports.export'), $filters)
            ->assertRedirect();

        $export = CollectionReportExport::query()->firstOrFail();
        $this->assertSame('queued', $export->status);
        $this->assertSame($filters['from'], $export->filters['from']);
        $this->assertSame($filters['to'], $export->filters['to']);
        $this->assertSame($filters['method'], $export->filters['method']);
        $this->assertSame($filters['service'], $export->filters['service']);
        $this->assertSame($filters['search'], $export->filters['search']);
        $this->assertDatabaseHas('collection_report_queue_jobs', [
            'queue' => 'default',
        ]);

        (new GenerateCollectionReportExport($export->id))->handle(app(CollectionReportExportService::class));
        $export->refresh();

        $this->assertSame('completed', $export->status);
        Storage::disk('local')->assertExists($export->file_path);

        $this->get(route('collection.reports'))
            ->assertOk()
            ->assertSee('جاهز للتنزيل');
        $this->get(route('collection.reports.exports.download', $export))
            ->assertDownload($export->file_name);

        $otherUser = User::create([
            'name' => 'Another Report Viewer',
            'email' => 'another-report-viewer@example.com',
            'password' => Hash::make('password'),
            'employee_number' => 'REPORT-EXPORT-002',
            'employee_id' => $employee->id,
        ]);
        $otherUser->givePermissionTo(Permission::findOrCreate('collection.view_reports', 'web'));

        $this->actingAs($otherUser)
            ->get(route('collection.reports.exports.download', $export))
            ->assertNotFound();
    }
}
