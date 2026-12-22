<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaticPage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index()
    {
        $pages = StaticPage::orderBy('title')->get();
        return view('admin.pages', compact('pages'));
    }

    public function create()
    {
        return view('admin.page-form', ['page' => new StaticPage()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $page = StaticPage::create($data);
        log_activity('create', 'Created page ' . $page->title . '.', $request->user());
        return redirect('/pages')->with('success', 'Page created successfully.');
    }

    public function show(StaticPage $page)
    {
        return redirect('/pages/' . $page->id . '/edit');
    }

    public function edit(StaticPage $page)
    {
        return view('admin.page-form', compact('page'));
    }

    public function update(Request $request, StaticPage $page)
    {
        $data = $this->validated($request, $page->id);
        $page->update($data);
        log_activity('update', 'Updated page ' . $page->title . '.', $request->user());
        return redirect('/pages')->with('success', 'Page updated successfully.');
    }

    public function destroy(Request $request, StaticPage $page)
    {
        $title = $page->title;
        $page->delete();
        log_activity('delete', 'Deleted page ' . $title . '.', $request->user());
        return back()->with('success', 'Page deleted successfully.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180'],
            'content' => ['required', 'string'],
            'is_active' => ['nullable'],
            'in_footer' => ['nullable'],
        ]);
        if (empty($data['slug'])) $data['slug'] = Str::slug($data['title']);
        $data['slug'] = Str::slug($data['slug']);
        $base = $data['slug']; $i = 2;
        while (StaticPage::where('slug', $data['slug'])->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $data['slug'] = $base . '-' . $i++;
        }
        $data['is_active'] = $request->boolean('is_active');
        $data['show_in_footer'] = $request->boolean('in_footer') || $request->boolean('show_in_footer');
        return $data;
    }
}
