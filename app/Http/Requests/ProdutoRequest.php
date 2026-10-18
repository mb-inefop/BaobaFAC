<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Produtos;

class ProdutoRequest extends FormRequest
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
        $routeProduto = $this->route('produto') ?? $this->route('id');
        $produtoId = $routeProduto instanceof Produtos ? $routeProduto->getKey() : $routeProduto;
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'nome' => [
                $required,
                'string',
                'max:255',
            ],

            'descrição' => [
                $required,
                'string',
                'max:255',
            ],

            'marca' => [
                'nullable',
                'string',
                'max:255',
            ],

            'codigo_produto' => [
                $required,
                'string',
                'max:255',
                Rule::unique('produtos', 'codigo_produto')->ignore($produtoId),
            ],

            'codigo_barra' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('produtos', 'codigo_barra')->ignore($produtoId),
            ],

            'preço_compra' => [
                $required,
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'preço_venda' => [
                $required,
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'id_categoria' => [
                $required,
                'integer',
                'exists:categorias,id',
            ],

            'IVA' => [
                $required,
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

            'id_unidade' => [
                $required,
                'integer',
                'exists:unidade_medidas,id',
            ],

            'id_stock' => [
                $required,
                'integer',
                'exists:stocks,id',
            ],

            'min_stock' => [
                $required,
                'numeric',
                'min:0',
                'decimal:0,3',
            ],

            'estado' => [
                'sometimes',
                'in:activo,inactivo',
            ],
        ];
    }
    
    public function messages(): array
    {
        return [
            'nome.required' =>
                'O nome do produto é obrigatório.',

            'nome.string' =>
                'O nome do produto deve ser um texto.',

            'nome.max' =>
                'O nome do produto não pode exceder 255 caracteres.',

            'descrição.required' =>
                'A descrição do produto é obrigatória.',

            'descrição.string' =>
                'A descrição deve ser um texto.',

            'descrição.max' =>
                'A descrição não pode exceder 255 caracteres.',

            'marca.string' =>
                'A marca deve ser um texto.',

            'codigo_produto.required' =>
                'O código do produto é obrigatório.',

            'codigo_produto.unique' =>
                'Este código de produto já está registado.',

            'codigo_barra.unique' =>
                'Este código de barras já está associado a outro produto.',

            'preço_compra.required' =>
                'O preço de compra é obrigatório.',

            'preço_compra.numeric' =>
                'O preço de compra deve ser numérico.',

            'preço_compra.min' =>
                'O preço de compra não pode ser negativo.',

            'preço_compra.decimal' =>
                'O preço de compra deve ter, no máximo, duas casas decimais.',

            'preço_venda.required' =>
                'O preço de venda é obrigatório.',

            'preço_venda.numeric' =>
                'O preço de venda deve ser numérico.',

            'preço_venda.min' =>
                'O preço de venda não pode ser negativo.',

            'preço_venda.decimal' =>
                'O preço de venda deve ter, no máximo, duas casas decimais.',

            'id_categoria.required' =>
                'A categoria do produto é obrigatória.',

            'id_categoria.integer' =>
                'O identificador da categoria deve ser um número inteiro.',

            'id_categoria.exists' =>
                'A categoria selecionada não existe.',

            'IVA.required' =>
                'A taxa de IVA é obrigatória.',

            'IVA.numeric' =>
                'A taxa de IVA deve ser numérica.',

            'IVA.between' =>
                'A taxa de IVA deve estar entre 0 e 100.',

            'IVA.decimal' =>
                'A taxa de IVA deve ter, no máximo, duas casas decimais.',

            'id_unidade.required' =>
                'A unidade de medida é obrigatória.',

            'id_unidade.integer' =>
                'O identificador da unidade deve ser um número inteiro.',

            'id_unidade.exists' =>
                'A unidade de medida selecionada não existe.',

            'id_stock.required' =>
                'O identificador do stock é obrigatório.',

            'id_stock.integer' =>
                'O identificador do stock deve ser um número inteiro.',

            'id_stock.exists' =>
                'O registo de stock selecionado não existe.',

            'min_stock.required' =>
                'O stock mínimo é obrigatório.',

            'min_stock.numeric' =>
                'O stock mínimo deve ser numérico.',

            'min_stock.min' =>
                'O stock mínimo não pode ser negativo.',

            'min_stock.decimal' =>
                'O stock mínimo deve ter, no máximo, três casas decimais.',

            'estado.in' =>
                'O estado deve ser activo ou inactivo.',
        ];
    }
}
