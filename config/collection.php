<?php

return [
    'opening_date' => env('COLLECTION_OPENING_DATE', '2023-01-01'),
    'manual_max_percent' => (float) env('COLLECTION_MANUAL_MAX_PERCENT', 20),
    'large_payment_threshold' => (float) env('COLLECTION_LARGE_PAYMENT_THRESHOLD', 5000),
    'services' => [
        'property_tax' => 'ضريبة أملاك',
        'rats' => 'فئران',
        'sewage' => 'صرف صحي',
        'sanitation' => 'نظافة',
        'water' => 'مياه',
        'misc' => 'متفرقات',
    ],
    'methods' => [
        'cash' => 'نقداً',
        'cheque' => 'شيك',
        'bank' => 'تحويل بنكي',
    ],
];
