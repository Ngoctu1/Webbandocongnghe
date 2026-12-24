<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id'     => ['required', 'exists:categories,id'],
            'brand'           => ['required', 'string', 'max:100'],
            'name'            => ['required', 'string', 'max:200'],
            'thumbnail_file'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'thumbnail_url'   => ['nullable', 'url', 'max:255'],
            'description'     => ['nullable', 'string'],
            'spec_keys'       => ['nullable', 'array'],
            'spec_keys.*'     => ['nullable', 'string', 'max:100'],
            'spec_values'     => ['nullable', 'array'],
            'spec_values.*'   => ['nullable', 'string', 'max:255'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:120'],
        ];
    }

    public function parsedSpecs(): ?array
    {
        $keys = $this->input('spec_keys', []);
        $values = $this->input('spec_values', []);
        $specs = [];

        foreach ($keys as $idx => $key) {
            $k = trim((string) $key);
            $v = trim((string) ($values[$idx] ?? ''));
            if ($k !== '' && $v !== '') {
                $specs[$k] = $v;
            }
        }

        return empty($specs) ? null : $specs;
    }
}
