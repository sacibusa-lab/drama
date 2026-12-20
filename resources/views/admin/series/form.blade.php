@extends('layouts.admin')
@section('title', ($series->exists ? 'Edit Series' : 'Add New Series') . ' - ' . $appName)
@section('content')
@php $isEdit = $series->exists; @endphp
<div x-data="{ tmdbQuery: '', tmdbResults: [], tmdbLoading: false, aiStory: '', aiTheme: 'Billionaire Secret Identity', aiTone: 'Intense Dramatic Cliffhangers', aiLoading: false, aiError: '', async searchTmdb() { if (!this.tmdbQuery.trim()) return; this.tmdbLoading = true; const r = await fetch('{{ url('/series/search-tmdb') }}?query=' + encodeURIComponent(this.tmdbQuery), { headers: { 'Accept': 'application/json' } }); const d = await r.json(); this.tmdbResults = d.results || []; this.tmdbLoading = false; }, async importTmdb(id) { const fd = new FormData(); fd.append('tmdb_id', id); fd.append('_token', document.querySelector('meta[name=csrf-token]').content); const r = await fetch('{{ url('/series/import-tmdb') }}', { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd }); const d = await r.json(); if (d.status === 'success') window.location.href = d.redirect; else showAdminError(d.message || 'Import failed'); }, async generateAi() { this.aiLoading = true; this.aiError = ''; const fd = new FormData(); fd.append('story_idea', this.aiStory); fd.append('theme', this.aiTheme); fd.append('tone', this.aiTone); fd.append('_token', document.querySelector('meta[name=csrf-token]').content); try { const r = await fetch('{{ url('/series/generate-ai') }}', { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd }); const d = await r.json(); if (d.status === 'success') { document.querySelector('[name=synopsis]').value = d.synopsis; this.aiStory = ''; } else this.aiError = d.message || 'AI generation failed'; } catch(e) { this.aiError = 'AI request failed'; } this.aiLoading = false; } }" class="max-w-6xl mx-auto space-y-8 pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-xs text-slate-500 mb-1">Home / Series / {{ $isEdit ? 'Edit' : 'Add New' }}</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $isEdit ? 'Edit Series' : 'Add New Series' }}</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">{{ $isEdit ? 'Update series details, media, categories and SEO.' : 'Create a new short drama series.' }}</p></div>
        <a href="{{ url('/series') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-slate-100 dark:bg-zinc-900 text-xs font-semibold"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to Series</a>
    </div>

    <form id="series-form" method="POST" action="{{ $isEdit ? url('/series/' . $series->id) : url('/series') }}" enctype="multipart/form-data" class="space-y-8">
        @csrf @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="redirect_to" value="{{ url('/series/' . ($series->id ?? '')) }}">

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
            <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4"><div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">1</div><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Basic Information</h2><p class="text-xs text-slate-500 dark:text-zinc-400">Series title, URL slug, synopsis, and target language visibility.</p></div></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Series Title <span class="text-rose-500">*</span></label><input type="text" name="title" value="{{ old('title', $series->title) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Slug <span class="text-rose-500">*</span></label><input type="text" name="slug" value="{{ old('slug', $series->slug) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-mono"></div>
            </div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Synopsis / Story Description</label><textarea name="synopsis" rows="4" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">{{ old('synopsis', $series->synopsis) }}</textarea></div>
            <div class="p-4 bg-slate-50/50 dark:bg-zinc-950/40 border border-slate-200/60 dark:border-zinc-800/60 rounded-xl space-y-3">
                <div class="flex items-center justify-between"><div class="flex items-center gap-2 text-slate-700 dark:text-zinc-300 font-semibold text-xs uppercase tracking-wider"><i data-lucide="globe" class="w-4 h-4 text-indigo-500"></i><span>Target Visibility Languages</span></div><span class="text-[11px] text-slate-400">Select supported languages</span></div>
                <div class="flex flex-wrap gap-2 pt-1">
                    @foreach($languages as $lang)
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-900/80 border border-slate-200/60 dark:border-zinc-800/80 text-xs font-medium cursor-pointer"><input type="checkbox" name="languages[]" value="{{ $lang->code }}" {{ in_array($lang->code, old('languages', $selectedLanguages)) ? 'checked' : '' }} class="rounded">{{ $lang->name }}</label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
            <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4"><div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">2</div><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Genres &amp; Plot Tags</h2><p class="text-xs text-slate-500 dark:text-zinc-400">Categorize this series to improve discovery.</p></div></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">Genres</label><div class="flex flex-wrap gap-2">@foreach($categories as $cat)<label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-medium cursor-pointer"><input type="checkbox" name="genres[]" value="{{ $cat->name }}" {{ in_array($cat->name, old('genres', $selectedGenres)) ? 'checked' : '' }} class="rounded">{{ $cat->name }}</label>@endforeach</div></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">Plot Tags</label><div class="flex flex-wrap gap-2">@foreach(['Revenge','Billionaire','Secret Identity','Romance','CEO','Reincarnation','Workplace','Action','Fantasy','Time Travel'] as $tag)<label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-medium cursor-pointer"><input type="checkbox" name="plot_tags[]" value="{{ $tag }}" {{ in_array($tag, old('plot_tags', $plotTags)) ? 'checked' : '' }} class="rounded">{{ $tag }}</label>@endforeach</div></div>
        </div>

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
            <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4"><div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">3</div><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Statistics &amp; Settings</h2><p class="text-xs text-slate-500 dark:text-zinc-400">Access model, free preview, status, ratings, and counters.</p></div></div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Free Episodes</label><input type="number" name="free_episodes" value="{{ old('free_episodes', $series->free_episodes ?? 0) }}" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-bold text-emerald-600"></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Initial Views Count</label><input type="number" name="initial_views" value="{{ old('initial_views', $series->views ?? 0) }}" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-bold"></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Initial Likes Count</label><input type="number" name="initial_likes" value="{{ old('initial_likes', $series->likes ?? 0) }}" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-bold text-rose-600"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Status</label><select name="status" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">@foreach(['active'=>'Active','draft'=>'Draft','upcoming'=>'Upcoming','published'=>'Published'] as $v=>$l)<option value="{{ $v }}" @selected(old('status', $series->status ?? 'active') === $v)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Content Rating</label><select name="content_rating" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">@foreach(['all'=>'All ages','13+'=>'13+','16+'=>'16+','18+'=>'18+'] as $v=>$l)<option value="{{ $v }}" @selected(old('content_rating', $series->content_rating ?? 'all') === $v)>{{ $l }}</option>@endforeach</select></div>
            </div>
            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_premium" value="1" {{ old('is_premium', $series->is_premium ?? true) ? 'checked' : '' }} class="rounded">Premium series (VIP / coin episodes)</label>
                <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $series->is_featured ?? false) ? 'checked' : '' }} class="rounded">Featured on homepage</label>
                <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_dubbed" value="1" {{ old('is_dubbed', $series->is_dubbed ?? false) ? 'checked' : '' }} class="rounded">Dubbed</label>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
            <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4"><div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">4</div><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Media</h2><p class="text-xs text-slate-500 dark:text-zinc-400">Poster, featured backdrop, and logo images.</p></div></div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Poster (3:4)</label>@if($series->poster)<img src="{{ $series->poster_url }}" class="w-24 h-32 object-cover rounded-lg mb-2 border border-zinc-200 dark:border-zinc-800" alt="">@endif<input type="file" name="poster" accept="image/*" class="w-full text-xs"></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Featured Image (Wide)</label>@if($series->featured_image)<img src="{{ asset_url($series->featured_image) }}" class="w-full h-24 object-cover rounded-lg mb-2 border border-zinc-200 dark:border-zinc-800" alt="">@endif<input type="file" name="featured_image" accept="image/*" class="w-full text-xs"></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Logo (optional)</label>@if($series->logo)<img src="{{ asset_url($series->logo) }}" class="h-16 object-contain mb-2" alt="">@endif<input type="file" name="logo" accept="image/*" class="w-full text-xs"></div>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
            <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4"><div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">5</div><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">SEO Metadata</h2><p class="text-xs text-slate-500 dark:text-zinc-400">Meta title, description and keywords for search engines.</p></div></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">SEO Meta Title</label><input type="text" name="meta_title" value="{{ old('meta_title', $series->meta_title) }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">SEO Meta Keywords</label><input type="text" name="meta_keywords" value="{{ old('meta_keywords', $series->meta_keywords) }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">SEO Meta Description</label><textarea name="meta_description" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">{{ old('meta_description', $series->meta_description) }}</textarea></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-3">
                <div class="flex items-center gap-2"><i data-lucide="sparkles" class="w-4 h-4 text-indigo-500"></i><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">TMDB Auto-fill</h2></div>
                <p class="text-xs text-slate-500">Search TMDB and import a series with title, story, poster and genres. Requires a TMDB API key in App Settings.</p>
                <div class="flex gap-2"><input type="text" x-model="tmdbQuery" placeholder="Search TMDB..." class="flex-1 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs"><button type="button" @click="searchTmdb()" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold" x-text="tmdbLoading ? 'Searching...' : 'Search'"></button></div>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    <template x-for="r in tmdbResults" :key="r.id"><button type="button" @click="importTmdb(r.id)" class="w-full flex items-center gap-3 rounded-lg border border-slate-200 dark:border-zinc-800 p-2 text-left hover:bg-slate-50 dark:hover:bg-zinc-900"><span class="flex-1 text-xs font-semibold" x-text="r.name"></span><span class="text-[10px] text-indigo-500">Import →</span></button></template>
                </div>
            </div>
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-3">
                <div class="flex items-center gap-2"><i data-lucide="sparkles" class="w-4 h-4 text-indigo-500"></i><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">AI Synopsis Generator</h2></div>
                <p class="text-xs text-slate-500">Generate a compelling synopsis with your configured AI provider.</p>
                <input type="text" x-model="aiStory" placeholder="Story idea" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs">
                <div class="grid grid-cols-2 gap-2"><input type="text" x-model="aiTheme" placeholder="Theme" class="px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs"><input type="text" x-model="aiTone" placeholder="Tone" class="px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs"></div>
                <p class="text-xs text-rose-500" x-show="aiError" x-text="aiError"></p>
                <button type="button" @click="generateAi()" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold" x-text="aiLoading ? 'Generating...' : 'Generate Synopsis'"></button>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3"><a href="{{ url('/series') }}" class="px-5 py-2.5 rounded-lg bg-slate-100 dark:bg-zinc-900 text-xs font-semibold">Cancel</a><button type="submit" class="px-6 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">{{ $isEdit ? 'Update Series' : 'Create Series' }}</button></div>
    </form>
</div>
@endsection
@section('scripts')
<script>
    window.showAdminError = function(msg) { if (window.Alpine && Alpine.store) Alpine.store('toast').add(msg, 'error'); else alert(msg); };
</script>
@endsection
