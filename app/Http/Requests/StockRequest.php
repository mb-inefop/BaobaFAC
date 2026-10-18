<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'quantidade' => [$required, 'numeric', 'min:0', 'decimal:0,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantidade.required' => 'A quantidade em stock é obrigatória.',
            'quantidade.numeric' => 'A quantidade em stock deve ser numérica.',
            'quantidade.min' => 'A quantidade em stock não pode ser negativa.',
            'quantidade.decimal' => 'A quantidade em stock deve ter, no máximo, três casas decimais.',
        ];
    }
}
