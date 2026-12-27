<?php

namespace App\Http\Requests\Admin;

use App\Models\ImportReceipt;
use Illuminate\Foundation\Http\FormRequest;

class ImportReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('import_receipt') ? 'import-receipt.update' : 'import-receipt.create';

        return $this->user()?->can($permission) ?? false;
    }

    public function rules(): array
    {
        // Khi edit: route param là import_receipt (resource binding)
        $receipt = $this->route('import_receipt');
        $isCreate = ! $receipt instanceof ImportReceipt;

        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'invoice_symbol' => ['nullable', 'string', 'max:20'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'invoice_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'shipping_fee' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:2000'],

            // Chi tiết: bắt buộc khi tạo mới; khi sửa có thể gửi kèm hoặc không
            'details' => [$isCreate ? 'required' : 'sometimes', 'array', 'min:1'],
            'details.*.product_variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'details.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'details.*.unit_cost' => ['required', 'integer', 'min:0'],
            'details.*.discount_amount' => ['nullable', 'integer', 'min:0'],
            // tax_rate: null = không chịu thuế, 0 = 0%, 5/8/10 = %
            'details.*.tax_rate' => ['nullable', 'integer', 'in:0,5,8,10'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Vui lòng chọn nhà cung cấp.',
            'warehouse_id.required' => 'Vui lòng chọn kho nhập.',
            'details.*.product_variant_id.distinct' => 'Mỗi biến thể chỉ được xuất hiện một lần trên phiếu nhập.',
            'details.required' => 'Phiếu nhập phải có ít nhất 1 dòng hàng.',
            'details.min' => 'Phiếu nhập phải có ít nhất 1 dòng hàng.',
            'details.*.product_variant_id.required' => 'Thiếu biến thể sản phẩm.',
            'details.*.quantity.min' => 'Số lượng phải lớn hơn 0.',
            'details.*.unit_cost.required' => 'Vui lòng nhập đơn giá.',
            'details.*.tax_rate.in' => 'Thuế suất chỉ chấp nhận 0, 5, 8 hoặc 10%.',
        ];
    }

    /**
     * Chuẩn hoá payload trước khi controller dùng.
     * - '' → null cho tax_rate / invoice_* (giữ semantics "không chịu thuế")
     * - discount_amount, shipping_fee luôn có giá trị int
     */
    public function normalized(): array
    {
        $data = $this->validated();

        $data['discount_amount'] = (int) ($data['discount_amount'] ?? 0);
        $data['shipping_fee'] = (int) ($data['shipping_fee'] ?? 0);

        if (isset($data['details'])) {
            foreach ($data['details'] as &$row) {
                $row['discount_amount'] = (int) ($row['discount_amount'] ?? 0);
                $hasTaxRate = isset($row['tax_rate']) && $row['tax_rate'] !== '';
                $row['tax_rate'] = $hasTaxRate ? (int) $row['tax_rate'] : null;
            }
            unset($row);
        }

        return $data;
    }
}
