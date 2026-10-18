<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routeCliente = $this->route('cliente') ?? $this->route('id');
        $cliente = $routeCliente instanceof Cliente ? $routeCliente->getKey() : $routeCliente;
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'nome' => [$required, 'string', 'max:255'],

            'nif' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('clientes', 'nif')->ignore($cliente),
            ],

            'telefone' => ['nullable', 'digits:9'],

            'email' => ['nullable', 'email', 'max:255'],

            'Localização' => ['nullable', 'string', 'max:255'],

            'tipo' => ['nullable', Rule::in(['particular', 'empresa'])],

            'estado' => ['nullable', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    public function messages(): array
    {
        return [
            // nome
            'nome.required' => 'O nome do cliente é obrigatório.',
            'nome.string'   => 'O nome deve ser um texto válido.',
            'nome.max'      => 'O nome não pode ter mais de :max caracteres.',

            // nif
            'nif.string' => 'O NIF deve ser um texto válido.',
            'nif.max'    => 'O NIF não pode ter mais de :max caracteres.',
            'nif.unique' => 'Já existe um cliente registado com este NIF.',

            // telefone
            'telefone.digits' => 'O telefone deve ter exactamente :digits dígitos.',

            // email
            'email.email' => 'Introduza um endereço de email válido.',
            'email.max'   => 'O email não pode ter mais de :max caracteres.',

            // localização
            'Localização.string' => 'A localização deve ser um texto válido.',
            'Localização.max'    => 'A localização não pode ter mais de :max caracteres.',

            // tipo
            'tipo.in' => 'O tipo de cliente deve ser "particular" ou "empresa".',

            // estado
            'estado.in' => 'O estado deve ser "Activo" ou "Inactivo".',
        ];
    }
}