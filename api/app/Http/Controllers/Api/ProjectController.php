<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        return ProjectResource::collection(
            $request->user()->projects()->latest()->get()
        );
    }

    /**
     * Almacena un recurso recién creado en el almacenamiento.
     *
     * Nota como inyectamos 'StoreProjectRequest' en lugar del 'Request' genérico.
     * Si el código llega a la primera línea de esta función, significa que
     * los datos YA fueron validados exitosamente.
     */
    public function store(StoreProjectRequest $request)
    {
        // Creamos a través de la relación del usuario autenticado: así el
        // 'usuario_id' nunca llega desde el cliente y no se puede falsificar.
        $project = $request->user()->projects()->create($request->validated());

        // Retornamos el proyecto envuelto en nuestro Resource.
        // Laravel automáticamente le asignará un código HTTP 201 (Created)
        return new ProjectResource($project);
    }

    public function show(Request $request, Project $project): ProjectResource
    {
        $project = $this->ownedProject($request, $project)->load([
            'tasks' => fn ($query) => $query
                ->with(['column', 'subtasks', 'deliverables', 'tags'])
                ->latest(),
        ]);

        return new ProjectResource($project);
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $project = $this->ownedProject($request, $project);
        $project->update($request->validated());

        return new ProjectResource($project->refresh());
    }

    public function destroy(Request $request, Project $project)
    {
        $project = $this->ownedProject($request, $project);

        DB::transaction(function () use ($project): void {
            $project->tasks()->with(['subtasks', 'deliverables', 'tags'])->get()->each(
                function (Task $task): void {
                    $task->tags()->detach();
                    $task->subtasks()->delete();
                    $task->deliverables()->delete();
                    $task->delete();
                }
            );
            $project->delete();
        });

        return response()->noContent();
    }

    private function ownedProject(Request $request, Project $project): Project
    {
        return $request->user()->projects()
            ->whereKey($project->getKey())
            ->firstOrFail();
    }
}
