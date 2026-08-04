<?php

namespace Tests\Feature;

use App\Models\Column;
use App\Models\Deliverable;
use App\Models\Project;
use App\Models\Subtask;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifica que las reglas de integridad del diccionario de datos estén en el
 * esquema y no solo en el código de aplicación.
 */
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrar_un_usuario_arrastra_su_tablero_completo(): void
    {
        $user = User::factory()->create();
        $column = Column::factory()->for($user, 'user')->create();
        $project = Project::factory()->for($user, 'user')->create();
        $task = Task::factory()->for($project, 'project')->for($column, 'column')->create();
        Subtask::factory()->for($task, 'task')->create();
        Deliverable::factory()->for($task, 'task')->create();
        $tag = Tag::factory()->for($user, 'user')->create();
        $task->tags()->attach($tag);

        $user->delete();

        $this->assertDatabaseCount('proyectos', 0);
        $this->assertDatabaseCount('columnas', 0);
        $this->assertDatabaseCount('tareas', 0);
        $this->assertDatabaseCount('subtareas', 0);
        $this->assertDatabaseCount('entregables', 0);
        $this->assertDatabaseCount('etiquetas', 0);
        $this->assertDatabaseCount('etiqueta_tarea', 0);
    }

    public function test_borrar_una_columna_arrastra_sus_tareas(): void
    {
        $user = User::factory()->create();
        $column = Column::factory()->for($user, 'user')->create();
        $project = Project::factory()->for($user, 'user')->create();
        Task::factory()->for($project, 'project')->for($column, 'column')->create();

        $column->delete();

        $this->assertDatabaseCount('tareas', 0);
    }

    public function test_un_usuario_no_puede_repetir_el_nombre_de_una_etiqueta(): void
    {
        $user = User::factory()->create();
        Tag::factory()->for($user, 'user')->create(['nombre' => 'Urgente']);

        $this->expectException(QueryException::class);

        Tag::factory()->for($user, 'user')->create(['nombre' => 'Urgente']);
    }

    public function test_dos_usuarios_pueden_tener_una_etiqueta_con_el_mismo_nombre(): void
    {
        Tag::factory()->for(User::factory()->create(), 'user')->create(['nombre' => 'Urgente']);
        Tag::factory()->for(User::factory()->create(), 'user')->create(['nombre' => 'Urgente']);

        $this->assertDatabaseCount('etiquetas', 2);
    }

    public function test_la_pivote_no_admite_vinculos_duplicados(): void
    {
        $user = User::factory()->create();
        $column = Column::factory()->for($user, 'user')->create();
        $project = Project::factory()->for($user, 'user')->create();
        $task = Task::factory()->for($project, 'project')->for($column, 'column')->create();
        $tag = Tag::factory()->for($user, 'user')->create();

        $task->tags()->attach($tag);

        $this->expectException(QueryException::class);

        $task->tags()->attach($tag);
    }
}
