<?php

namespace Tests\Feature;

use App\Models\CollectionCharge;
use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;
use App\Models\Employee;
use App\Models\Mokalaf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CollectionDashboardArrearsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_arrears_and_aging_buckets(): void
    {
        Cache::flush();
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Collection test category',
            'start_degree' => 'A',
            'end_degree' => 'Z',
            'basic_salary' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('jobs')->insert([
            'name' => 'Collection test job',
            'category_id' => $categoryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $employee = Employee::factory()->create();
        $user = User::create([
            'name' => 'Collection Dashboard Tester',
            'email' => 'collection-dashboard@example.com',
            'password' => Hash::make('password'),
            'employee_number' => 'COLLECTION-TEST-001',
            'employee_id' => $employee->id,
        ]);
        $user->givePermissionTo(Permission::findOrCreate('collection.view', 'web'));

        $cases = [
            ['balance' => 100, 'days_since_payment' => null, 'status' => null],
            ['balance' => 75, 'days_since_payment' => 10, 'status' => 'posted'],
            ['balance' => 50, 'days_since_payment' => 45, 'status' => 'posted'],
            ['balance' => 25, 'days_since_payment' => 75, 'status' => 'posted'],
            ['balance' => 40, 'days_since_payment' => 2, 'status' => 'pending_approval'],
        ];

        foreach ($cases as $index => $case) {
            $mokalaf = Mokalaf::factory()->create();
            $chargeAmount = $index === 4 ? 40 : 100;
            CollectionCharge::create([
                'mokalaf_id' => $mokalaf->id,
                'service_type' => 'property_tax',
                'amount' => $chargeAmount,
                'kind' => 'opening',
                'period_date' => today()->toDateString(),
            ]);

            if ($case['days_since_payment'] === null) {
                continue;
            }

            $paidAmount = $chargeAmount - $case['balance'];
            $payment = CollectionPayment::create([
                'receipt_no' => 'ARREARS-'.$index,
                'mokalaf_id' => $mokalaf->id,
                'paid_at' => now()->subDays($case['days_since_payment']),
                'total' => $paidAmount,
                'method' => 'cash',
                'status' => $case['status'],
            ]);
            CollectionPaymentItem::create([
                'payment_id' => $payment->id,
                'service_type' => 'property_tax',
                'amount' => $paidAmount,
            ]);
        }

        $this->actingAs($user)
            ->get(route('collection.dashboard'))
            ->assertOk()
            ->assertViewHas('arrearsStats', function (array $stats): bool {
                $this->assertSame(5, $stats['total_mokalafs_with_arrears']);
                $this->assertSame(290.0, $stats['total_arrears']);
                $this->assertSame([
                    '1-30_days' => 75.0,
                    '31-60_days' => 50.0,
                    '61-90_days' => 25.0,
                    '90+_days' => 140.0,
                ], $stats['by_delay_period']);

                return true;
            });
    }
}
