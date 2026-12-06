<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->projects()->latest()->get();
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $project = $request->user()->projects()->create($dados);

        return response()->json($project, 201);
    }

    public function show(Request $request, Project $project)
    {
        $this->garantirDono($request, $project);

        return $project->load('tasks');
    }

    public function update(Request $request, Project $project)
    {
        $this->garantirDono($request, $project);

        $dados = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $project->update($dados);

        return $project;
    }

    public function destroy(Request $request, Project $project): Response
    {
        $this->garantirDono($request, $project);

        $project->delete();

        return response()->noContent();
    }

    private function garantirDono(Request $request, Project $project): void
    {
        abort_if($project->user_id !== $request->user()->id, 403, 'Este projeto não é seu.');
    }
}