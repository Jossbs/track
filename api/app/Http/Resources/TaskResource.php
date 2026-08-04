<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'proyecto_id' => $this->proyecto_id,
            'columna_id' => $this->columna_id,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'fecha_inicio' => $this->fecha_inicio,
            'fecha_entrega' => $this->fecha_entrega,
            'notas' => $this->notas,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'columna' => new ColumnResource($this->whenLoaded('column')),
            'subtareas' => SubtaskResource::collection($this->whenLoaded('subtasks')),
            'entregables' => DeliverableResource::collection($this->whenLoaded('deliverables')),
            'etiquetas' => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
