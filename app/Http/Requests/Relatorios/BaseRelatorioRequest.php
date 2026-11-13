<?php

namespace App\Http\Requests\Relatorios;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseRelatorioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    final public function rules(): array
    {
        return [
            'periodo' => ['sometimes', 'string', 'in:diario,semanal,mensal,anual,personalizado'],
            'data_inicio' => ['nullable', 'date_format:Y-m-d', 'required_if:periodo,personalizado', 'required_with:data_fim'],
            'data_fim' => ['nullable', 'date_format:Y-m-d', 'required_if:periodo,personalizado', 'required_with:data_inicio', 'after_or_equal:data_inicio'],
            'download' => ['sometimes', 'in:true,false,1,0,on,off,yes,no'],
            ...$this->filterRules(),
        ];
    }

    abstract protected function filterRules(): array;

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach ($this->query->keys() as $key) {
                if (! array_key_exists($key, $this->rules())) {
                    $validator->errors()->add($key, 'Este filtro não é suportado por este relatório.');
                }
            }

            if ($this->input('periodo') === 'personalizado'
                && (! $this->filled('data_inicio') || ! $this->filled('data_fim'))) {
                $validator->errors()->add('data_inicio', 'Os dois limites de data são obrigatórios para um período personalizado.');
            }

            if ($this->filled('data_inicio') xor $this->filled('data_fim')) {
                $validator->errors()->add('data_inicio', 'Informe as duas datas quando definir um intervalo.');
            }
        });
    }
}
