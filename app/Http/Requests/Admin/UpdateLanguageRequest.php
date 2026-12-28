<?php

namespace App\Http\Requests\Admin;

use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLanguageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        /** @var Language $language */
        $language = $this->route('language');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:10',
                'alpha_dash',
                Rule::unique('languages', 'code')->ignore($language->id),
            ],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Укажите название языка.',
            'code.required' => 'Укажите код языка.',
            'code.unique' => 'Такой код языка уже существует.',
            'code.alpha_dash' => 'Код может содержать только латинские буквы, цифры, дефисы и подчёркивания.',
            'sort_order.integer' => 'Порядок сортировки должен быть целым числом.',
        ];
    }
}
