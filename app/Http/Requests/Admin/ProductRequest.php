<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Kiểm tra dữ liệu đầu vào cho sản phẩm. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('POST') ? 'product.create' : 'product.update';

        return $this->user()?->can($permission) ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($id)],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($id)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'attribute_ids' => ['nullable', 'array'],
            'attribute_ids.*' => ['integer', 'distinct', 'exists:attributes,id'],
            'variation_attribute_ids' => ['nullable', 'array'],
            'variation_attribute_ids.*' => ['integer', 'distinct', 'exists:attributes,id'],
            'variants' => ['nullable', 'array'],
            'variants.*.price' => ['nullable', 'integer', 'min:0'],
            'variants.*.sale_price' => ['nullable', 'integer', 'min:0'],
            'variants.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'weight_gram' => ['nullable', 'integer', 'min:0'],
            'length_cm' => ['nullable', 'numeric', 'min:0'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'height_cm' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:draft,active,inactive'],
            'is_featured' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'new_image_attribute_value_ids' => ['nullable', 'array'],
            'new_image_attribute_value_ids.*' => ['nullable', 'integer', Rule::exists('attribute_values', 'id')],
            'existing_image_attribute_value_ids' => ['nullable', 'array'],
            'existing_image_attribute_value_ids.*' => ['nullable', 'integer', Rule::exists('attribute_values', 'id')],
            'primary_image' => ['nullable', 'string', 'max:255'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer', 'exists:product_images,id'],
            'delete_variant_ids' => ['sometimes', 'array'],
            'delete_variant_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('product_variants', 'id')->where('product_id', $id),
            ],
        ];
    }
}
