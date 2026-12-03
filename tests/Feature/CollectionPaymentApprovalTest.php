<?php

namespace Tests\Feature;

use App\Models\CollectionPayment;
use App\Models\Employee;
use App\Models\Mokalaf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CollectionPaymentApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejection_only_cancels_payments_pending_approval(): void
    {
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Payment approval test category',
            'start_degree' => 'A',
            'end_degree' => 'Z',
            'basic_salary' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('jobs')->insert([
            'name' => 'Payment approval test job',
            'category_id' => $categoryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $employee = Employee::factory()->create();
        $approver = User::create([
            'name' => 'Collection Approver',
            'email' => 'collection-approver@example.com',
            'password' => Hash::make('password'),
            'employee_number' => 'COLLECTION-APPROVER-001',
            'employee_id' => $employee->id,
        ]);
        $approver->givePermissionTo(Permission::findOrCreate('collection.approve_discount', 'web'));
        $mokalaf = Mokalaf::factory()->create();

        $pendingPayment = CollectionPayment::create([
            'receipt_no' => 'APPROVAL-PENDING-001',
            'mokalaf_id' => $mokalaf->id,
            'paid_at' => now(),
            'total' => 100,
            'method' => 'cash',
            'status' => 'pending_approval',
        ]);
        $postedPayment = CollectionPayment::create([
            'receipt_no' => 'APPROVAL-POSTED-001',
            'mokalaf_id' => $mokalaf->id,
            'paid_at' => now(),
            'total' => 100,
            'method' => 'cash',
            'status' => 'posted',
        ]);

        $this->actingAs($approver)
            ->post(route('collection.payments.reject', $pendingPayment), ['cancel_reason' => 'خصم غير مستحق'])
            ->assertRedirect();

        $this->assertDatabaseHas('collection_payments', [
            'id' => $pendingPayment->id,
            'status' => 'cancelled',
            'cancel_reason' => 'خصم غير مستحق',
        ]);

        $this->post(route('collection.payments.reject', $pendingPayment), ['cancel_reason' => 'رفض مكرر'])
            ->assertUnprocessable();
        $this->post(route('collection.payments.reject', $postedPayment), ['cancel_reason' => 'رفض سند معتمد'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('collection_payments', [
            'id' => $postedPayment->id,
            'status' => 'posted',
            'cancel_reason' => null,
        ]);
    }
}
