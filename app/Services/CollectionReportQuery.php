<?php

namespace App\Services;

use App\Models\CollectionPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CollectionReportQuery
{
    public function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'method' => ['nullable', 'in:'.implode(',', array_keys(config('collection.methods')))],
            'service' => ['nullable', 'in:'.implode(',', array_keys(config('collection.services')))],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $from = $data['from'] ?? today()->startOfMonth()->toDateString();
        $to = $data['to'] ?? today()->toDateString();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from,
            'to' => $to,
            'method' => $data['method'] ?? '',
            'service' => $data['service'] ?? '',
            'search' => trim($data['search'] ?? ''),
        ];
    }

    public function payments(array $filters): Builder
    {
        return CollectionPayment::query()->where('status', 'posted')
            ->whereBetween('paid_at', [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
            ->when($filters['method'], fn ($q) => $q->where('method', $filters['method']))
            ->when($filters['service'], fn ($q) => $q->whereHas('items', fn ($items) => $items->where('service_type', $filters['service'])))
            ->when($filters['search'], function ($q) use ($filters) {
                $term = '%'.$filters['search'].'%';
                $q->where(fn ($sub) => $sub->where('receipt_no', 'like', $term)
                    ->orWhere('mokalaf_id', is_numeric($filters['search']) ? (int) $filters['search'] : -1)
                    ->orWhereHas('mokalaf', fn ($mokalaf) => $mokalaf->where('name', 'like', $term)->orWhere('identity_number', 'like', $term)));
            });
    }
}
