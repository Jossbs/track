<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ColumnController;
use App\Http\Controllers\Api\DeliverableController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\SubtaskController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

// Agrupamos bajo un prefijo v1 para mantener buenas prácticas de versionamiento.
Route::prefix('v1')->group(function () {

    // Acceso: son las únicas rutas públicas de la API.
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Todo lo demás exige un token Bearer emitido por Sanctum.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::apiResource('projects', ProjectController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::patch('columns/reorder', [ColumnController::class, 'reorder']);
        Route::apiResource('columns', ColumnController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::apiResource('projects.tasks', TaskController::class)
            ->only(['index', 'store']);
        Route::apiResource('tasks', TaskController::class)
            ->only(['show', 'update', 'destroy']);

        Route::apiResource('tasks.subtasks', SubtaskController::class)
            ->only(['index', 'store']);
        Route::apiResource('subtasks', SubtaskController::class)
            ->only(['show', 'update', 'destroy']);

        Route::apiResource('tasks.deliverables', DeliverableController::class)
            ->only(['index', 'store']);
        Route::apiResource('deliverables', DeliverableController::class)
            ->only(['show', 'update', 'destroy']);

        Route::apiResource('tags', TagController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);
    });
});
