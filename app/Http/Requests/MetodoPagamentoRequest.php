<?php

namespace App\Http\Requests;

use App\Models\MetodoPagamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MetodoPagamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routeMetodo = $this->route('metodo');
        $metodoId = $routeMetodo instanceof MetodoPagamento ? $routeMetodo->id : $routeMetodo;
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'nome' => [$required, 'string', 'max:255'],
            'codigo' => [
                $required,
                'string',
                'max:30',
                Rule::unique('metodos_pagamento', 'codigo')->ignore($metodoId),
            ],
            'estado' => [$required, Rule::in(['activo', 'inactivo'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (array_diff(array_keys($this->all()), ['nome', 'codigo', 'estado']) as $field) {
                $validator->errors()->add($field, 'Este campo não é permitido neste pedido.');
            }
        });
    }
}
