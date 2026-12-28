<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var \App\Models\Product $product */
        $product = $this->route('product');

        $directionId = $this->input(
            'direction_id',
            $product->direction_id
        );

        return [
            'direction_id' => [
                'required',
                'integer',
                Rule::exists('directions', 'id')
                    ->where(function ($query) use ($product) {
                        $query->where('is_active', true)
                            ->orWhere('id', $product->direction_id);
                    }),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('products', 'slug')
                    ->where('direction_id', $directionId)
                    ->ignore($product->id),
            ],
            'description' => ['nullable', 'string', 'max:10000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}