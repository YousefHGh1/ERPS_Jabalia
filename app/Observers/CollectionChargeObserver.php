<?php

namespace App\Observers;

use App\Models\CollectionCharge;
use App\Services\CollectionCacheService;

class CollectionChargeObserver
{
    public function __construct(
        private CollectionCacheService $cacheService
    ) {}

    /**
     * عند إنشاء استحقاق جديد
     */
    public function created(CollectionCharge $charge): void
    {
        $this->cacheService->clearOnChargeCreated();
    }

    /**
     * عند تحديث استحقاق
     */
    public function updated(CollectionCharge $charge): void
    {
        $this->cacheService->clearOnChargeCreated();
    }

    /**
     * عند حذف استحقاق
     */
    public function deleted(CollectionCharge $charge): void
    {
        $this->cacheService->clearOnChargeCreated();
    }
}
