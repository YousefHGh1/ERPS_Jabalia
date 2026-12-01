<?php

namespace App\Http\Controllers;

use App\Models\CollectionDiscountRule;
use Illuminate\Http\Request;

class CollectionDiscountRuleController extends Controller
{
    public function index() { $rules = CollectionDiscountRule::latest()->paginate(30); return view('collection.discount-rules.index', compact('rules')); }
    public function create() { return view('collection.discount-rules.form', ['rule' => new CollectionDiscountRule()]); }
    public function store(Request $request) { $data = $this->validateRule($request); $data['created_by'] = $request->user()->id; CollectionDiscountRule::create($data); return redirect()->route('collection.discount-rules.index')->with('success', 'تم إنشاء القاعدة.'); }
    public function edit(CollectionDiscountRule $discountRule) { return view('collection.discount-rules.form', ['rule' => $discountRule]); }
    public function update(Request $request, CollectionDiscountRule $discountRule) { $discountRule->update($this->validateRule($request)); return redirect()->route('collection.discount-rules.index')->with('success', 'تم تحديث القاعدة.'); }
    public function toggle(CollectionDiscountRule $discountRule) { $discountRule->update(['is_active' => ! $discountRule->is_active]); return back()->with('success', 'تم تحديث حالة القاعدة.'); }

    private function validateRule(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'], 'service_type' => ['nullable', 'in:' . implode(',', array_keys(config('collection.services')))],
            'type' => ['required', 'in:percent,fixed'], 'value' => ['required', 'numeric', 'gt:0'],
            'applies_to' => ['required', 'in:arrears,all'], 'min_amount' => ['required', 'numeric', 'min:0'],
            'requires_full_payment' => ['nullable', 'boolean'], 'valid_from' => ['nullable', 'date'], 'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['nullable', 'boolean'], 'requires_approval' => ['nullable', 'boolean'], 'max_percent' => ['nullable', 'numeric', 'between:0,100'],
        ]) + [
            'requires_full_payment' => $request->boolean('requires_full_payment'), 'is_active' => $request->boolean('is_active'),
            'requires_approval' => $request->boolean('requires_approval'),
        ];
    }
}
