<?php

namespace Tests\Unit;

use App\Services\CollectionCacheService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CollectionCacheServiceTest extends TestCase
{
    public function test_dashboard_cache_clearing_forgets_all_current_dashboard_metrics(): void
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
            Cache::put($key, 'stale');
        }

        (new CollectionCacheService)->clearDashboardCache();

        foreach ($keys as $key) {
            $this->assertNull(Cache::get($key), "Expected {$key} to be forgotten.");
        }
    }

    public function test_collection_data_changes_clear_all_dashboard_metrics(): void
    {
        $cache = new CollectionCacheService;
        $invalidationMethods = [
            'clearOnPaymentCreated',
            'clearOnChargeCreated',
            'clearOnPaymentStatusChanged',
        ];

        foreach ($invalidationMethods as $method) {
            Cache::put('collection.discount_analysis.'.today()->startOfMonth()->toDateString(), 'stale');

            $cache->{$method}();

            $this->assertNull(
                Cache::get('collection.discount_analysis.'.today()->startOfMonth()->toDateString()),
                "Expected {$method} to clear dashboard analytics."
            );
        }
    }
}
