<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Los nombres de clase van en inglés (convención de Laravel) y el esquema
     * en español, siguiendo el diccionario de datos de la Fase 1.
     */
    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'usuario_id');
    }

    public function columns(): HasMany
    {
        return $this->hasMany(Column::class, 'usuario_id');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class, 'usuario_id');
    }
}
