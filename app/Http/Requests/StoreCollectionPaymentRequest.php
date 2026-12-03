<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreCollectionPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('collection.pay');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $services = implode(',', array_keys(config('collection.services')));
        $methods = implode(',', array_keys(config('collection.methods')));

        return [
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', "in:{$methods}"],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_type' => ['required', 'distinct', "in:{$services}"],
            'items.*.amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'items.*.discount_type' => ['nullable', 'in:auto,manual,none'],
            'items.*.manual_discount' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'items.*.discount_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'paid_at.required' => 'تاريخ السند مطلوب',
            'paid_at.before_or_equal' => 'تاريخ السند لا يمكن أن يكون في المستقبل',
            'method.required' => 'طريقة الدفع مطلوبة',
            'items.required' => 'يجب إضافة بند واحد على الأقل',
            'items.min' => 'يجب إضافة بند واحد على الأقل',
            'items.*.amount.required' => 'المبلغ مطلوب',
            'items.*.amount.max' => 'المبلغ لا يمكن أن يتجاوز 999,999.99',
            'items.*.discount_reason.required_if' => 'سبب الخصم اليدوي مطلوب عند اختيار الخصم اليدوي',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'paid_at' => 'تاريخ السند',
            'method' => 'طريقة الدفع',
            'reference' => 'رقم المرجع',
            'notes' => 'ملاحظات السند',
            'items' => 'البنود',
            'items.*.service_type' => 'الخدمة',
            'items.*.amount' => 'المبلغ',
            'items.*.discount_type' => 'نوع الخصم',
            'items.*.manual_discount' => 'الخصم اليدوي',
            'items.*.discount_reason' => 'سبب الخصم',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        if ($this->expectsJson()) {
            throw new HttpResponseException(
                response()->json([
                    'success' => false,
                    'message' => 'خطأ في التحقق من البيانات',
                    'errors' => $validator->errors(),
                ], 422)
            );
        }

        throw new HttpResponseException(
            redirect()->back()
                ->withInput()
                ->withErrors($validator)
                ->with('error', 'حدث خطأ في التحقق من البيانات')
        );
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // تحويل التاريخ إلى Carbon إذا لزم الأمر
        if ($this->has('paid_at')) {
            $this->merge([
                'paid_at' => \Carbon\Carbon::parse($this->input('paid_at'))->toDateTimeString(),
            ]);
        }
    }
}
