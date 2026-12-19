<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories')->where(function ($query) use ($request) {
                    return $query->where('user_id', auth()->id())
                        ->where('type', $request->type);
                }),
            ],
            'type' => 'required|in:income,expense',
            'color' => 'nullable|string|max:7',
            'monthly_limit' => 'nullable|numeric|min:1',
        ], [
            'name.unique' => 'Категория с таким названием уже существует.',
        ]);

        if ($validated['type'] === 'income') {
            $validated['monthly_limit'] = null;
        }

        Category::create($validated);

        return back()->with('success', 'Категория добавлена');
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories')->where(function ($query) use ($category) {
                    return $query->where('user_id', auth()->id())
                        ->where('type', $category->type);
                })->ignore($category->id),
            ],
            'color' => 'nullable|string|max:7',
            'monthly_limit' => 'nullable|numeric|min:1',
        ], [
            'name.unique' => 'Категория с таким названием уже существует.',
        ]);

        if ($category->type === 'income') {
            $validated['monthly_limit'] = null;
        }

        $category->update($validated);

        return back()->with('success', 'Категория обновлена');
    }

    public function destroy(Category $category)
    {
        $category->delete();
        return back()->with('success', 'Категория удалена');
    }
}
