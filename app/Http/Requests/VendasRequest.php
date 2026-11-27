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
            'itens' => ['prohibited'],
        ];

        if ($this->isMethod('POST')) {
            $rules['estado'] = ['prohibited'];
            $rules['itens'] = ['sometimes', 'array', 'min:1'];
            $rules['itens.*'] = ['required', 'array'];
            $rules['itens.*.venda_id'] = ['prohibited'];
            $rules['itens.*.produto_id'] = ['required', 'integer', 'exists:produtos,id'];
            $rules['itens.*.quantidade'] = ['required', 'integer', 'min:1'];
            $rules['itens.*.desconto'] = ['sometimes', 'numeric', 'between:0,100', 'decimal:0,2'];
            $rules['itens.*.preco_unitario'] = ['prohibited'];
            $rules['itens.*.taxa_iva'] = ['prohibited'];
            $rules['itens.*.valor_iva'] = ['prohibited'];
            $rules['itens.*.subtotal'] = ['prohibited'];
            $rules['itens.*.total'] = ['prohibited'];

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
            'itens.array' => 'Os itens da venda devem ser enviados como uma lista.',
            'itens.min' => 'A lista deve conter pelo menos um item quando for enviada.',
            'itens.*.array' => 'Cada item deve ser enviado como um objecto.',
            'itens.*.venda_id.prohibited' => 'A venda é associada ao item pelo backend.',
            'itens.*.produto_id.required' => 'O produto é obrigatório em cada item.',
            'itens.*.produto_id.exists' => 'Um dos produtos seleccionados não existe.',
            'itens.*.quantidade.required' => 'A quantidade é obrigatória em cada item.',
            'itens.*.quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'itens.*.quantidade.min' => 'A quantidade deve ser, pelo menos, 1.',
            'itens.*.desconto.numeric' => 'O desconto deve ser numérico.',
            'itens.*.desconto.between' => 'O desconto deve estar entre 0 e 100 por cento.',
            'itens.*.desconto.decimal' => 'O desconto deve ter, no máximo, duas casas decimais.',
            'itens.*.preco_unitario.prohibited' => 'O preço unitário é obtido do produto.',
            'itens.*.taxa_iva.prohibited' => 'A taxa de IVA é obtida do produto.',
            'itens.*.valor_iva.prohibited' => 'O valor do IVA é calculado pelo backend.',
            'itens.*.subtotal.prohibited' => 'O subtotal é calculado pelo backend.',
            'itens.*.total.prohibited' => 'O total é calculado pelo backend.',
            'itens.prohibited' => 'Os itens só podem ser enviados ao criar uma venda.',
            'subtotal.prohibited' => 'O subtotal da venda é calculado pelo backend.',
            'desconto_total.prohibited' => 'O desconto total da venda é calculado pelo backend.',
            'total_iva.prohibited' => 'O total do IVA é calculado pelo backend.',
            'total.prohibited' => 'O total da venda é calculado pelo backend.',
            'estado.prohibited' => 'O estado inicial da venda é definido pelo backend.',
            'estado.in' => 'Só é possível cancelar uma venda pendente.',
        ];
    }
}
