<?php

namespace App\Http\Requests;

use App\Models\UnidadeMedida;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnidadeMedidaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unidadeMedida = $this->route('unidadeMedida');
        $unidadeMedidaId = $unidadeMedida instanceof UnidadeMedida
            ? $unidadeMedida->id
            : $unidadeMedida;
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'nome' => [
                $required,
                'string',
                'max:255',
                Rule::unique('unidade_medidas', 'nome')->ignore($unidadeMedidaId),
            ],
            'sigla' => [
                $required,
                'string',
                'max:10',
                Rule::unique('unidade_medidas', 'sigla')->ignore($unidadeMedidaId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da unidade de medida é obrigatório.',
            'nome.string' => 'O nome da unidade de medida deve ser um texto.',
            'nome.max' => 'O nome da unidade de medida não pode exceder 255 caracteres.',
            'nome.unique' => 'Já existe uma unidade de medida com este nome.',
            'sigla.required' => 'A sigla da unidade de medida é obrigatória.',
            'sigla.string' => 'A sigla da unidade de medida deve ser um texto.',
            'sigla.max' => 'A sigla não pode exceder 10 caracteres.',
            'sigla.unique' => 'Já existe uma unidade de medida com esta sigla.',
        ];
    }
}
