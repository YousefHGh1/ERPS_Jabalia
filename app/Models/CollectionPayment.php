<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionPayment extends Model
{
    protected $fillable = ['receipt_no', 'mokalaf_id', 'paid_at', 'total', 'discount_total', 'method', 'reference', 'notes', 'status', 'approved_by', 'approved_at', 'created_by', 'cancelled_at', 'cancelled_by', 'cancel_reason'];
    protected $casts = ['paid_at' => 'datetime', 'approved_at' => 'datetime', 'cancelled_at' => 'datetime', 'total' => 'decimal:2', 'discount_total' => 'decimal:2'];

    public function mokalaf() { return $this->belongsTo(Mokalaf::class); }
    public function items() { return $this->hasMany(CollectionPaymentItem::class, 'payment_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
