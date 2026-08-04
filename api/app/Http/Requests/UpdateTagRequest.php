<?php

namespace App\Http\Requests;

use App\Models\Tag;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tag = $this->route('tag');
        $tagId = $tag instanceof Tag ? $tag->getKey() : $tag;

        return [
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('etiquetas', 'nombre')
                    ->ignore($tagId)
                    ->where(
                        fn (Builder $query) => $query->where('usuario_id', $this->user()->getAuthIdentifier())
                    ),
            ],
        ];
    }
}
