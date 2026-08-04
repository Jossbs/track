<?php

namespace Tests\Feature;

use App\Models\Column;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_usuario_puede_operar_el_tablero_completo(): void
    {
        $user = User::factory()->create();
        $columns = Column::factory()->for($user, 'user')->count(2)->sequence(
            ['nombre' => 'Por hacer', 'orden' => 0],
            ['nombre' => 'Hecho', 'orden' => 1],
        )->create();
        $project = Project::factory()->for($user, 'user')->create();
        $tag = Tag::factory()->for($user, 'user')->create(['nombre' => 'Backend']);

        $taskResponse = $this->actingAs($user, 'sanctum')->postJson(
            "/api/v1/projects/{$project->id}/tasks",
            [
                'columna_id' => $columns[0]->id,
                'titulo' => 'Implementar API',
                'descripcion' => 'Completar el tablero.',
                'fecha_inicio' => '2026-08-01 09:00:00',
                'fecha_entrega' => '2026-08-05 18:00:00',
                'etiqueta_ids' => [$tag->id],
            ]
        );

        $taskResponse->assertCreated()
            ->assertJsonPath('data.titulo', 'Implementar API')
            ->assertJsonPath('data.etiquetas.0.id', $tag->id);

        $taskId = $taskResponse->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/tasks/{$taskId}/subtasks", [
                'nombre' => 'Agregar pruebas',
            ])
            ->assertCreated()
            ->assertJsonPath('data.completada', false);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/tasks/{$taskId}/deliverables", [
                'nombre' => 'Pull request',
                'url' => 'https://example.com/pull-request',
            ])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Pull request');

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/tasks/{$taskId}", [
                'columna_id' => $columns[1]->id,
                'etiqueta_ids' => [],
            ])
            ->assertOk()
            ->assertJsonPath('data.columna_id', $columns[1]->id)
            ->assertJsonCount(0, 'data.etiquetas');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.tareas.0.id', $taskId)
            ->assertJsonPath('data.tareas.0.subtareas.0.nombre', 'Agregar pruebas');
    }

    public function test_los_recursos_de_otro_usuario_no_son_accesibles(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $column = Column::factory()->for($owner, 'user')->create();
        $project = Project::factory()->for($owner, 'user')->create();
        $tag = Tag::factory()->for($owner, 'user')->create();
        $task = Task::factory()
            ->for($project, 'project')
            ->for($column, 'column')
            ->create();

        $this->actingAs($attacker, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}")
            ->assertNotFound();

        $this->actingAs($attacker, 'sanctum')
            ->getJson("/api/v1/tasks/{$task->id}")
            ->assertNotFound();

        $this->actingAs($attacker, 'sanctum')
            ->getJson("/api/v1/columns/{$column->id}")
            ->assertNotFound();

        $this->actingAs($attacker, 'sanctum')
            ->getJson("/api/v1/tags/{$tag->id}")
            ->assertNotFound();
    }

    public function test_no_se_puede_mover_una_tarea_a_recursos_de_otro_usuario(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $ownerColumn = Column::factory()->for($owner, 'user')->create();
        $attackerColumn = Column::factory()->for($attacker, 'user')->create();
        $project = Project::factory()->for($attacker, 'user')->create();
        $ownerTag = Tag::factory()->for($owner, 'user')->create();

        $this->actingAs($attacker, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/tasks", [
                'columna_id' => $ownerColumn->id,
                'titulo' => 'Tarea inválida',
                'etiqueta_ids' => [$ownerTag->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['columna_id', 'etiqueta_ids.0']);

        $this->actingAs($attacker, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/tasks", [
                'columna_id' => $attackerColumn->id,
                'titulo' => 'Tarea válida',
            ])
            ->assertCreated();
    }

    public function test_reordenar_columnas_y_eliminar_una_columna_con_tareas(): void
    {
        $user = User::factory()->create();
        $columns = Column::factory()->for($user, 'user')->count(2)->sequence(
            ['orden' => 0],
            ['orden' => 1],
        )->create();
        $project = Project::factory()->for($user, 'user')->create();
        Task::factory()->for($project, 'project')->for($columns[0], 'column')->create();

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/columns/reorder', [
                'columnas' => [
                    ['id' => $columns[0]->id, 'orden' => 1],
                    ['id' => $columns[1]->id, 'orden' => 0],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.0.id', $columns[1]->id)
            ->assertJsonPath('data.1.id', $columns[0]->id);

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/columns/{$columns[0]->id}")
            ->assertStatus(409);

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/columns/{$columns[1]->id}")
            ->assertNoContent();
    }
}
