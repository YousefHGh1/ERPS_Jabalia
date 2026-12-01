<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CollectionPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['collection.view', 'collection.charge', 'collection.pay', 'collection.cancel', 'collection.discount', 'collection.approve_discount', 'collection.manage_discounts', 'collection.view_reports'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $admin = Role::where('name', 'admin')->first();
        if ($admin) $admin->givePermissionTo(Permission::where('name', 'like', 'collection.%')->get());
    }
}
