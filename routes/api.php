<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BudgetItemController;
use App\Http\Controllers\Api\ProjectController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());

    Route::apiResource('projects', ProjectController::class);

    Route::get('/projects/{project}/budget-items', [BudgetItemController::class, 'index']);
    Route::post('/projects/{project}/budget-items', [BudgetItemController::class, 'store']);
    Route::get('/projects/{project}/budget-items/{budgetItemId}', [BudgetItemController::class, 'show']);
    Route::put('/projects/{project}/budget-items/{budgetItemId}', [BudgetItemController::class, 'update']);
    Route::patch('/projects/{project}/budget-items/{budgetItemId}', [BudgetItemController::class, 'update']);
    Route::delete('/projects/{project}/budget-items/{budgetItemId}', [BudgetItemController::class, 'destroy']);
});
