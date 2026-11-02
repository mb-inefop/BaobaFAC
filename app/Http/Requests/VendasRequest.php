<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VendasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'cliente_id' => ['sometimes', 'nullable', 'integer', 'exists:clientes,id'],
            'codigo_venda' => ['prohibited'],
            'user_id' => ['prohibited'],
            'subtotal' => ['prohibited'],
            'desconto_total' => ['prohibited'],
            'total_iva' => ['prohibited'],
            'total' => ['prohibited'],
        ];

        if ($this->isMethod('POST')) {
            $rules['estado'] = ['prohibited'];

            return $rules;
        }

        $rules['estado'] = ['sometimes', Rule::in(['cancelada'])];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'codigo_venda.prohibited' => 'O código da venda é gerado pelo backend.',
            'user_id.prohibited' => 'O utilizador da venda é obtido da sessão autenticada.',
            'cliente_id.integer' => 'O identificador do cliente deve ser um número inteiro.',
            'cliente_id.exists' => 'O cliente seleccionado não existe.',
            'subtotal.prohibited' => 'O subtotal da venda é calculado pelo backend.',
            'desconto_total.prohibited' => 'O desconto total da venda é calculado pelo backend.',
            'total_iva.prohibited' => 'O total do IVA é calculado pelo backend.',
            'total.prohibited' => 'O total da venda é calculado pelo backend.',
            'estado.prohibited' => 'O estado inicial da venda é definido pelo backend.',
            'estado.in' => 'Só é possível cancelar uma venda pendente.',
        ];
    }
}
