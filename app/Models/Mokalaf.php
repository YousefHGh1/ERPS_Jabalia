<?php

namespace App\Models;


use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use App\Models\CollectionCharge;
use App\Models\CollectionPayment;
use App\Models\CollectionPaymentItem;

class Mokalaf extends Model
{
    use HasFactory, SoftDeletes;
    // Auditable trait disabled due to local environment issues
    // use Auditable;

    protected $fillable = [
        'name',
        'identity_number',
        'license_number',
        'address',
        'mobile',
        'collection_file_no',
        'collection_old_service_no',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function getIdentifierAttribute()
    {
        return $this->identity_number ?: $this->license_number ?: '-';
    }

    public function getIdentifierTypeAttribute()
    {
        if ($this->identity_number) {
            return 'هوية';
        } elseif ($this->license_number) {
            return 'مشغل مرخص';
        }
        return '-';
    }

    /**
     * الطلبات المرتبطة بهذا المكلف (طلب ترخيص بناء، طلب حرفة، إلخ)
     */
    public function requests()
    {
        return $this->hasMany(\App\Models\Request::class);
    }

    public function collectionCharges()
    {
        return $this->hasMany(CollectionCharge::class);
    }

    public function collectionPayments()
    {
        return $this->hasMany(CollectionPayment::class);
    }

    public function collectionBalances(): array
    {
        $result = array_fill_keys(array_keys(config('collection.services', [])), 0.0);
        $charges = $this->collectionCharges()->selectRaw('service_type, SUM(amount) AS total')->groupBy('service_type')->pluck('total', 'service_type');
        $items = CollectionPaymentItem::query()
            ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
            ->where('collection_payments.mokalaf_id', $this->id)
            ->where('collection_payments.status', 'posted')
            ->selectRaw('collection_payment_items.service_type, SUM(collection_payment_items.amount + collection_payment_items.discount) AS total')
            ->groupBy('collection_payment_items.service_type')->pluck('total', 'service_type');

        foreach ($result as $service => $unused) {
            $result[$service] = round((float) ($charges[$service] ?? 0) - (float) ($items[$service] ?? 0), 2);
        }
        return $result;
    }

    public function scopeWithCollectionBalance(Builder $query): Builder
    {
        return $query->withSum('collectionCharges as collection_charges_total', 'amount')
            ->addSelect(['collection_payments_total' => CollectionPaymentItem::query()
                ->join('collection_payments', 'collection_payments.id', '=', 'collection_payment_items.payment_id')
                ->whereColumn('collection_payments.mokalaf_id', 'mokalafs.id')
                ->where('collection_payments.status', 'posted')
                ->selectRaw('COALESCE(SUM(collection_payment_items.amount + collection_payment_items.discount), 0)')]);
    }
}
