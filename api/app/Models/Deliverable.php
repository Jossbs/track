<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deliverable extends Model
{
    use HasFactory;

    protected $table = 'entregables';

    protected $fillable = [
        'tarea_id',
        'nombre',
        'url',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'tarea_id');
    }
}
