<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'shipping_rate_id' => ['required', 'integer', Rule::exists('shipping_rates', 'id')->where('is_active', true)],
            'payment_method' => ['required', Rule::in(['cod', 'vnpay'])],
            'note' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('new_address_line')) {
            $full = collect([
                $this->input('new_address_line'),
                $this->input('new_ward'),
                $this->input('new_district'),
                $this->input('new_province'),
            ])->filter()->implode(', ');

            $this->merge(['shipping_address' => $full]);
        }
    }

    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Vui lòng nhập tên người nhận.',
            'recipient_phone.required' => 'Vui lòng nhập số điện thoại.',
            'recipient_phone.regex' => 'Số điện thoại không hợp lệ.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
            'shipping_rate_id.required' => 'Vui lòng chọn phương thức vận chuyển.',
            'shipping_rate_id.exists' => 'Phương thức vận chuyển không hợp lệ.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hỗ trợ.',
            'coupon_code.max' => 'Mã giảm giá tối đa 50 ký tự.',
        ];
    }
}
