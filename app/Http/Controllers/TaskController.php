<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $this->garantirDono($request, $project);

        return $project->tasks()->with('categories')->latest()->get();
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        $this->garantirDono($request, $project);

        $dados = $request->validate($this->regras());

        $task = $project->tasks()->create(Arr::except($dados, ['category_ids']));

        if (isset($dados['category_ids'])) {
            $task->categories()->sync($dados['category_ids']);
        }

        return response()->json($task->load('categories'), 201);
    }

    public function show(Request $request, Task $task)
    {
        $this->garantirDono($request, $task->project);

        return $task->load('categories');
    }

    public function update(Request $request, Task $task)
    {
        $this->garantirDono($request, $task->project);

        $dados = $request->validate($this->regras(parcial: true));

        $task->update(Arr::except($dados, ['category_ids']));

        if (isset($dados['category_ids'])) {
            $task->categories()->sync($dados['category_ids']);
        }

        return $task->load('categories');
    }

    public function destroy(Request $request, Task $task): Response
    {
        $this->garantirDono($request, $task->project);

        $task->delete();

        return response()->noContent();
    }

    private function regras(bool $parcial = false): array
    {
        $titulo = ['required', 'string', 'max:255'];
        if ($parcial) {
            array_unshift($titulo, 'sometimes');
        }

        return [
            'title' => $titulo,
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['pendente', 'em_andamento', 'concluida'])],
            'priority' => ['sometimes', Rule::in(['baixa', 'media', 'alta'])],
            'due_date' => ['nullable', 'date'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ];
    }

    private function garantirDono(Request $request, Project $project): void
    {
        abort_if($project->user_id !== $request->user()->id, 403, 'Este projeto não é seu.');
    }
}