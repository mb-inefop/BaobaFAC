<?php

namespace App\Http\Requests;

use App\Models\Stock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routeStock = $this->route('stock');
        $stockId = $routeStock instanceof Stock ? $routeStock->getKey() : $routeStock;
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'produto_id' => [
                $required,
                'integer',
                'exists:produtos,id',
                Rule::unique('stocks', 'produto_id')->ignore($stockId),
            ],
            'quantidade' => [$required, 'integer', 'min:0'],
            'quantidade_minima' => [$required, 'integer', 'min:0'],
        ];
    }
}
