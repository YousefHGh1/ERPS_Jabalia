<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CollectionCacheService
{
    /**
     * مسح كافة الـ Cache المتعلق بالجباية
     */
    public function clearAll(): void
    {
        $this->clearDashboardCache();
        $this->clearReportsCache();
    }

    /**
     * مسح Cache لوحة التحكم
     */
    public function clearDashboardCache(): void
    {
        $today = today();
        $monthStart = $today->copy()->startOfMonth();
        $keys = [
            'collection.receivables',
            'collection.mokalafs_count',
            'collection.pending_count',
            'collection.recent_payments',
            'collection.arrears_stats',
            'collection.daily_trend.'.$today->toDateString(),
            'collection.services.'.$monthStart->toDateString(),
            'collection.methods.'.$monthStart->toDateString(),
            'collection.monthly_comparison.'.$today->format('Y-m'),
            'collection.weekly_breakdown.'.$today->toDateString(),
            'collection.discount_analysis.'.$monthStart->toDateString(),
            'collection.top_mokalafs.'.$monthStart->toDateString(),
            'collection.service_trend.'.$monthStart->toDateString(),
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * مسح Cache التقارير
     */
    public function clearReportsCache(): void
    {
        // إضافة منطق مسح Cache التقارير هنا
    }

    /**
     * مسح Cache عند إنشاء دفعة جديدة
     */
    public function clearOnPaymentCreated(): void
    {
        $this->clearDashboardCache();
    }

    /**
     * مسح Cache عند إنشاء استحقاق جديد
     */
    public function clearOnChargeCreated(): void
    {
        $this->clearDashboardCache();
    }

    /**
     * مسح Cache عند تغيير حالة سند
     */
    public function clearOnPaymentStatusChanged(): void
    {
        $this->clearDashboardCache();
    }
}
