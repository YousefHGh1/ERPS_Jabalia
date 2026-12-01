<?php

namespace Database\Seeders;

use App\Models\CollectionDiscountRule;
use Illuminate\Database\Seeder;

class CollectionDiscountRuleSeeder extends Seeder
{
    public function run(): void
    {
        CollectionDiscountRule::updateOrCreate(['name' => 'تجريبي: خصم متأخرات النظافة 10%'], [
            'service_type' => 'sanitation', 'type' => 'percent', 'value' => 10, 'applies_to' => 'arrears',
            'min_amount' => 0, 'requires_full_payment' => true, 'is_active' => false, 'requires_approval' => false,
        ]);
        CollectionDiscountRule::updateOrCreate(['name' => 'تجريبي: خصم غرامات المتفرقات 50%'], [
            'service_type' => 'misc', 'type' => 'percent', 'value' => 50, 'applies_to' => 'arrears',
            'min_amount' => 0, 'requires_full_payment' => false, 'is_active' => false, 'requires_approval' => true,
        ]);
    }
}
