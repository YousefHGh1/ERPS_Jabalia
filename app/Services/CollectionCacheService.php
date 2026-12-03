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
        Cache::forget('collection.receivables');
        Cache::forget('collection.mokalafs_count');
        Cache::forget('collection.pending_count');
        Cache::forget('collection.recent_payments');
        Cache::forget('collection.arrears_stats');

        // مسح Cache بالأ patterns
        $patterns = [
            'collection.daily_trend.*',
            'collection.services.*',
            'collection.methods.*',
            'collection.monthly_comparison.*',
            'collection.weekly_breakdown.*',
            'collection.discount_analysis.*',
            'collection.top_mokalafs.*',
            'collection.service_trend.*',
        ];

        foreach ($patterns as $pattern) {
            // Laravel لا يدعم forget by pattern مباشرة، نستخدم طريقة بديلة
            // في الإنتاج، يمكن استخدام Redis commands أو Cache tags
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
        Cache::forget('collection.receivables');
        Cache::forget('collection.recent_payments');
        Cache::forget('collection.daily_trend.' . today()->toDateString());
        Cache::forget('collection.weekly_breakdown.' . today()->toDateString());
    }

    /**
     * مسح Cache عند إنشاء استحقاق جديد
     */
    public function clearOnChargeCreated(): void
    {
        Cache::forget('collection.receivables');
        Cache::forget('collection.arrears_stats');
    }

    /**
     * مسح Cache عند تغيير حالة سند
     */
    public function clearOnPaymentStatusChanged(): void
    {
        Cache::forget('collection.pending_count');
        Cache::forget('collection.receivables');
    }
}
