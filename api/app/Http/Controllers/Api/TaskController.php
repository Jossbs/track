<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $project = $this->ownedProject($request, $project);

        return TaskResource::collection(
            $project->tasks()
                ->with(['column', 'subtasks', 'deliverables', 'tags'])
                ->latest()
                ->get()
        );
    }

    public function store(StoreTaskRequest $request, Project $project): TaskResource
    {
        $project = $this->ownedProject($request, $project);
        $data = $request->validated();
        $tagIds = $data['etiqueta_ids'] ?? null;
        $task = $project->tasks()->create(Arr::except($data, ['etiqueta_ids']));

        if ($tagIds !== null || array_key_exists('etiqueta_ids', $data)) {
            $task->tags()->sync($tagIds ?? []);
        }

        return new TaskResource($this->withRelations($task));
    }

    public function show(Request $request, Task $task): TaskResource
    {
        return new TaskResource($this->withRelations($this->ownedTask($request, $task)));
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $task = $this->ownedTask($request, $task);
        $data = $request->validated();
        $tagIds = $data['etiqueta_ids'] ?? null;
        $task->update(Arr::except($data, ['etiqueta_ids']));

        if ($tagIds !== null || array_key_exists('etiqueta_ids', $data)) {
            $task->tags()->sync($tagIds ?? []);
        }

        return new TaskResource($this->withRelations($task->refresh()));
    }

    public function destroy(Request $request, Task $task)
    {
        $task = $this->ownedTask($request, $task);

        DB::transaction(function () use ($task): void {
            $task->tags()->detach();
            $task->subtasks()->delete();
            $task->deliverables()->delete();
            $task->delete();
        });

        return response()->noContent();
    }

    private function withRelations(Task $task): Task
    {
        return $task->load(['column', 'subtasks', 'deliverables', 'tags']);
    }

    private function ownedProject(Request $request, Project $project): Project
    {
        return $request->user()->projects()
            ->whereKey($project->getKey())
            ->firstOrFail();
    }

    private function ownedTask(Request $request, Task $task): Task
    {
        return Task::query()
            ->whereKey($task->getKey())
            ->whereHas('project', fn ($query) => $query->where(
                'usuario_id',
                $request->user()->getAuthIdentifier()
            ))
            ->firstOrFail();
    }
}
