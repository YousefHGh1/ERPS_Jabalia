<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateMokalafIdentifiersRequest extends FormRequest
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
        return [
            'collection_file_no' => ['nullable', 'string', 'max:100', 'unique:mokalafs,collection_file_no,' . $this->route('mokalaf')->id],
            'collection_old_service_no' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'collection_file_no.unique' => 'رقم الملف مستخدم بالفعل',
            'collection_file_no.max' => 'رقم الملف لا يمكن أن يتجاوز 100 حرف',
            'collection_old_service_no.max' => 'رقم الخدمة القديم لا يمكن أن يتجاوز 100 حرف',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'collection_file_no' => 'رقم الملف',
            'collection_old_service_no' => 'رقم الخدمة القديم',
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
