<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class AuditoriaRequest extends FormRequest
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
        return [
            'operacao_realizada' => ['required', 'string', 'max:255'],
            'modulo_alterado' => ['required', 'string', 'max:100'],
            'entidade_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            'operacao_realizada.required' => 'A descrição da operação é obrigatória.',
            'operacao_realizada.string' => 'A descrição da operação deve ser texto.',
            'operacao_realizada.max' => 'A descrição da operação não pode exceder 255 caracteres.',
            'modulo_alterado.required' => 'O nome do módulo é obrigatório.',
            'modulo_alterado.string' => 'O nome do módulo deve ser texto.',
            'modulo_alterado.max' => 'O nome do módulo não pode exceder 100 caracteres.',
            'entidade_id.integer' => 'O identificador da entidade deve ser numérico.',
            'entidade_id.min' => 'O identificador da entidade deve ser maior que zero.',
        ];
    }
}
