<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_dependents', function (Blueprint $table) {
            $table->string('social_status')->nullable()->after('relation');
        });
    }

    public function down(): void
    {
        Schema::table('employee_dependents', function (Blueprint $table) {
            $table->dropColumn('social_status');
        });
    }
};
