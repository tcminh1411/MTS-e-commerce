<?php

namespace App\Http\Requests\Shop;

use App\Support\Shipping\ProvinceRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $phone = $this->input('recipient_phone');
        if (is_string($phone) && strlen($phone) <= 20 && preg_match('/^(?:0|\+84)(?:[ .-]?[0-9]){9,10}\z/', $phone)) {
            $digits = str_replace([' ', '.', '-'], '', $phone);
            $this->merge(['recipient_phone' => preg_replace('/^\+84/', '0', $digits)]);
        }
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['bail', 'required', 'string', 'max:255', 'regex:/\p{L}/u'],
            'recipient_phone' => ['bail', 'required', 'string', 'regex:/^0[1-9][0-9]{8,9}\z/'],
            'recipient_email' => ['bail', 'nullable', 'string', 'email', 'max:255'],
            'shipping_address' => ['bail', 'required', 'string', 'max:500', 'regex:/[\p{L}\p{N}]/u'],
            'province' => ['bail', 'required', 'string', Rule::in(ProvinceRegistry::all())],
            'shipping_rate_id' => ['bail', 'required', 'integer', Rule::exists('shipping_rates', 'id')->where('is_active', true)],
            'payment_method' => ['bail', 'required', 'string', Rule::in(['cod', 'vnpay'])],
            'note' => ['bail', 'nullable', 'string', 'max:500'],
            'coupon_code' => ['bail', 'nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'string' => 'Vui lòng nhập văn bản hợp lệ.',
            'max' => ['string' => 'Vui lòng nhập tối đa :max ký tự.'],
            'recipient_name.regex' => 'Tên người nhận phải có chữ cái.',
            'recipient_email.email' => 'Địa chỉ email không hợp lệ.',
            'shipping_address.regex' => 'Địa chỉ giao hàng phải có chữ hoặc số.',
            'shipping_rate_id.integer' => 'Phương thức vận chuyển không hợp lệ.',
            'recipient_name.required' => 'Vui lòng nhập tên người nhận.',
            'recipient_phone.required' => 'Vui lòng nhập số điện thoại.',
            'recipient_phone.regex' => 'Vui lòng nhập số điện thoại Việt Nam bắt đầu bằng 0 hoặc +84, ví dụ 0901234567.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
            'province.required' => 'Vui lòng chọn Tỉnh / Thành phố.',
            'province.in' => 'Tỉnh / Thành phố không hợp lệ.',
            'shipping_rate_id.required' => 'Vui lòng chọn phương thức vận chuyển.',
            'shipping_rate_id.exists' => 'Phương thức vận chuyển không hợp lệ.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hỗ trợ.',
            'coupon_code.max' => 'Mã giảm giá tối đa 50 ký tự.',
        ];
    }
}
