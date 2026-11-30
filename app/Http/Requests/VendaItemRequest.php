<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VendaItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCreate = $this->isMethod('POST');
        $isPatch = $this->isMethod('PATCH');
        $isDelete = $this->isMethod('DELETE');
        $isUpdate = ! $isCreate && ! $isDelete;
        $required = $isPatch ? 'sometimes' : 'required';

        $rules = [
            'produto_id' => $isDelete || $isUpdate
                ? ['prohibited']
                : [$required, 'integer', 'exists:produtos,id'],
            'item_id' => $isUpdate ? ['required', 'integer', 'exists:venda_itens,id'] : ['prohibited'],
            'quantidade' => [$isDelete ? 'sometimes' : $required, 'integer', 'min:1'],
            'desconto' => ['sometimes', 'numeric', 'between:0,100', 'decimal:0,2'],
            'preco_unitario' => ['prohibited'],
            'taxa_iva' => ['prohibited'],
            'valor_iva' => ['prohibited'],
            'subtotal' => ['prohibited'],
            'total' => ['prohibited'],
            'credencial' => $isDelete ? ['required', 'string', 'min:32', 'max:255'] : ['prohibited'],
            'motivo' => $isDelete ? ['sometimes', 'string', 'max:255'] : ['prohibited'],
            'id' => $isDelete ? ['required', 'integer', 'exists:produtos,id'] : ['prohibited'],
        ];

        if ($isCreate) {
            $rules['venda_id'] = ['required', 'integer', 'exists:vendas,id'];
        } else {
            $rules['venda_id'] = ['prohibited'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'venda_id.required' => 'A venda é obrigatória.',
            'venda_id.exists' => 'A venda seleccionada não existe.',
            'venda_id.prohibited' => 'A venda associada ao item não pode ser alterada.',
            'item_id.required' => 'O item da venda é obrigatório.',
            'item_id.exists' => 'O item seleccionado não existe.',
            'item_id.prohibited' => 'O item só pode ser indicado durante a actualização.',
            'id.required' => 'O produto do item a remover é obrigatório.',
            'id.exists' => 'O produto seleccionado não existe.',
            'produto_id.required' => 'O produto é obrigatório.',
            'produto_id.exists' => 'O produto seleccionado não existe.',
            'quantidade.required' => 'A quantidade é obrigatória.',
            'quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'quantidade.min' => 'A quantidade deve ser, pelo menos, 1.',
            'desconto.numeric' => 'O desconto deve ser numérico.',
            'desconto.between' => 'O desconto deve estar entre 0 e 100 por cento.',
            'desconto.decimal' => 'O desconto deve ter, no máximo, duas casas decimais.',
            'preco_unitario.prohibited' => 'O preço unitário é obtido do produto.',
            'taxa_iva.prohibited' => 'A taxa de IVA é obtida do produto.',
            'valor_iva.prohibited' => 'O valor do IVA é calculado pelo backend.',
            'subtotal.prohibited' => 'O subtotal é calculado pelo backend.',
            'total.prohibited' => 'O total é calculado pelo backend.',
            'credencial.required' => 'A credencial de autorização é obrigatória.',
            'credencial.string' => 'A credencial de autorização deve ser um texto.',
            'credencial.min' => 'A credencial de autorização é inválida.',
            'credencial.max' => 'A credencial de autorização é inválida.',
            'motivo.max' => 'O motivo não pode ter mais de 255 caracteres.',
        ];
    }
}
