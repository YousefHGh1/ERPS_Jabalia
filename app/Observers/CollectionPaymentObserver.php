<?php

namespace App\Observers;

use App\Models\CollectionPayment;
use App\Services\CollectionCacheService;

class CollectionPaymentObserver
{
    public function __construct(
        private CollectionCacheService $cacheService
    ) {}

    /**
     * عند إنشاء دفعة جديدة
     */
    public function created(CollectionPayment $payment): void
    {
        if ($payment->status === 'posted') {
            $this->cacheService->clearOnPaymentCreated();
        }
    }

    /**
     * عند تحديث دفعة
     */
    public function updated(CollectionPayment $payment): void
    {
        $this->cacheService->clearOnPaymentStatusChanged();

        if ($payment->wasChanged('status') && $payment->status === 'posted') {
            $this->cacheService->clearOnPaymentCreated();
        }
    }

    /**
     * عند حذف دفعة
     */
    public function deleted(CollectionPayment $payment): void
    {
        $this->cacheService->clearOnPaymentCreated();
    }
}
