<?php

namespace App\Jobs;

use App\Models\CollectionReportExport;
use App\Services\CollectionReportExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateCollectionReportExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $exportId;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(int $exportId)
    {
        $this->exportId = $exportId;
    }

    public function handle(CollectionReportExportService $exports): void
    {
        $export = CollectionReportExport::findOrFail($this->exportId);
        if ($export->status === 'completed') {
            return;
        }

        $export->update(['status' => 'processing']);
        $filePath = $exports->generate($export);
        $export->update([
            'status' => 'completed',
            'file_path' => $filePath,
            'completed_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $export = CollectionReportExport::find($this->exportId);
        if ($export) {
            $export->update(['status' => 'failed']);
        }

        Log::error('Collection report export failed.', [
            'export_id' => $this->exportId,
            'error' => $exception->getMessage(),
        ]);
    }
}
