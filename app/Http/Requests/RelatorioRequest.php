<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RelatorioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periodo' => ['nullable', 'string', 'in:diario,semanal,mensal,anual,personalizado'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'operador_id' => ['nullable', 'integer', 'min:1'],
            'produto_id' => ['nullable', 'integer', 'min:1'],
            'metodo_pagamento_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $inicio = $this->input('data_inicio');
            $fim = $this->input('data_fim');

            if ($inicio && $fim && $fim < $inicio) {
                $validator->errors()->add('data_fim', 'A data final não pode ser anterior à data inicial.');
            }
        });
    }
}
