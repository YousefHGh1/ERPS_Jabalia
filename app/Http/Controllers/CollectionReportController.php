<?php

namespace App\Http\Controllers;

use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CollectionReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('collection.view_reports'), 403);
        $filters = $this->filters($request);
        $query = $this->filteredPayments($filters);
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

        return view('collection.reports', compact('payments', 'totals', 'services', 'methods', 'filters'));
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->can('collection.view_reports'), 403);
        $filters = $this->filters($request);
        $query = $this->filteredPayments($filters);
        $spreadsheet = new Spreadsheet();
        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('ملخص التقرير');
        $summary->fromArray(['تقرير تحصيل الجباية', null], null, 'A1');
        $summary->fromArray(['من', $filters['from'], 'إلى', $filters['to']], null, 'A2');
        $summary->fromArray(['طريقة الدفع', $filters['method'] ? config('collection.methods.' . $filters['method']) : 'الكل', 'الخدمة', $filters['service'] ? config('collection.services.' . $filters['service']) : 'الكل'], null, 'A3');
        $matchingItems = CollectionPaymentItem::query()
            ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
            ->whereIn('collection_payments.id', (clone $query)->select('collection_payments.id'))
            ->when($filters['service'], fn ($q) => $q->where('collection_payment_items.service_type', $filters['service']));
        $summaryCash = $filters['service'] ? (clone $matchingItems)->sum('collection_payment_items.amount') : (clone $query)->sum('total');
        $summaryDiscount = $filters['service'] ? (clone $matchingItems)->sum('collection_payment_items.discount') : (clone $query)->sum('discount_total');
        $summary->fromArray(['عدد السندات', (clone $query)->count(), 'المقبوض النقدي', $summaryCash, 'إجمالي الخصومات', $summaryDiscount], null, 'A5');
        $summary->fromArray(['طريقة الدفع', 'عدد السندات', 'المقبوض النقدي', 'الخصومات'], null, 'A7');
        $row = 8;
        $methodRows = $filters['service']
            ? (clone $matchingItems)->selectRaw('collection_payments.method, COUNT(DISTINCT collection_payments.id) AS payments, SUM(collection_payment_items.amount) AS cash, SUM(collection_payment_items.discount) AS discount')->groupBy('collection_payments.method')->orderBy('collection_payments.method')->get()
            : (clone $query)->selectRaw('method, COUNT(*) AS payments, SUM(total) AS cash, SUM(discount_total) AS discount')->groupBy('method')->orderBy('method')->get();
        $methodRows
            ->each(function ($item) use ($summary, &$row) {
                $summary->fromArray([config('collection.methods.' . $item->method), (int) $item->payments, (float) $item->cash, (float) $item->discount], null, 'A' . $row++);
            });

        $details = $spreadsheet->createSheet();
        $details->setTitle('تفاصيل السندات');
        $details->fromArray(['رقم السند', 'التاريخ', 'رقم المكلف', 'اسم المكلف', 'رقم الهوية', 'طريقة الدفع', 'الخدمة', 'المقبوض النقدي', 'الخصم', 'الحالة'], null, 'A1');
        $row = 2;
        (clone $query)->with(['mokalaf', 'items'])->orderBy('paid_at')->chunk(200, function ($payments) use ($details, &$row, $filters) {
            foreach ($payments as $payment) {
                foreach ($payment->items as $item) {
                    if ($filters['service'] && $filters['service'] !== $item->service_type) {
                        continue;
                    }
                    $details->fromArray([
                        $payment->receipt_no, $payment->paid_at?->format('Y-m-d H:i:s'), $payment->mokalaf_id,
                        $payment->mokalaf?->name ?? 'مكلف محذوف', $payment->mokalaf?->identity_number ?? '—',
                        config('collection.methods.' . $payment->method), config('collection.services.' . $item->service_type),
                        (float) $item->amount, (float) $item->discount, 'معتمد',
                    ], null, 'A' . $row++);
                }
            }
        });

        foreach ([$summary, $details] as $sheet) {
            foreach (range('A', $sheet->getHighestDataColumn()) as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            $sheet->getStyle('A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow())->getAlignment()->setHorizontal('right');
        }

        $filename = 'collection-report-' . $filters['from'] . '-to-' . $filters['to'] . '.xlsx';
        return response()->streamDownload(fn () => (new Xlsx($spreadsheet))->save('php://output'), $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'method' => ['nullable', 'in:' . implode(',', array_keys(config('collection.methods')))],
            'service' => ['nullable', 'in:' . implode(',', array_keys(config('collection.services')))],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $from = $data['from'] ?? today()->startOfMonth()->toDateString();
        $to = $data['to'] ?? today()->toDateString();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        return ['from' => $from, 'to' => $to, 'method' => $data['method'] ?? '', 'service' => $data['service'] ?? '', 'search' => trim($data['search'] ?? '')];
    }

    private function filteredPayments(array $filters): Builder
    {
        return CollectionPayment::query()->where('status', 'posted')
            ->whereBetween('paid_at', [$filters['from'] . ' 00:00:00', $filters['to'] . ' 23:59:59'])
            ->when($filters['method'], fn ($q) => $q->where('method', $filters['method']))
            ->when($filters['service'], fn ($q) => $q->whereHas('items', fn ($items) => $items->where('service_type', $filters['service'])))
            ->when($filters['search'], function ($q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where(fn ($sub) => $sub->where('receipt_no', 'like', $term)
                    ->orWhere('mokalaf_id', is_numeric($filters['search']) ? (int) $filters['search'] : -1)
                    ->orWhereHas('mokalaf', fn ($mokalaf) => $mokalaf->where('name', 'like', $term)->orWhere('identity_number', 'like', $term)));
            });
    }
}
