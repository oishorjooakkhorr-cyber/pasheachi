<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\ErrandCategory;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = ErrandCategory::withCount('errands')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new ErrandCategory()]);
    }

    public function store(CategoryRequest $request)
    {
        ErrandCategory::create($request->validated() + ['is_active' => true]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category added.');
    }

    public function edit(ErrandCategory $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, ErrandCategory $category)
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated.');
    }

    // Deactivate or reactivate. Never delete: old errands keep their category (T19).
    public function toggle(ErrandCategory $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        return redirect()->route('admin.categories.index')
            ->with('success', $category->is_active ? 'Category activated.' : 'Category deactivated.');
    }
}