<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tareas';

    protected $fillable = [
        'proyecto_id',
        'columna_id',
        'titulo',
        'descripcion',
        'fecha_inicio',
        'fecha_entrega',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_entrega' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'proyecto_id');
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(Column::class, 'columna_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class, 'tarea_id');
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class, 'tarea_id');
    }

    /**
     * La pivote se llama 'etiqueta_tarea' (diccionario de datos); Laravel
     * inferiría 'tag_task' a partir de los nombres de clase, así que hay que
     * declararla de forma explícita.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'etiqueta_tarea', 'tarea_id', 'etiqueta_id');
    }
}
