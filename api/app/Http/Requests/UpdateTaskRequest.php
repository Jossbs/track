<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->getAuthIdentifier();

        return [
            'columna_id' => [
                'sometimes',
                'integer',
                Rule::exists('columnas', 'id')->where(
                    fn (Builder $query) => $query->where('usuario_id', $userId)
                ),
            ],
            'titulo' => ['sometimes', 'required', 'string', 'max:255'],
            'descripcion' => ['sometimes', 'nullable', 'string'],
            'fecha_inicio' => ['sometimes', 'nullable', 'date'],
            'fecha_entrega' => ['sometimes', 'nullable', 'date', 'after_or_equal:fecha_inicio'],
            'notas' => ['sometimes', 'nullable', 'string'],
            'etiqueta_ids' => ['sometimes', 'nullable', 'array'],
            'etiqueta_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('etiquetas', 'id')->where(
                    fn (Builder $query) => $query->where('usuario_id', $userId)
                ),
            ],
        ];
    }
}
