<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderColumnsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'columnas' => ['required', 'array', 'min:1'],
            'columnas.*.id' => ['required', 'integer', 'distinct'],
            'columnas.*.orden' => ['required', 'integer', 'min:0', 'max:32767'],
        ];
    }
}
