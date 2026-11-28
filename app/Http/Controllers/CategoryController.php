<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Models\Certification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /** List + add/edit form on one page. Use ?edit={id} to edit. */
    public function index(Request $request): View
    {
        $categories = Category::withCount('certifications')
            ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $editing = $request->filled('edit') ? Category::find($request->query('edit')) : null;

        return view('categories.index', compact('categories', 'editing'));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if (Certification::withTrashed()->where('category_id', $category->id)->exists()) {
            return back()->with('error', 'This category is used by certifications. Make it Inactive instead of deleting.');
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Category deleted successfully.');
    }
}
