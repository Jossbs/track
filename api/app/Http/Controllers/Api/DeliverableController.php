<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliverableRequest;
use App\Http\Requests\UpdateDeliverableRequest;
use App\Http\Resources\DeliverableResource;
use App\Models\Deliverable;
use App\Models\Task;
use Illuminate\Http\Request;

class DeliverableController extends Controller
{
    public function index(Request $request, Task $task)
    {
        $task = $this->ownedTask($request, $task);

        return DeliverableResource::collection($task->deliverables()->latest()->get());
    }

    public function store(StoreDeliverableRequest $request, Task $task): DeliverableResource
    {
        $task = $this->ownedTask($request, $task);

        return new DeliverableResource($task->deliverables()->create($request->validated()));
    }

    public function show(Request $request, Deliverable $deliverable): DeliverableResource
    {
        return new DeliverableResource($this->ownedDeliverable($request, $deliverable));
    }

    public function update(UpdateDeliverableRequest $request, Deliverable $deliverable): DeliverableResource
    {
        $deliverable = $this->ownedDeliverable($request, $deliverable);
        $deliverable->update($request->validated());

        return new DeliverableResource($deliverable->refresh());
    }

    public function destroy(Request $request, Deliverable $deliverable)
    {
        $this->ownedDeliverable($request, $deliverable)->delete();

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

    private function ownedDeliverable(Request $request, Deliverable $deliverable): Deliverable
    {
        return Deliverable::query()
            ->whereKey($deliverable->getKey())
            ->whereHas('task.project', fn ($query) => $query->where(
                'usuario_id',
                $request->user()->getAuthIdentifier()
            ))
            ->firstOrFail();
    }
}
