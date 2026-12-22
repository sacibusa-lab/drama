<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with(['parent', 'children'])->orderBy('sort_order')->orderBy('id')->get();
        return view('admin.categories', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $base = Str::slug($data['name']);
        $slug = $base; $i = 2;
        while (Category::where('slug', $slug)->exists()) $slug = $base . '-' . $i++;
        $data['slug'] = $slug;
        $data['description'] = $data['description'] ?? null;
        $data['icon'] = ($data['icon'] ?? '') ?: 'clapperboard';
        $cat = Category::create($data);
        log_activity('create', 'Created category ' . $cat->name . '.', $request->user());
        return back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request);
        if (!empty($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        } else {
            unset($data['slug']);
        }
        $data['description'] = $data['description'] ?? null;
        if (empty($data['icon'])) unset($data['icon']);
        $category->update($data);
        log_activity('update', 'Updated category ' . $category->name . '.', $request->user());
        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(Request $request, Category $category)
    {
        $name = $category->name;
        $category->delete();
        log_activity('delete', 'Deleted category ' . $name . '.', $request->user());
        return back()->with('success', 'Category deleted successfully.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140'],
            'icon' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
