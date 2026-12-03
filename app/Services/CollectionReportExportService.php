<?php

namespace App\Services;

use App\Models\CollectionPaymentItem;
use App\Models\CollectionReportExport;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CollectionReportExportService
{
    public function __construct(private CollectionReportQuery $reports) {}

    public function generate(CollectionReportExport $export): string
    {
        $filters = $export->filters;
        $query = $this->reports->payments($filters);
        $spreadsheet = new Spreadsheet;
        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('ملخص التقرير');
        $summary->fromArray(['تقرير تحصيل الجباية', null], null, 'A1');
        $summary->fromArray(['من', $filters['from'], 'إلى', $filters['to']], null, 'A2');
        $summary->fromArray([
            'طريقة الدفع',
            $filters['method'] ? config('collection.methods.'.$filters['method']) : 'الكل',
            'الخدمة',
            $filters['service'] ? config('collection.services.'.$filters['service']) : 'الكل',
        ], null, 'A3');

        $matchingItems = CollectionPaymentItem::query()
            ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
            ->whereIn('collection_payments.id', (clone $query)->select('collection_payments.id'))
            ->when($filters['service'], fn ($q) => $q->where('collection_payment_items.service_type', $filters['service']));
        $summaryCash = $filters['service'] ? (clone $matchingItems)->sum('collection_payment_items.amount') : (clone $query)->sum('total');
        $summaryDiscount = $filters['service'] ? (clone $matchingItems)->sum('collection_payment_items.discount') : (clone $query)->sum('discount_total');
        $summary->fromArray([
            'عدد السندات',
            (clone $query)->count(),
            'المقبوض النقدي',
            $summaryCash,
            'إجمالي الخصومات',
            $summaryDiscount,
        ], null, 'A5');
        $summary->fromArray(['طريقة الدفع', 'عدد السندات', 'المقبوض النقدي', 'الخصومات'], null, 'A7');
        $row = 8;
        $methodRows = $filters['service']
            ? (clone $matchingItems)->selectRaw('collection_payments.method, COUNT(DISTINCT collection_payments.id) AS payments, SUM(collection_payment_items.amount) AS cash, SUM(collection_payment_items.discount) AS discount')->groupBy('collection_payments.method')->orderBy('collection_payments.method')->get()
            : (clone $query)->selectRaw('method, COUNT(*) AS payments, SUM(total) AS cash, SUM(discount_total) AS discount')->groupBy('method')->orderBy('method')->get();
        $methodRows->each(function ($item) use ($summary, &$row) {
            $summary->fromArray([
                config('collection.methods.'.$item->method),
                (int) $item->payments,
                (float) $item->cash,
                (float) $item->discount,
            ], null, 'A'.$row++);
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
                        $payment->receipt_no,
                        $payment->paid_at?->format('Y-m-d H:i:s'),
                        $payment->mokalaf_id,
                        $payment->mokalaf?->name ?? 'مكلف محذوف',
                        $payment->mokalaf?->identity_number ?? '—',
                        config('collection.methods.'.$payment->method),
                        config('collection.services.'.$item->service_type),
                        (float) $item->amount,
                        (float) $item->discount,
                        'معتمد',
                    ], null, 'A'.$row++);
                }
            }
        });

        foreach ([$summary, $details] as $sheet) {
            foreach (range('A', $sheet->getHighestDataColumn()) as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            $sheet->getStyle('A1:'.$sheet->getHighestColumn().$sheet->getHighestRow())->getAlignment()->setHorizontal('right');
        }

        $filePath = 'collection-reports/'.$export->user_id.'/'.$export->id.'.xlsx';
        Storage::disk('local')->makeDirectory(dirname($filePath));
        (new Xlsx($spreadsheet))->save(Storage::disk('local')->path($filePath));

        return $filePath;
    }
}
