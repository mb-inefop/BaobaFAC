<?php

namespace App\Http\Requests;

use App\Models\Empresa;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EmpresaRequest extends FormRequest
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
        $empresa = $this->route('id');
        return [
            'nome' => [
                'required',
                'min:3'
            ],

            'nif' => [
                'required',
                'min:10',
                'int'
            ],
            'endereco' => [
                'string',
                'required'
            ],
            'email' => [
                'email',
                'max:255',
                'unique:users,email' . ($empresa ? ',' . $empresa : '')
            ],
            'telefone' => [
                'numeric',
                'digits:9',
            ],
            'logo' => [
                'string',
                'nullable'
            ]

        ];
    }

    public function messages()
    {

        return [
            'nome.required' => ['o nome da empresa é obrigatorio'],
            'nome.min' => ['o nome da empresa deve ter no minimo 3 digitos'],
            'nif.required' => ['nif é obrigatorio para o cadastramento da empresa'],
            'nif.min' => ['o nif deve ter 9 nove digitos'],
            'nif.int' => ['o nif deve conter apenas valores numericos'],
            'email.required' => 'O email é obrigatório.',
            'email.email' => 'Introduz um email válido.',
            'email.max' => 'O email não pode ter mais de :max caracteres.',
            'email.unique' => 'Este email já está registado.',
            'telefone.required' => 'O telefone é obrigatório.',
            'telefone.numeric' => 'O telefone deve conter apenas números.',
            'telefone.digits' => 'O telefone deve ter exactamente :digits dígitos.',


        ];
    }
}
