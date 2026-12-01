<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('jebaya_invoices', 'identity_number')) {
            Schema::table('jebaya_invoices', function (Blueprint $table) {
                $table->string('identity_number', 20)->nullable()->after('agreement_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('jebaya_invoices', 'identity_number')) {
            Schema::table('jebaya_invoices', function (Blueprint $table) {
                $table->dropColumn('identity_number');
            });
        }
    }
};
