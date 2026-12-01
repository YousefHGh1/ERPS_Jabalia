<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionPaymentItem extends Model
{
    protected $fillable = ['payment_id', 'service_type', 'amount', 'discount', 'discount_rule_id', 'discount_reason'];
    protected $casts = ['amount' => 'decimal:2', 'discount' => 'decimal:2'];

    public function payment() { return $this->belongsTo(CollectionPayment::class, 'payment_id'); }
    public function discountRule() { return $this->belongsTo(CollectionDiscountRule::class, 'discount_rule_id'); }
}
