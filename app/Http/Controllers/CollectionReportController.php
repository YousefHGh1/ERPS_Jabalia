<?php

namespace App\Http\Controllers;

use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;
use App\Models\CollectionReportExport;
use App\Jobs\GenerateCollectionReportExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\CollectionReportQuery;

class CollectionReportController extends Controller
{
    public function index(Request $request, CollectionReportQuery $reports)
    {
        abort_unless($request->user()->can('collection.view_reports'), 403);
        $filters = $reports->filters($request);
        $query = $reports->payments($filters);
        $payments = (clone $query)->with(['mokalaf', 'items'])->latest('paid_at')->paginate(30)->withQueryString();

        if ($filters['service']) {
            $matchingItems = CollectionPaymentItem::query()
                ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
                ->whereIn('collection_payments.id', (clone $query)->select('collection_payments.id'))
                ->where('collection_payment_items.service_type', $filters['service']);
            $totals = [
                'cash' => (float) (clone $matchingItems)->sum('collection_payment_items.amount'),
                'discount' => (float) (clone $matchingItems)->sum('collection_payment_items.discount'),
                'count' => (clone $query)->count(),
            ];
        } else {
            $totals = [
                'cash' => (float) (clone $query)->sum('total'),
                'discount' => (float) (clone $query)->sum('discount_total'),
                'count' => (clone $query)->count(),
            ];
        }

        $paymentIds = (clone $query)->select('collection_payments.id');
        $services = CollectionPaymentItem::query()
            ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
            ->whereIn('collection_payments.id', $paymentIds)
            ->when($filters['service'], fn ($q) => $q->where('collection_payment_items.service_type', $filters['service']))
            ->selectRaw('collection_payment_items.service_type, SUM(collection_payment_items.amount) AS cash, SUM(collection_payment_items.discount) AS discount, COUNT(DISTINCT collection_payment_items.payment_id) AS payments')
            ->groupBy('collection_payment_items.service_type')->orderByDesc('cash')->get();
        if ($filters['service']) {
            $methods = CollectionPaymentItem::query()
                ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
                ->whereIn('collection_payments.id', (clone $query)->select('collection_payments.id'))
                ->where('collection_payment_items.service_type', $filters['service'])
                ->selectRaw('collection_payments.method, COUNT(DISTINCT collection_payments.id) AS payments, SUM(collection_payment_items.amount) AS cash, SUM(collection_payment_items.discount) AS discount')
                ->groupBy('collection_payments.method')->orderByDesc('cash')->get();
        } else {
            $methods = (clone $query)->selectRaw('method, COUNT(*) AS payments, SUM(total) AS cash, SUM(discount_total) AS discount')
                ->groupBy('method')->orderByDesc('cash')->get();
        }

        $exports = CollectionReportExport::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('collection.reports', compact('payments', 'totals', 'services', 'methods', 'filters', 'exports'));
    }

    public function export(Request $request, CollectionReportQuery $reports)
    {
        abort_unless($request->user()->can('collection.view_reports'), 403);
        $filters = $reports->filters($request);
        $export = CollectionReportExport::create([
            'user_id' => $request->user()->id,
            'filters' => $filters,
            'status' => 'queued',
            'file_name' => 'collection-report-'.$filters['from'].'-to-'.$filters['to'].'.xlsx',
        ]);

        try {
            GenerateCollectionReportExport::dispatch($export->id)->onConnection('collection_reports');
        } catch (\Throwable $exception) {
            $export->update(['status' => 'failed']);
            throw $exception;
        }

        return redirect()->route('collection.reports', $filters)
            ->with('success', 'بدأ تجهيز التقرير، وسيظهر رابط التنزيل هنا عند اكتماله.');
    }

    public function download(Request $request, CollectionReportExport $export)
    {
        abort_unless((int) $export->user_id === (int) $request->user()->id, 404);
        abort_unless($export->status === 'completed' && $export->file_path, 404);

        if (! Storage::disk('local')->exists($export->file_path)) {
            $export->update(['status' => 'failed', 'file_path' => null]);

            return redirect()->route('collection.reports')
                ->with('error', 'ملف التقرير غير متاح؛ أعد طلب التصدير.');
        }

        return Storage::disk('local')->download($export->file_path, $export->file_name);
    }
}
