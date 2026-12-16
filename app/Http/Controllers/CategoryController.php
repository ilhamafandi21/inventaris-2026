<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::withCount('items')->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('categories.create', ['category' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validatedData($request));

        return to_route('categories.index')->with('success', __('Category added successfully.'));
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $attributes = $this->validatedData($request, $category);

        DB::transaction(function () use ($category, $attributes): void {
            $oldName = $category->name;

            if ($oldName !== $attributes['name']) {
                $category->items()->update([
                    'category' => $attributes['name'],
                    'updated_at' => now(),
                ]);
            }

            $category->update($attributes);
        });

        return to_route('categories.index')->with('success', __('Category updated successfully.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return to_route('categories.index')
                ->withErrors(['category' => __('Categories used by inventory items cannot be deleted.')]);
        }

        $category->delete();

        return to_route('categories.index')->with('success', __('Category deleted successfully.'));
    }

    private function validatedData(Request $request, ?Category $category = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($category),
            ],
        ]);
    }
}
