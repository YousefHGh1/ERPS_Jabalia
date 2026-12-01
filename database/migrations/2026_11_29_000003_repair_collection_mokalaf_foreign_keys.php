<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['collection_charges', 'collection_payments'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'mokalaf_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('mokalaf_id')->nullable()->after('id')->constrained('mokalafs')->restrictOnDelete();
                });
            }

            if (Schema::hasColumn($tableName, 'beneficiary_id') && Schema::hasTable('collection_beneficiaries')) {
                DB::table($tableName)
                    ->whereNull('mokalaf_id')
                    ->whereNotNull('beneficiary_id')
                    ->orderBy('id')
                    ->chunkById(500, function ($rows) use ($tableName) {
                        foreach ($rows as $row) {
                            $mokalafId = DB::table('collection_beneficiaries')
                                ->where('id', $row->beneficiary_id)
                                ->value('mokalaf_id');

                            if ($mokalafId) {
                                DB::table($tableName)->where('id', $row->id)->update(['mokalaf_id' => $mokalafId]);
                            }
                        }
                    });
            }

            // Keep the old column until all pre-existing rows are safely mapped.
            // It is removed only when every row has a valid taxpayer reference.
            $unmapped = DB::table($tableName)->whereNull('mokalaf_id')->exists();
            if (! $unmapped && Schema::hasColumn($tableName, 'beneficiary_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['beneficiary_id']);
                    $table->dropColumn('beneficiary_id');
                });
            }
        }

        if (Schema::hasTable('collection_charges') && Schema::hasColumn('collection_charges', 'mokalaf_id')
            && ! $this->indexExists('collection_charges', 'collection_charges_mokalaf_balance_idx')) {
            Schema::table('collection_charges', function (Blueprint $table) {
                $table->index(['mokalaf_id', 'service_type', 'period_date'], 'collection_charges_mokalaf_balance_idx');
            });
        }

        if (Schema::hasTable('collection_payments') && Schema::hasColumn('collection_payments', 'mokalaf_id')
            && ! $this->indexExists('collection_payments', 'collection_payments_mokalaf_report_idx')) {
            Schema::table('collection_payments', function (Blueprint $table) {
                $table->index(['mokalaf_id', 'status', 'paid_at'], 'collection_payments_mokalaf_report_idx');
            });
        }
    }

    public function down(): void
    {
        // This compatibility migration intentionally keeps the taxpayer links
        // in place on rollback so existing collection records are never orphaned.
    }

    private function indexExists(string $table, string $index): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }
};
