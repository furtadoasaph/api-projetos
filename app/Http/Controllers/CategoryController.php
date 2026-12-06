<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return Category::orderBy('description')->get();
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'description' => ['required', 'string', 'max:255', 'unique:categories,description'],
        ]);

        return response()->json(Category::create($dados), 201);
    }

    public function show(Category $category)
    {
        return $category;
    }

    public function update(Request $request, Category $category)
    {
        $dados = $request->validate([
            'description' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'description')->ignore($category->id),
            ],
        ]);

        $category->update($dados);

        return $category;
    }

    public function destroy(Category $category): Response
    {
        $category->delete();

        return response()->noContent();
    }
}