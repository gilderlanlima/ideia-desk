<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Rules\Cnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-platform');
    }

    protected function prepareForValidation(): void
    {
        $digits = fn (string $field) => preg_replace('/\D/', '', (string) $this->input($field)) ?: null;

        $this->merge([
            'cnpj' => $digits('cnpj'),
            'zip_code' => $digits('zip_code'),
            'state' => $this->filled('state') ? mb_strtoupper($this->input('state')) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'legal_name' => ['required', 'string', 'max:180'],
            'trade_name' => ['required', 'string', 'max:180'],
            'cnpj' => ['nullable', new Cnpj, Rule::unique('companies', 'cnpj')->ignore($this->route('company'))],
            'unit_label' => ['nullable', 'string', 'max:30'],
            'brand' => ['nullable', 'string', 'max:80'],
            'manager_name' => ['nullable', 'string', 'max:120'],
            'state_registration' => ['nullable', 'string', 'max:30'],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('companies', 'code')->ignore($this->route('company'))],
            'tax_regime' => ['nullable', Rule::in(Company::TAX_REGIMES)],
            'zip_code' => ['nullable', 'digits:8'],
            'street' => ['nullable', 'string', 'max:180'],
            'number' => ['nullable', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'alpha', 'size:2'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:180'],
            'timezone' => ['required', 'timezone:all'],
            'is_active' => ['boolean'],
            // SVG fica fora: pode carregar script
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }
}
