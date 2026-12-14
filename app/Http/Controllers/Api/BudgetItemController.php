<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBudgetItemRequest;
use App\Http\Requests\UpdateBudgetItemRequest;
use App\Http\Resources\BudgetItemResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BudgetItemController extends Controller
{
    public function index(Project $project): AnonymousResourceCollection
    {
        return BudgetItemResource::collection(
            $project->budgetItems()->orderByDesc('id')->paginate(15)
        );
    }

    public function store(StoreBudgetItemRequest $request, Project $project): JsonResponse
    {
        $budgetItem = $project->budgetItems()->create($request->validated());

        return (new BudgetItemResource($budgetItem))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Project $project, int $budgetItemId): BudgetItemResource
    {
        return new BudgetItemResource($project->budgetItems()->findOrFail($budgetItemId));
    }

    public function update(
        UpdateBudgetItemRequest $request,
        Project $project,
        int $budgetItemId
    ): BudgetItemResource {
        $budgetItem = $project->budgetItems()->findOrFail($budgetItemId);
        $budgetItem->update($request->validated());

        return new BudgetItemResource($budgetItem->refresh());
    }

    public function destroy(Project $project, int $budgetItemId): Response
    {
        $project->budgetItems()->findOrFail($budgetItemId)->delete();

        return response()->noContent();
    }
}
