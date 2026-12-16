<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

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
            'name' => 'required|string|max:255',
            'type' => 'required|in:income,expense',
            'color' => 'nullable|string|max:7',
            'monthly_limit' => 'nullable|numeric|min:1',
        ]);

        Category::create($validated);

        return back()->with('success', 'Категория добавлена');
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'nullable|string|max:7',
            'monthly_limit' => 'nullable|numeric|min:1',
        ]);

        $category->update($validated);

        return back()->with('success', 'Лимит/категория обновлены');
    }

    public function destroy(Category $category)
    {
        $category->delete();
        return back()->with('success', 'Категория удалена');
    }
}
