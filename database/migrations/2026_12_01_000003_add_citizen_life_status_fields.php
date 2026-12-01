<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $employeeColumns = array_values(array_filter(
            ['is_deceased', 'life_status'],
            fn ($column) => ! Schema::hasColumn('employees', $column)
        ));
        if ($employeeColumns) {
            Schema::table('employees', function (Blueprint $table) use ($employeeColumns) {
                if (in_array('is_deceased', $employeeColumns, true)) $table->boolean('is_deceased')->nullable();
                if (in_array('life_status', $employeeColumns, true)) $table->string('life_status')->nullable();
            });
        }

        $dependentColumns = array_values(array_filter(
            ['is_deceased', 'life_status'],
            fn ($column) => ! Schema::hasColumn('employee_dependents', $column)
        ));
        if ($dependentColumns) {
            Schema::table('employee_dependents', function (Blueprint $table) use ($dependentColumns) {
                if (in_array('is_deceased', $dependentColumns, true)) $table->boolean('is_deceased')->nullable();
                if (in_array('life_status', $dependentColumns, true)) $table->string('life_status')->nullable();
            });
        }
    }

    public function down(): void
    {
        $employeeColumns = array_values(array_filter(
            ['is_deceased', 'life_status'],
            fn ($column) => Schema::hasColumn('employees', $column)
        ));
        if ($employeeColumns) {
            Schema::table('employees', function (Blueprint $table) use ($employeeColumns) {
                $table->dropColumn($employeeColumns);
            });
        }

        $dependentColumns = array_values(array_filter(
            ['is_deceased', 'life_status'],
            fn ($column) => Schema::hasColumn('employee_dependents', $column)
        ));
        if ($dependentColumns) {
            Schema::table('employee_dependents', function (Blueprint $table) use ($dependentColumns) {
                $table->dropColumn($dependentColumns);
            });
        }
    }
};
