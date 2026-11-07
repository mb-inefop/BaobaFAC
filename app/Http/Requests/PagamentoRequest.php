<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PagamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'metodo_pagamento_id' => ['required', 'integer', 'exists:metodos_pagamento,id'],
            'valor' => [
                'required',
                'string',
                'regex:/^(?:0|[1-9][0-9]{0,12})(?:\\.[0-9]{1,2})?$/',
            ],
            'referencia' => ['nullable', 'string', 'max:150'],
            'observacoes' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (array_diff(
                array_keys($this->all()),
                ['metodo_pagamento_id', 'valor', 'referencia', 'observacoes']
            ) as $field) {
                $validator->errors()->add($field, 'Este campo não é permitido neste pedido.');
            }
        });
    }
}
