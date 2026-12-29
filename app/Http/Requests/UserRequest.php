<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-platform');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active'), 'is_master' => $this->boolean('is_master')]);
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'is_active' => ['boolean'],
            'is_master' => ['boolean'],
            // Vínculo já no cadastro (opcional)
            'company_id' => ['nullable', Rule::exists('companies', 'id')->where('is_active', true)],
            'role_id' => ['required_with:company_id', 'nullable', Rule::exists('roles', 'id')],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            // Impede que o último acesso de administração se tranque para fora
            if ($this->route('user')?->is($this->user()) && (! $this->boolean('is_active') || ! $this->boolean('is_master'))) {
                $validator->errors()->add('is_master', 'Você não pode desativar nem tirar o perfil master da própria conta.');
            }
        }];
    }
}
