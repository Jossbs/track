<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('etiquetas', 'nombre')->where(
                    fn (Builder $query) => $query->where('usuario_id', $this->user()->getAuthIdentifier())
                ),
            ],
        ];
    }
}
