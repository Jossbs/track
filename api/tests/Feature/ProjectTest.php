<?php

namespace Tests\Feature;

use App\Models\Column;
use App\Models\Deliverable;
use App\Models\Project;
use App\Models\Subtask;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_un_proyecto_lo_asocia_al_usuario_autenticado(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects', [
                'nombre' => 'Rediseño del tablero',
                'descripcion' => 'Fase 1 del MVP.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Rediseño del tablero');

        $this->assertDatabaseHas('proyectos', [
            'nombre' => 'Rediseño del tablero',
            'usuario_id' => $user->id,
        ]);
    }

    public function test_el_usuario_id_enviado_por_el_cliente_se_ignora(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects', [
                'nombre' => 'Intento de suplantación',
                'usuario_id' => $otro->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('proyectos', [
            'nombre' => 'Intento de suplantación',
            'usuario_id' => $user->id,
        ]);
    }

    public function test_no_se_puede_crear_un_proyecto_sin_autenticacion(): void
    {
        $this->postJson('/api/v1/projects', ['nombre' => 'Sin token'])
            ->assertUnauthorized();
    }

    public function test_el_nombre_es_obligatorio(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/v1/projects', ['descripcion' => 'Solo descripción'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nombre');
    }

    public function test_el_usuario_puede_consultar_actualizar_y_eliminar_su_proyecto(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user, 'user')->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonPath('data.0.id', $project->id);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}", [
                'nombre' => 'Proyecto actualizado',
            ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Proyecto actualizado');

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/projects/{$project->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('proyectos', ['id' => $project->id]);
    }

    public function test_eliminar_un_proyecto_limpia_sus_recursos_dependientes(): void
    {
        $user = User::factory()->create();
        $column = Column::factory()->for($user, 'user')->create();
        $project = Project::factory()->for($user, 'user')->create();
        $task = Task::factory()->for($project, 'project')->for($column, 'column')->create();
        $subtask = Subtask::factory()->for($task, 'task')->create();
        $deliverable = Deliverable::factory()->for($task, 'task')->create();
        $tag = Tag::factory()->for($user, 'user')->create();
        $task->tags()->attach($tag);

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/projects/{$project->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('tareas', ['id' => $task->id]);
        $this->assertDatabaseMissing('subtareas', ['id' => $subtask->id]);
        $this->assertDatabaseMissing('entregables', ['id' => $deliverable->id]);
        $this->assertDatabaseMissing('etiqueta_tarea', [
            'tarea_id' => $task->id,
            'etiqueta_id' => $tag->id,
        ]);
    }
}
