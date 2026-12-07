<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::with('parent')->orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Category);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Category);

        return to_route('admin.categories.index')->with('status', 'Жанр добавлен.');
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->save($request, $category);

        return to_route('admin.categories.index')->with('status', 'Жанр изменён.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        DB::transaction(function () use ($category) {
            $current = Category::lockForUpdate()->findOrFail($category->id);

            if ($current->children()->exists()) {
                throw ValidationException::withMessages(['category' => 'Сначала измените родителя у вложенных жанров.']);
            }

            $current->delete();
        }, 3);

        return to_route('admin.categories.index')->with('status', 'Жанр удалён.');
    }

    private function form(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => Category::where('id', '!=', $category->id ?? 0)->orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, Category $category): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'parent_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $data['parent_id'] ??= null;

        DB::transaction(function () use ($category, $data) {
            $categories = Category::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $category->exists ? $categories->get($category->id) : new Category;

            abort_if($current === null, 404);

            $seen = $current->exists ? [$current->id => true] : [];
            for ($parentId = $data['parent_id']; $parentId !== null; $parentId = $parent->parent_id) {
                $parent = $categories->get($parentId);

                if ($parent === null || isset($seen[$parentId])) {
                    throw ValidationException::withMessages(['parent_id' => 'Выберите доступный родительский жанр без циклической связи.']);
                }

                $seen[$parentId] = true;
            }

            $current->fill($data)->save();
        }, 3);
    }
}
