<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionDiscountRule extends Model
{
    protected $fillable = ['name', 'service_type', 'type', 'value', 'applies_to', 'min_amount', 'requires_full_payment', 'valid_from', 'valid_to', 'is_active', 'requires_approval', 'max_percent', 'created_by'];
    protected $casts = ['value' => 'decimal:2', 'min_amount' => 'decimal:2', 'max_percent' => 'decimal:2', 'requires_full_payment' => 'boolean', 'is_active' => 'boolean', 'requires_approval' => 'boolean', 'valid_from' => 'date', 'valid_to' => 'date'];

    public function items() { return $this->hasMany(CollectionPaymentItem::class, 'discount_rule_id'); }
}
