<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubtaskRequest;
use App\Http\Requests\UpdateSubtaskRequest;
use App\Http\Resources\SubtaskResource;
use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\Request;

class SubtaskController extends Controller
{
    public function index(Request $request, Task $task)
    {
        $task = $this->ownedTask($request, $task);

        return SubtaskResource::collection($task->subtasks()->latest()->get());
    }

    public function store(StoreSubtaskRequest $request, Task $task): SubtaskResource
    {
        $task = $this->ownedTask($request, $task);
        $data = $request->validated();
        $data['completada'] ??= false;

        return new SubtaskResource($task->subtasks()->create($data));
    }

    public function show(Request $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->ownedSubtask($request, $subtask));
    }

    public function update(UpdateSubtaskRequest $request, Subtask $subtask): SubtaskResource
    {
        $subtask = $this->ownedSubtask($request, $subtask);
        $subtask->update($request->validated());

        return new SubtaskResource($subtask->refresh());
    }

    public function destroy(Request $request, Subtask $subtask)
    {
        $this->ownedSubtask($request, $subtask)->delete();

        return response()->noContent();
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

    private function ownedSubtask(Request $request, Subtask $subtask): Subtask
    {
        return Subtask::query()
            ->whereKey($subtask->getKey())
            ->whereHas('task.project', fn ($query) => $query->where(
                'usuario_id',
                $request->user()->getAuthIdentifier()
            ))
            ->firstOrFail();
    }
}
