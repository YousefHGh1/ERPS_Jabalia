<?php

namespace App\Services;

use App\Models\Mokalaf;
use App\Models\CollectionDiscountRule;
use Illuminate\Validation\ValidationException;

class CollectionDiscountService
{
    public function preview(Mokalaf $mokalaf, array $amounts, $date = null): array
    {
        $date = $date ? \Illuminate\Support\Carbon::parse($date)->toDateString() : now()->toDateString();
        $balances = $mokalaf->collectionBalances();
        $result = [];

        foreach (config('collection.services', []) as $service => $label) {
            $cash = round((float) ($amounts[$service]['amount'] ?? 0), 2);
            $due = max(0, (float) ($balances[$service] ?? 0));
            $periodStart = \Illuminate\Support\Carbon::parse($date)->startOfMonth()->toDateString();
            $arrearsCharges = (float) $mokalaf->collectionCharges()->where('service_type', $service)->whereDate('period_date', '<', $periodStart)->sum('amount');
            $paidOnService = (float) \App\Models\CollectionPaymentItem::query()
                ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
                ->where('collection_payments.mokalaf_id', $mokalaf->id)
                ->where('collection_payments.status', 'posted')
                ->where('collection_payment_items.service_type', $service)
                ->sum('collection_payment_items.amount');
            $arrears = max(0, min($due, $arrearsCharges - $paidOnService));
            $rule = CollectionDiscountRule::query()->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('service_type')->orWhere('service_type', $service))
                ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $date))
                ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $date))
                ->get()
                ->map(function ($candidate) use ($cash, $due, $arrears) {
                    $base = $candidate->applies_to === 'arrears' ? $arrears : $due;
                    if ($base < (float) $candidate->min_amount) return null;
                    $discount = $candidate->type === 'percent'
                        ? $base * ((float) $candidate->value / 100)
                        : (float) $candidate->value;
                    if ($candidate->max_percent !== null) {
                        $discount = min($discount, $base * ((float) $candidate->max_percent / 100));
                    }
                    return ['rule' => $candidate, 'discount' => min($base, round($discount, 2))];
                })
                ->filter(fn ($candidate) => $candidate !== null
                    && (! $candidate['rule']->requires_full_payment || ($cash + $candidate['discount'] + 0.001 >= $due))
                    && $cash + $candidate['discount'] <= $due + 0.001)
                ->sortByDesc('discount')->first();

            $result[$service] = [
                'balance' => round($due, 2),
                'discount' => $rule['discount'] ?? 0,
                'rule_id' => $rule['rule']->id ?? null,
                'requires_approval' => (bool) ($rule['rule']->requires_approval ?? false),
            ];
        }

        return $result;
    }

    public function applyManual(float $amount, float $eligibleBalance, ?string $reason, bool $authorized): array
    {
        if (! $authorized) {
            throw ValidationException::withMessages(['discount' => 'لا تملك صلاحية الخصم اليدوي.']);
        }
        if (! $reason || trim($reason) === '') {
            throw ValidationException::withMessages(['discount_reason' => 'سبب الخصم اليدوي مطلوب.']);
        }
        if ($amount < 0 || $amount > $eligibleBalance) {
            throw ValidationException::withMessages(['discount' => 'الخصم يجب أن يكون بين صفر والرصيد المؤهل.']);
        }
        $limit = max(0, (float) config('collection.manual_max_percent', 20));
        $max = round($eligibleBalance * $limit / 100, 2);
        return ['amount' => round($amount, 2), 'requires_approval' => $amount > $max, 'limit' => $max];
    }
}
