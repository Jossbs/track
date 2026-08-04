<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderColumnsRequest;
use App\Http\Requests\StoreColumnRequest;
use App\Http\Requests\UpdateColumnRequest;
use App\Http\Resources\ColumnResource;
use App\Models\Column;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ColumnController extends Controller
{
    public function index(Request $request)
    {
        return ColumnResource::collection(
            $request->user()->columns()->orderBy('orden')->get()
        );
    }

    public function store(StoreColumnRequest $request): ColumnResource
    {
        $data = $request->validated();
        $data['orden'] ??= ((int) $request->user()->columns()->max('orden')) + 1;

        return new ColumnResource($request->user()->columns()->create($data));
    }

    public function show(Request $request, Column $column): ColumnResource
    {
        return new ColumnResource($this->ownedColumn($request, $column));
    }

    public function update(UpdateColumnRequest $request, Column $column): ColumnResource
    {
        $column = $this->ownedColumn($request, $column);
        $column->update($request->validated());

        return new ColumnResource($column->refresh());
    }

    public function destroy(Request $request, Column $column)
    {
        $column = $this->ownedColumn($request, $column);

        if ($column->tasks()->exists()) {
            return response()->json([
                'message' => 'No puedes eliminar una columna que todavía tiene tareas.',
            ], 409);
        }

        $column->delete();

        return response()->noContent();
    }

    public function reorder(ReorderColumnsRequest $request)
    {
        $columns = $request->validated('columnas');
        $ids = collect($columns)->pluck('id');
        $ownedCount = $request->user()->columns()->whereIn('id', $ids)->count();

        if ($ownedCount !== $ids->count()) {
            throw ValidationException::withMessages([
                'columnas' => 'Todas las columnas deben pertenecer al usuario autenticado.',
            ]);
        }

        DB::transaction(function () use ($request, $columns): void {
            foreach ($columns as $column) {
                $request->user()->columns()
                    ->whereKey($column['id'])
                    ->update(['orden' => $column['orden']]);
            }
        });

        return ColumnResource::collection(
            $request->user()->columns()->orderBy('orden')->get()
        );
    }

    private function ownedColumn(Request $request, Column $column): Column
    {
        return $request->user()->columns()
            ->whereKey($column->getKey())
            ->firstOrFail();
    }
}
