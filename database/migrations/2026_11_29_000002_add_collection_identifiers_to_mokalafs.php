<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mokalafs', function (Blueprint $table) {
            $table->string('collection_file_no')->nullable()->index();
            $table->string('collection_old_service_no')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('mokalafs', function (Blueprint $table) {
            $table->dropIndex(['collection_file_no']);
            $table->dropIndex(['collection_old_service_no']);
            $table->dropColumn(['collection_file_no', 'collection_old_service_no']);
        });
    }
};
