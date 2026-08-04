<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubtaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tarea_id' => $this->tarea_id,
            'nombre' => $this->nombre,
            'completada' => $this->completada,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
