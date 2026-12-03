<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreCollectionChargeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('collection.charge');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $services = implode(',', array_keys(config('collection.services')));

        return [
            'service_type' => ['required', "in:{$services}"],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999.99', 'not_in:0'],
            'kind' => ['required', 'in:opening,invoice,adjustment'],
            'period_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'service_type.required' => 'الخدمة مطلوبة',
            'amount.required' => 'المبلغ مطلوب',
            'amount.not_in' => 'المبلغ يجب ألا يساوي صفراً',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
            'kind.required' => 'نوع الاستحقاق مطلوب',
            'period_date.required' => 'تاريخ الفترة مطلوب',
            'period_date.before_or_equal' => 'تاريخ الفترة لا يمكن أن يكون في المستقبل',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'service_type' => 'الخدمة',
            'amount' => 'المبلغ',
            'kind' => 'نوع الاستحقاق',
            'period_date' => 'تاريخ الفترة',
            'description' => 'وصف الاستحقاق',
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
}
