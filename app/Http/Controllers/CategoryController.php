<?php

namespace App\Http\Controllers;

use App\Actions\Category\DeleteCategory;
use App\Actions\Category\SaveCategory;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $household = $request->user()->household();

        return view('categories.index', [
            'personal' => $request->user()->categories()->orderBy('name')->get(),
            'family' => $household?->categories()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $scope = $request->query('scope') === 'family' ? 'family' : 'personal';

        return view('categories.form', [
            'category' => new Category(['type' => 'expense', 'icon' => config('money.icons')[0], 'color' => config('money.colors')[0]]),
            'scope' => $scope,
            'hasHousehold' => (bool) $request->user()->household(),
        ]);
    }

    public function store(CategoryRequest $request, SaveCategory $action): RedirectResponse
    {
        $action->handle($request->user(), $request->validated());

        return redirect()->route('categories.index');
    }

    public function edit(Category $category): View
    {
        $this->authorize('manage', $category);

        return view('categories.form', ['category' => $category, 'scope' => $category->isFamily() ? 'family' : 'personal', 'hasHousehold' => true]);
    }

    public function update(CategoryRequest $request, Category $category, SaveCategory $action): RedirectResponse
    {
        $this->authorize('manage', $category);
        $action->handle($request->user(), $request->validated(), $category);

        return redirect()->route('categories.index');
    }

    public function toggleQuick(Category $category): RedirectResponse
    {
        $this->authorize('manage', $category);
        $category->update(['is_quick' => ! $category->is_quick]);

        return back();
    }

    public function destroy(Category $category, DeleteCategory $action): RedirectResponse
    {
        $this->authorize('manage', $category);
        $action->handle($category);

        return redirect()->route('categories.index');
    }
}
