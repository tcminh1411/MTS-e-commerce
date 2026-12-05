<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use Illuminate\Foundation\Http\FormRequest;

class BannerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('content.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url', 'max:500'],
            'link' => ['nullable', 'string', 'max:500'],
            'position' => ['required', 'string', 'in:'.implode(',', array_keys(Banner::POSITIONS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->route('banner') && ! $this->hasFile('image_file') && blank($this->input('image_url'))) {
                $validator->errors()->add('image_file', 'Vui lòng upload ảnh hoặc nhập URL ảnh.');
                $validator->errors()->add('image_url', 'Vui lòng upload ảnh hoặc nhập URL ảnh.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'image_file.image' => 'File phải là ảnh.',
            'image_file.mimes' => 'Chỉ chấp nhận JPG, PNG, WEBP.',
            'image_file.max' => 'Ảnh tối đa 2MB.',
            'image_url.url' => 'URL ảnh không hợp lệ.',
            'position.required' => 'Vui lòng chọn vị trí.',
            'position.in' => 'Vị trí không hợp lệ.',
        ];
    }

    public function normalized(): array
    {
        $data = $this->validated();
        $data['is_active'] = $this->boolean('is_active');

        return $data;
    }
}
