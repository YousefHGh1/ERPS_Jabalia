<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionCharge extends Model
{
    protected $fillable = ['mokalaf_id', 'service_type', 'amount', 'kind', 'period_date', 'description', 'created_by'];
    protected $casts = ['amount' => 'decimal:2', 'period_date' => 'date'];

    public function mokalaf() { return $this->belongsTo(Mokalaf::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
