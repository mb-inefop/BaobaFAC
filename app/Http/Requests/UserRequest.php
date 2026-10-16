<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use App\Models\User;
class UserRequest extends FormRequest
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
        // No POST (criar) os campos são obrigatórios; no PUT/PATCH (editar) são opcionais
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        // Id do utilizador que está a ser editado (null ao criar)
        $routeUser = $this->route('user') ?? $this->route('id');
        $userId = $routeUser instanceof User ? $routeUser->getKey() : $routeUser;

        return [
            'name' => [
                $required,
                'string',
                'min:3',
                'max:255',
            ],
            'email' => [
                $required,
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'BI' => [
                $required,
                'string',
                'regex:/^\d{7}[A-Z]{2}\d{3}$/',
                Rule::unique('users', 'BI')->ignore($userId),
            ],
            'telefone' => [
                $required,
                'numeric',
                'digits:9',
            ],
            'pin_caixa' => [
                'nullable',
                'digits_between:4,6',
            ],
            'role' => [
                'nullable',
                Rule::in(['Admin', 'Gerente', 'Caixa']),
            ],
            'estado' => [
                'sometimes',
                Rule::in(['Activo', 'Inactivo']),
            ],
            'password' => [
                $required,
                'string',
                'min:8',
                'max:64',
            ],
        ];
    }
    public function messages(): array
    {
        return [
            // name
            'name.required' => 'O nome é obrigatório.',
            'name.string'   => 'O nome deve ser um texto.',
            'name.min'      => 'O nome deve ter pelo menos :min caracteres.',
            'name.max'      => 'O nome não pode ter mais de :max caracteres.',

            // email
            'email.required' => 'O email é obrigatório.',
            'email.email'    => 'Introduz um email válido.',
            'email.max'      => 'O email não pode ter mais de :max caracteres.',
            'email.unique'   => 'Este email já está registado.',

            // BI
            'BI.required' => 'O BI é obrigatório.',
            'BI.string'   => 'O BI deve ser um texto.',
            'BI.regex'    => 'O BI tem um formato inválido (exemplo: 0092772LA010).',
            'BI.unique'   => 'Este BI já está registado.',

            // telefone
            'telefone.required' => 'O telefone é obrigatório.',
            'telefone.numeric'  => 'O telefone deve conter apenas números.',
            'telefone.digits'   => 'O telefone deve ter exactamente :digits dígitos.',

            // pin_caixa
            'pin_caixa.digits_between' => 'O PIN da caixa deve ter entre :min e :max dígitos.',

            // role
            'role.in' => 'O perfil seleccionado é inválido. Valores permitidos: Admin, Gerente ou Caixa.',

            // estado
            'estado.in' => 'O estado seleccionado é inválido. Valores permitidos: Activo ou Inactivo.',

            // password
            'password.required' => 'A palavra-passe é obrigatória.',
            'password.string'   => 'A palavra-passe deve ser um texto.',
            'password.min'      => 'A palavra-passe deve ter pelo menos :min caracteres.',
            'password.max'      => 'A palavra-passe não pode ter mais de :max caracteres.',
        ];
    }
     protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'status'  => false,
                'message' => 'Dados inválidos.',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }


}
