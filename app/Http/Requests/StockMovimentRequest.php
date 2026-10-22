<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockMovimentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stock_id' => ['required', 'integer', 'exists:stocks,id'],
            'tipo' => ['required', Rule::in(['entrada', 'saida', 'ajuste'])],
            'quantidade' => [
                'required',
                'integer',
                $this->input('tipo') === 'ajuste' ? 'min:0' : 'min:1',
            ],
            'motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
