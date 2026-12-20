@extends('layouts.admin')
@section('title', ($series->exists ? 'Edit Series' : 'Create Series') . ' - ' . $appName)
@section('content')
@php
    $isEdit = $series->exists;
    $plotTagOptions = ['Revenge', 'Billionaire', 'Secret Identity', 'Romance', 'CEO', 'Reincarnation', 'Workplace', 'Action'];
    $imageUrl = fn ($path) => $path ? (str_starts_with($path, 'http') ? $path : asset($path)) : '';
    $initial = $isEdit ? [
        'title' => (string) $series->title,
        'slug' => (string) $series->slug,
        'synopsis' => (string) $series->synopsis,
        'free_episodes' => (int) $series->free_episodes,
        'views' => (int) $series->views,
        'likes' => (int) $series->likes,
        'meta_title' => (string) $series->meta_title,
        'meta_keywords' => (string) $series->meta_keywords,
        'meta_description' => (string) $series->meta_description,
        'is_featured' => (bool) $series->is_featured,
        'is_premium' => (bool) $series->is_premium,
        'is_dubbed' => (bool) $series->is_dubbed,
        'content_rating' => (string) ($series->content_rating ?: 'all'),
        'selected_genres' => array_values($selectedGenres),
        'poster' => $imageUrl($series->poster),
        'banner' => $imageUrl($series->featured_image),
        'logo' => $imageUrl($series->logo),
        'seo_touched' => true,
    ] : [
        'title' => '',
        'slug' => '',
        'synopsis' => '',
        'free_episodes' => 5,
        'views' => 66606,
        'likes' => 2080,
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
        'is_featured' => false,
        'is_premium' => true,
        'is_dubbed' => false,
        'content_rating' => 'all',
        'selected_genres' => [],
        'poster' => '',
        'banner' => '',
        'logo' => '',
        'seo_touched' => false,
    ];
    $selectedLanguages = array_map('strval', (array) $selectedLanguages);
    $plotTags = array_map('strval', (array) $plotTags);
    $categoryNames = $categories->pluck('name')->all();
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <a href="{{ url('/series') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Series</a>
                    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                @if($isEdit)
                <span class="sm:hidden">Edit: {{ mb_substr($series->title, 0, 6) }}…</span>
                <span class="hidden sm:inline">Edit: {{ $series->title }}</span>
                @else
                <span class="sm:hidden">Create Series</span>
                <span class="hidden sm:inline">Create Series</span>
                @endif
            </span>
            </nav>

    <div x-data="seriesForm()" x-init="init()" class="max-w-6xl mx-auto space-y-8 pb-16">
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 dark:border-zinc-800 pb-6">
            <div>
                @if($isEdit)
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Edit Short Drama Series</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Update series metadata, episodes count, tags, and media artwork.</p>
                @else
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Create Short Drama Series</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Fill in the drama series metadata, statistics, tags, or use TMDB Auto-Fill to import data instantly.</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ url('/series') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                <span>Cancel</span>
    </a>
                <button type="button" @click="submitForm()" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 active:scale-98 text-white font-bold rounded-xl text-xs flex items-center gap-2 shadow-sm shadow-indigo-600/20 transition-all duration-150">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>{{ $isEdit ? 'Update Series' : 'Save Series' }}</span>
                </button>
            </div>
        </div>

        <!-- TMDB Auto-Fill Integration Bar -->
        <div class="relative z-30 bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800/80 rounded-2xl shadow-xs p-5 transition-all duration-300 hover:shadow-md overflow-visible" style="z-index: 30; position: relative;">
            <!-- Left Gradient Accent Bar -->
            <div class="absolute left-0 top-0 bottom-0 w-1.5 rounded-l-2xl" style="background: linear-gradient(to bottom, #6366f1, #a855f7, #f43f5e);"></div>

            <!-- Loading animated progress bar across the card width -->
            <div x-show="tmdbLoading" x-cloak class="absolute top-0 inset-x-0 h-1 z-50 overflow-hidden rounded-t-2xl bg-indigo-500/10">
                <div class="h-full" style="
                    background: linear-gradient(90deg, #6366f1, #a855f7, #f43f5e);
                    width: 30%;
                    position: absolute;
                    left: -30%;
                    animation: tmdb-progress-slide 1.5s infinite linear;
                "></div>
            </div>

            <style>
                @keyframes tmdb-progress-slide {
                    0% { left: -30%; }
                    100% { left: 100%; }
                }
            </style>

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 pl-2">
                <div class="flex items-center gap-5">
                    <div class="w-11 h-11 rounded-xl text-white flex items-center justify-center shadow-md shadow-indigo-500/20 shrink-0 relative overflow-hidden group" style="background: linear-gradient(to bottom right, #6366f1, #a855f7, #f43f5e);">
                        <i data-lucide="zap" class="w-5 h-5 fill-white text-white"></i>
                    </div>
                    <div class="space-y-1">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 tracking-tight">TMDB Auto-Fill Integration</h3>
                            <a
                                href="https://www.themoviedb.org"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/10 hover:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 hover:border-indigo-500/40 transition-colors shadow-2xs"
                                title="Open The Movie Database website"
                            >
                                <span>themoviedb.org</span>
                                <i data-lucide="external-link" class="w-3 h-3"></i>
                            </a>
                        </div>
                        @if($isEdit)
                        <p class="text-xs text-slate-500 dark:text-zinc-400 max-w-xl leading-relaxed">Search by title or enter TMDB ID to refresh metadata, synopsis, and poster images.</p>
                        @else
                        <p class="text-xs text-slate-500 dark:text-zinc-400 max-w-xl leading-relaxed">Search by title or enter TMDB ID to automatically fetch metadata, synopsis, genres, and poster images.</p>
                        @endif
                    </div>
                </div>

                <div class="relative w-full lg:w-96">
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 dark:text-zinc-500"></i>
                            <input
                                type="text"
                                x-model="tmdbQuery"
                                :disabled="tmdbSearching || tmdbLoading"
                                @keydown.enter.prevent="searchTmdb()"
                                placeholder="Enter title or TMDB ID..."
                                class="w-full pl-10 pr-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20 placeholder-slate-400 dark:placeholder-zinc-600 disabled:opacity-60 disabled:cursor-not-allowed"
                            />
                        </div>
                        <button
                            type="button"
                            @click="searchTmdb()"
                            :disabled="tmdbSearching || tmdbLoading"
                            class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 transition-all duration-200 shadow-xs shrink-0 active:scale-98 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span x-show="!tmdbSearching && !tmdbLoading">Search</span>
                            <span x-show="tmdbSearching" class="flex items-center gap-1" x-cloak>
                                <span class="w-2.5 h-2.5 rounded-full border border-white/40 border-t-white animate-spin"></span>
                                Searching
                            </span>
                            <span x-show="tmdbLoading" class="flex items-center gap-1" x-cloak>
                                <span class="w-2.5 h-2.5 rounded-full border border-white/40 border-t-white animate-spin"></span>
                                {{ $isEdit ? 'Refreshing...' : 'Importing...' }}
                            </span>
                        </button>
                    </div>

                    <!-- TMDB Search Dropdown Results -->
                    <div
                        x-show="tmdbResults.length > 0"
                        @click.away="tmdbResults = []"
                        x-cloak
                        class="absolute right-0 top-12 z-[999] w-full sm:w-[440px] bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-2xl overflow-hidden divide-y divide-slate-100 dark:divide-zinc-800/60 max-h-80 overflow-y-auto"
                        @if(!$isEdit) style="z-index: 9999;" @endif
                    >
                        <template x-for="item in tmdbResults" :key="item.tmdb_id">
                            <div
                                @click="selectTmdbShow(item.tmdb_id)"
                                class="p-3.5 hover:bg-indigo-50/60 dark:hover:bg-indigo-950/40 cursor-pointer flex items-center gap-4 transition-colors duration-150"
                            >
                                <img :src="item.poster_url" class="rounded-lg border border-slate-200 dark:border-zinc-800 shadow-xs shrink-0" style="width: 44px; height: 60px; object-fit: cover;" />
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs font-bold text-slate-900 dark:text-zinc-100 truncate" x-text="item.title"></div>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[9px] px-1.5 py-0.5 font-bold uppercase rounded-md bg-indigo-500/10 text-indigo-600 dark:text-indigo-400" x-text="item.release_year === 'ID' ? 'Direct ID Match' : 'Year: ' + item.release_year"></span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 dark:text-zinc-500 line-clamp-1 mt-1 leading-relaxed" x-text="item.overview || 'No description available.'"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Series Generator Card -->
        <div class="relative z-10 bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800/80 rounded-2xl shadow-xs p-5 transition-all duration-300 hover:shadow-md overflow-hidden" style="z-index: 10; position: relative;">
            <!-- Left Gradient Accent Bar -->
            <div class="absolute left-0 top-0 bottom-0 w-1.5" style="background: linear-gradient(to bottom, #8b5cf6, #ec4899, #f59e0b);"></div>

            <!-- Loading animated progress bar across the card width -->
            <div x-show="aiGenerating" x-cloak class="absolute top-0 inset-x-0 h-1 z-50 overflow-hidden rounded-t-2xl bg-purple-500/10">
                <div class="h-full" style="
                    background: linear-gradient(90deg, #8b5cf6, #ec4899, #f59e0b);
                    width: 30%;
                    position: absolute;
                    left: -30%;
                    animation: tmdb-progress-slide 1.5s infinite linear;
                "></div>
            </div>

            <div class="space-y-4 pl-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-5">
                        <div class="w-11 h-11 rounded-xl text-white flex items-center justify-center shadow-md shadow-purple-500/20 shrink-0" style="background: linear-gradient(to bottom right, #8b5cf6, #ec4899, #f59e0b);">
                            <i data-lucide="sparkles" class="w-5 h-5 fill-white text-white"></i>
                        </div>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 tracking-tight">{{ $isEdit ? 'AI Series Generator & Enhancer' : 'AI Series Generator' }}</h3>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">Gemini & GPT</span>
                            </div>
                            @if($isEdit)
                            <p class="text-xs text-slate-500 dark:text-zinc-400 max-w-xl leading-relaxed">Enter a revised storyline or plot concept to regenerate/enhance this series title, synopsis, genres, tags, and SEO tags.</p>
                            @else
                            <p class="text-xs text-slate-500 dark:text-zinc-400 max-w-xl leading-relaxed">Describe your drama storyline idea or plot twist to automatically generate titles, full synopsis, genres, tags, and SEO metadata.</p>
                            @endif
                        </div>
                    </div>

                    <a href="{{ url('/settings?tab=ai') }}" class="text-[11px] font-semibold text-slate-400 hover:text-purple-600 dark:hover:text-purple-400 flex items-center gap-1 shrink-0 transition-colors">
                        <i data-lucide="settings-2" class="w-3.5 h-3.5"></i>
                        <span>AI Settings</span>
                    </a>
                </div>

                <!-- Streamlined Fast AI Input Form -->
                <div class="space-y-1.5 pt-1">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Story Concept / Premise <span class="text-rose-500">*</span></label>
                    <textarea
                        x-model="aiStoryIdea"
                        :disabled="aiGenerating"
                        rows="2"
                        @keydown.enter.prevent="if(!aiGenerating) generateWithAi()"
                        placeholder="{{ $isEdit ? 'e.g. Update storyline: The CEO discovers his lost child in an orphanage while battling his rival for the family corporation...' : 'e.g. A hidden billionaire CEO works as a food delivery courier to find true love, but his wealthy family discovers his secret when an arrogant tycoon insults him...' }}"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-purple-500 focus:ring-1 focus:ring-purple-500/20 placeholder-slate-400 dark:placeholder-zinc-600 disabled:opacity-60 transition-colors"
                    ></textarea>
                </div>

                <!-- AI Error / Success Alert -->
                <div x-show="aiError" x-cloak class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-xs text-rose-700 dark:text-rose-300 flex items-start gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5 text-rose-600"></i>
                    <div class="flex-1">
                        <span x-text="aiError"></span>
                        <a href="{{ url('/settings?tab=ai') }}" class="underline font-semibold ml-1">Configure AI API Key here</a>
                    </div>
                </div>

                <div x-show="aiSuccessMessage" x-cloak class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-xs text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                    <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0 text-emerald-600"></i>
                    <span x-text="aiSuccessMessage"></span>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <span class="text-[11px] text-slate-400 dark:text-zinc-500">{{ $isEdit ? 'Generates updated title, storyline, genre mapping, and SEO tags.' : 'AI automatically maps genres and tags to existing platform categories.' }}</span>
                    <button
                        type="button"
                        @click="generateWithAi()"
                        :disabled="aiGenerating"
                        style="background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%); color: #ffffff !important;"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs inline-flex items-center gap-2 shadow-md shadow-indigo-600/20 active:scale-98 transition-all duration-150 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <span x-show="!aiGenerating" class="flex items-center gap-2 text-white font-bold">
                            <i data-lucide="sparkles" class="w-4 h-4 text-white fill-white/20"></i>
                            <span class="text-white">Generate Drama Metadata with AI</span>
                        </span>
                        <span x-show="aiGenerating" class="flex items-center gap-2 text-white font-bold" x-cloak>
                            <span class="w-3 h-3 rounded-full border-2 border-white/40 border-t-white animate-spin"></span>
                            <span class="text-white">Generating Metadata...</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <form id="series-form" method="POST" action="{{ $isEdit ? url('/series/' . $series->id) : url('/series') }}" enctype="multipart/form-data" @submit="prepareSubmission()" class="space-y-8">
            @csrf
            @if($isEdit)
            @method('PUT')
            <input type="hidden" name="redirect_to" value="{{ request('redirect_to') }}" />
            @endif
            <!-- Hidden Inputs -->
            <input type="hidden" name="translation_ar_genres" x-model="translationArGenres" />
            @if(!$isEdit)
            <input type="hidden" name="allow_overwrite" x-model="allowOverwrite" />
            @endif
            <input type="hidden" name="tmdb_poster_url" x-model="tmdbPosterUrl" />
            <input type="hidden" name="tmdb_featured_image_url" x-model="tmdbFeaturedImageUrl" />
            <input type="hidden" name="tmdb_poster_ar_url" x-model="tmdbPosterArUrl" />
            <input type="hidden" name="tmdb_featured_image_ar_url" x-model="tmdbFeaturedImageArUrl" />
            <input type="hidden" name="tmdb_logo_url" x-model="tmdbLogoUrl" />
            <input type="hidden" name="tmdb_logo_ar_url" x-model="tmdbLogoArUrl" />

            <!-- 1. Basic Information -->
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
                <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                        1
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Basic Information</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Series title, URL slug, synopsis, and target language visibility.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Series Title <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="title"
                            x-model="title"
                            @input="onTitleChange()"
                            required
                            placeholder="e.g. The Billionaire's Secret Heir"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20"
                        />
                                            </div>

                    <div>
                        @if($isEdit)
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Slug <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="slug"
                            x-model="slug"
                            required
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20"
                        />
                        @else
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Custom Slug (Auto-generated if empty)</label>
                        <input
                            type="text"
                            name="slug"
                            x-model="slug"
                            @input="slugTouched = true"
                            placeholder="e.g. billionaires-secret-heir"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20"
                        />
                        @endif
                                            </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Synopsis / Story Description</label>
                    <textarea
                        name="synopsis"
                        x-model="synopsis"
                        @input="onSynopsisChange()"
                        rows="3"
                        placeholder="Enter short storyline summary..."
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20"
                    ></textarea>
                </div>

                <!-- Target Visibility Languages -->
                <div class="p-4 bg-slate-50/50 dark:bg-zinc-950/40 border border-slate-200/60 dark:border-zinc-800/60 rounded-xl space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 text-slate-700 dark:text-zinc-300 font-semibold text-xs uppercase tracking-wider">
                            <i data-lucide="globe" class="w-4 h-4 text-indigo-500"></i>
                            <span>Target Visibility Languages</span>
                        </div>
                        <span class="text-[11px] text-slate-400 dark:text-zinc-500">Select supported languages</span>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach($languages as $language)
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-900/80 border border-slate-200/60 dark:border-zinc-800/80 text-xs font-medium text-slate-700 dark:text-zinc-300 hover:border-indigo-400 hover:text-indigo-600 dark:hover:text-indigo-400 cursor-pointer select-none transition-all">
                            <input
                                type="checkbox"
                                name="languages[]"
                                value="{{ $language->code }}"
                                @if(in_array($language->code, $selectedLanguages, true)) checked @endif
                                class="rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500/20 w-3.5 h-3.5 cursor-pointer"
                            />
                            <span>{{ $language->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 2. Categories & Plot Tags -->
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
                <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                        2
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Categories & Discovery Tags</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Select genres and plot tags to enhance mobile recommendations and filters.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">Genres</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5">
                            <template x-for="catName in categoriesList" :key="catName">
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 hover:bg-slate-100 dark:hover:bg-zinc-900 text-xs font-medium text-slate-700 dark:text-zinc-300 cursor-pointer transition-colors">
                                    <input type="checkbox" name="genres[]" :value="catName" x-model="selectedGenres" @change="onGenresChange()" class="rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                                    <span x-text="catName"></span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">Plot Tags</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach($plotTagOptions as $tag)
                                @if($isEdit)
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 hover:bg-slate-100 dark:hover:bg-zinc-900 text-xs font-medium text-slate-700 dark:text-zinc-300 cursor-pointer transition-colors">
                                <input type="checkbox" name="plot_tags[]" value="{{ $tag }}" @if(in_array($tag, $plotTags, true)) checked @endif class="rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5">
                                <span>#{{ $tag }}</span>
                            </label>
                                @else
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 hover:bg-slate-100 dark:hover:bg-zinc-900 text-xs font-medium text-slate-700 dark:text-zinc-300 cursor-pointer transition-colors">
                                <input type="checkbox" name="plot_tags[]" value="{{ $tag }}" x-model="selectedTags" @change="onTagsChange()" class="rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5">
                                <span>#{{ $tag }}</span>
                            </label>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Statistics, Paywall & Status -->
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
                <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                        3
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Statistics, Paywall & Status</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Configure free episodes, initial counts, publishing state, and premium monetization.</p>
                    </div>
                </div>

                <!-- Row 1: Numbers & Counters -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Free Episodes Count <span class="text-rose-500">*</span></label>
                        <input type="number" name="free_episodes" x-model.number="freeEpisodes" min="0" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-bold text-emerald-600 dark:text-emerald-400 focus:outline-none focus:border-indigo-500" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Initial Views</label>
                        <input type="number" name="initial_views" x-model.number="initialViews" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-bold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Initial Likes</label>
                        <input type="number" name="initial_likes" x-model.number="initialLikes" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-bold text-rose-600 dark:text-rose-400 focus:outline-none focus:border-indigo-500" />
                    </div>
                </div>

                <!-- Row 2: Select Dropdowns -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Publish Status</label>
                        <select name="status" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                            <option value="active" @selected(($isEdit ? $series->status : 'active') === 'active')>Active (Published)</option>
                            <option value="draft" @selected($isEdit && $series->status === 'draft')>Draft</option>
                            <option value="upcoming" @selected($isEdit && $series->status === 'upcoming')>Upcoming Release</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Content Rating</label>
                        <select name="content_rating" x-model="contentRating" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                            <option value="all">All Ages</option>
                            <option value="12">12+</option>
                            <option value="15">15+</option>
                            <option value="19">19+</option>
                        </select>
                    </div>
                </div>

                <!-- Row 3: Feature Toggles (Balanced 3-column Layout) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100 dark:border-zinc-800/80">
                    <!-- VIP Premium (Paid){{ $isEdit ? '' : ' - Enabled by default' }} -->
                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/70 dark:bg-zinc-950/60 hover:border-indigo-300 dark:hover:border-indigo-700 cursor-pointer select-none transition-colors">
                        <input type="checkbox" name="is_premium" value="1" x-model="isPremium" class="w-4 h-4 rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <span class="text-xs font-bold text-slate-900 dark:text-zinc-100 block">VIP Premium</span>
                            <span class="text-[10px] text-slate-400 dark:text-zinc-500">Paid coin unlock content</span>
                        </div>
                    </label>

                    <!-- Featured Series -->
                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/70 dark:bg-zinc-950/60 hover:border-indigo-300 dark:hover:border-indigo-700 cursor-pointer select-none transition-colors">
                        <input type="checkbox" name="is_featured" value="1" x-model="isFeatured" class="w-4 h-4 rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <span class="text-xs font-bold text-slate-900 dark:text-zinc-100 block">Featured Series</span>
                            <span class="text-[10px] text-slate-400 dark:text-zinc-500">Highlight in hero banner</span>
                        </div>
                    </label>

                    <!-- Dubbed Audio -->
                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/70 dark:bg-zinc-950/60 hover:border-indigo-300 dark:hover:border-indigo-700 cursor-pointer select-none transition-colors">
                        <input type="checkbox" name="is_dubbed" value="1" x-model="isDubbed" class="w-4 h-4 rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <span class="text-xs font-bold text-slate-900 dark:text-zinc-100 block">Dubbed Series</span>
                            <span class="text-[10px] text-slate-400 dark:text-zinc-500">Contains voiceover audio</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 4. Media & Visual Assets -->
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
                <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                        4
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Media & Visual Assets</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Upload high-resolution poster artwork, banners, and title logos.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Vertical Poster -->
                    <div class="p-4 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/50 dark:bg-zinc-950/40 space-y-3">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Vertical Poster (3:4 Ratio)</label>
                        <div class="flex items-center gap-4">
                            <div class="w-20 h-28 shrink-0 rounded-xl overflow-hidden bg-slate-200 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 flex items-center justify-center shadow-xs">
                                <template x-if="posterPreview">
                                    <img :src="posterPreview" class="w-full h-full object-cover" />
                                </template>
                                <template x-if="!posterPreview">
                                    <i data-lucide="image" class="w-6 h-6 text-slate-400"></i>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <input type="file" name="poster" accept="image/*" @change="updatePoster" class="w-full text-xs text-slate-500 dark:text-zinc-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400 cursor-pointer" />
                                <p class="text-[10px] text-slate-400 mt-1">Recommended: 600x800 px</p>
                            </div>
                        </div>
                    </div>

                    <!-- Featured Wide Banner -->
                    <div class="p-4 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/50 dark:bg-zinc-950/40 space-y-3">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Featured Wide Banner</label>
                        <div class="space-y-2">
                            <div class="w-full h-20 rounded-xl overflow-hidden bg-slate-200 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 flex items-center justify-center shadow-xs">
                                <template x-if="bannerPreview">
                                    <img :src="bannerPreview" class="w-full h-full object-cover" />
                                </template>
                                <template x-if="!bannerPreview">
                                    <span class="text-[10px] text-slate-400">No Banner Selected</span>
                                </template>
                            </div>
                            <input type="file" name="featured_image" accept="image/*" @change="updateBanner" class="w-full text-xs text-slate-500 dark:text-zinc-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400 cursor-pointer" />
                        </div>
                    </div>

                    <!-- Series Logo -->
                    <div class="p-4 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/50 dark:bg-zinc-950/40 space-y-3">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Series Logo (Transparent PNG)</label>
                        <div class="space-y-2">
                            <div class="w-full h-20 rounded-xl overflow-hidden bg-zinc-950 border border-slate-200 dark:border-zinc-800 flex items-center justify-center p-2">
                                <template x-if="logoPreview">
                                    <img :src="logoPreview" class="max-h-full max-w-full object-contain" />
                                </template>
                                <template x-if="!logoPreview">
                                    <span class="text-[10px] text-zinc-500">No Logo Selected</span>
                                </template>
                            </div>
                            <input type="file" name="logo" accept="image/*" @change="updateLogo" class="w-full text-xs text-slate-500 dark:text-zinc-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400 cursor-pointer" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. SEO & Search Metadata (Auto-generated on save if empty) -->
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-xs p-6 space-y-6">
                <div class="flex items-center gap-3 border-b border-slate-100 dark:border-zinc-800/80 pb-4">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                        5
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">SEO & Search Metadata</h2>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">Search engine optimization tags (automatically generated on save if left blank).</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Meta Title</label>
                            <span class="text-[10px] text-slate-400" x-text="(metaTitle || '').length + '/60 chars'"></span>
                        </div>
                        <input
                            type="text"
                            name="meta_title"
                            x-model="metaTitle"
                            @input="seoTouched.title = true"
                            placeholder="e.g. The Billionaire's Secret Heir - Watch Drama Online | DrameReel"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20"
                        />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Meta Keywords</label>
                            <span class="text-[10px] text-slate-400">Comma-separated</span>
                        </div>
                        <input
                            type="text"
                            name="meta_keywords"
                            x-model="metaKeywords"
                            @input="seoTouched.keywords = true"
                            placeholder="e.g. short drama, romance, billionaire, episodes"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Meta Description</label>
                        <span class="text-[10px] text-slate-400" x-text="(metaDescription || '').length + '/160 chars'"></span>
                    </div>
                    <textarea
                        name="meta_description"
                        x-model="metaDescription"
                        @input="seoTouched.description = true"
                        rows="2"
                        placeholder="Concise summary for search engine snippets..."
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20"
                    ></textarea>
                </div>
            </div>

            <!-- Form Action Footer -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ url('/series') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                <span>Cancel</span>
    </a>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 active:scale-98 text-white font-bold rounded-xl text-sm flex items-center gap-2 shadow-sm shadow-indigo-600/20 transition-all duration-150">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>{{ $isEdit ? 'Update Series' : 'Save & Publish Short Drama Series' }}</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Script Block -->
    <script>
        function seriesForm() {
            return {
                title: @js($initial['title']),
                slug: @js($initial['slug']),
@if(!$isEdit)
                slugTouched: false,
@endif
                synopsis: @js($initial['synopsis']),
                freeEpisodes: @js($initial['free_episodes']),
                initialViews: @js($initial['views']),
                initialLikes: @js($initial['likes']),
@if($isEdit)
                isFeatured: @js($initial['is_featured']),
                isPremium: @js($initial['is_premium']),
                isDubbed: @js($initial['is_dubbed']),
                contentRating: @js($initial['content_rating']),
                categoriesList: @js($categoryNames),
                selectedGenres: @js($initial['selected_genres']),
                posterPreview: @js($initial['poster']),
                bannerPreview: @js($initial['banner']),
                posterArPreview: "",
                bannerArPreview: "",
                logoPreview: @js($initial['logo']),
                logoArPreview: "",
                metaTitle: @js($initial['meta_title']),
                metaKeywords: @js($initial['meta_keywords']),
                metaDescription: @js($initial['meta_description']),
                seoTouched: {
                    title: true,
                    keywords: true,
                    description: true,
                },
                translationArGenres: "[]",
@else
                metaTitle: "",
                metaKeywords: "",
                metaDescription: "",
                seoTouched: {
                    title: false,
                    keywords: false,
                    description: false,
                },
                isFeatured: false,
                isPremium: true, // Default checked (paid)
                isDubbed: false,
                contentRating: "all",
                categoriesList: @js($categoryNames),
                selectedGenres: [],
                selectedTags: [],
                posterPreview: '',
                bannerPreview: '',
                posterArPreview: '',
                bannerArPreview: '',
                logoPreview: '',
                logoArPreview: '',
                translationArGenres: "",
                allowOverwrite: "0",

@endif
                tmdbPosterUrl: '',
                tmdbFeaturedImageUrl: '',
                tmdbPosterArUrl: '',
                tmdbFeaturedImageArUrl: '',
                tmdbLogoUrl: '',
                tmdbLogoArUrl: '',
                tmdbQuery: '',
                tmdbResults: [],
                tmdbLoading: false,
                tmdbSearching: false,

                aiStoryIdea: '',
                aiTheme: 'Billionaire Secret Identity',
                aiTone: 'Intense Dramatic Cliffhangers',
                aiGenerating: false,
                aiError: '',
                aiSuccessMessage: '',

                init() {
                    if (this.title && (!this.metaTitle || !this.metaDescription)) {
                        this.autoGenerateAllSeo(false);
                    }
                },
@if(!$isEdit)

                slugify(text) {
                    return text.toString().toLowerCase().trim()
                        .replace(/\s+/g, '-')
                        .replace(/[^\w\-]+/g, '')
                        .replace(/\-\-+/g, '-');
                },

                onTitleChange() {
                    if (!this.slugTouched && this.title) {
                        this.slug = this.slugify(this.title);
                    }
                    if (!this.seoTouched.title) {
                        this.generateMetaTitle();
                    }
                    if (!this.seoTouched.keywords) {
                        this.generateMetaKeywords();
                    }
                    if (!this.seoTouched.description && !this.synopsis) {
                        this.generateMetaDescription();
                    }
                },
@else

                onTitleChange() {
                    if (!this.seoTouched.title) {
                        this.generateMetaTitle();
                    }
                    if (!this.seoTouched.keywords) {
                        this.generateMetaKeywords();
                    }
                    if (!this.seoTouched.description && !this.synopsis) {
                        this.generateMetaDescription();
                    }
                },
@endif

                onSynopsisChange() {
                    if (!this.seoTouched.description) {
                        this.generateMetaDescription();
                    }
                },

                onGenresChange() {
                    if (!this.seoTouched.keywords) {
                        this.generateMetaKeywords();
                    }
                },
@if(!$isEdit)

                onTagsChange() {
                    if (!this.seoTouched.keywords) {
                        this.generateMetaKeywords();
                    }
                },
@endif

                generateMetaTitle() {
                    if (this.title && this.title.trim()) {
                        this.metaTitle = `${this.title.trim()} - Watch Drama Online | DrameReel`;
                    }
                },

                generateMetaDescription() {
                    if (this.synopsis && this.synopsis.trim()) {
                        const clean = this.synopsis.trim();
                        this.metaDescription = clean.length > 155 ? clean.substring(0, 152) + '...' : clean;
                    } else if (this.title && this.title.trim()) {
                        this.metaDescription = `Stream and watch ${this.title.trim()} short drama series online in HD. Enjoy full episodes and exclusive reels on DrameReel.`;
                    }
                },

                generateMetaKeywords() {
                    const kw = [];
                    if (this.title && this.title.trim()) {
                        kw.push(this.title.trim().toLowerCase());
                    }
                    kw.push('short drama', 'watch online', 'full episodes', 'reels');
                    (this.selectedGenres || []).forEach(g => {
                        if (g && typeof g === 'string') kw.push(g.toLowerCase());
                    });
                    (this.selectedTags || []).forEach(t => {
                        if (t && typeof t === 'string') kw.push(t.toLowerCase());
                    });
                    this.metaKeywords = [...new Set(kw)].filter(Boolean).join(', ');
                },

                autoGenerateAllSeo(force = false) {
                    if (force) {
                        this.seoTouched.title = false;
                        this.seoTouched.description = false;
                        this.seoTouched.keywords = false;
                    }
                    this.generateMetaTitle();
                    this.generateMetaDescription();
                    this.generateMetaKeywords();
                },

                prepareSubmission() {
@if($isEdit)
                    if (!this.metaTitle || !this.metaTitle.trim()) {
                        this.generateMetaTitle();
                    }
                    if (!this.metaDescription || !this.metaDescription.trim()) {
                        this.generateMetaDescription();
                    }
                    if (!this.metaKeywords || !this.metaKeywords.trim()) {
                        this.generateMetaKeywords();
                    }
@else
                    // If SEO fields are empty when submitting, generate them automatically
                    if (!this.metaTitle || !this.metaTitle.trim()) {
                        this.generateMetaTitle();
                    }
                    if (!this.metaDescription || !this.metaDescription.trim()) {
                        this.generateMetaDescription();
                    }
                    if (!this.metaKeywords || !this.metaKeywords.trim()) {
                        this.generateMetaKeywords();
                    }
@endif
                },

                submitForm() {
                    this.prepareSubmission();
                    document.getElementById('series-form').requestSubmit();
                },

                async generateWithAi() {
                    if (!this.aiStoryIdea.trim()) {
                        this.aiError = 'Please enter a Story Concept / Premise before generating.';
                        return;
                    }
                    this.aiGenerating = true;
                    this.aiError = '';
                    this.aiSuccessMessage = '';

                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                        const res = await fetch('{{ url('/series/generate-ai') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify({
                                story_idea: this.aiStoryIdea,
                                theme: this.aiTheme,
                                tone: this.aiTone
                            })
                        });

                        const json = await res.json();
                        if (!res.ok || !json.status) {
                            throw new Error(json.message || 'Failed to generate metadata using AI.');
                        }

                        const d = json.data;
                        this.title = d.title;
                        this.slug = d.slug;
                        this.synopsis = d.synopsis;
                        this.contentRating = d.content_rating || 'all';
                        this.metaTitle = d.meta_title || '';
                        this.metaDescription = d.meta_description || '';
                        this.metaKeywords = d.meta_keywords || '';

                        this.seoTouched.title = true;
                        this.seoTouched.description = true;
                        this.seoTouched.keywords = true;
@if(!$isEdit)
                        this.slugTouched = true;
@endif

                        // Match genres
                        this.selectedGenres = [];
                        (d.genres || []).forEach(aiGenre => {
                            const match = this.categoriesList.find(c => c.toLowerCase() === aiGenre.toLowerCase());
                            if (!match) {
                                this.categoriesList.push(aiGenre);
                            }
                            const finalName = match || aiGenre;
                            if (!this.selectedGenres.includes(finalName)) {
                                this.selectedGenres.push(finalName);
                            }
                        });

                        // Match tags
                        this.selectedTags = [];
                        (d.plot_tags || []).forEach(tag => {
                            if (!this.selectedTags.includes(tag)) {
                                this.selectedTags.push(tag);
                            }
                        });

                        this.aiSuccessMessage = 'Series details and SEO metadata successfully generated with AI and applied to form!';
                    } catch (e) {
                        console.error(e);
                        this.aiError = e.message || 'An error occurred during AI generation.';
                    } finally {
                        this.aiGenerating = false;
                    }
                },

                async searchTmdb() {
                    if (!this.tmdbQuery.trim()) return;
                    this.tmdbSearching = true;
                    try {
                        const res = await fetch(`{{ url('/series/search-tmdb') }}?query=${encodeURIComponent(this.tmdbQuery)}`);
                        this.tmdbResults = await res.json();
                    } catch(e) {
                        console.error(e);
                    } finally {
                        this.tmdbSearching = false;
                    }
                },

                async selectTmdbShow(tmdbId) {
                    this.tmdbLoading = true;
                    try {
                        const res = await fetch(`{{ url('/series/import-tmdb') }}/:id`.replace(':id', tmdbId));
                        const json = await res.json();
                        if (json.status && json.data) {
@if($isEdit)
                            const prevSlug = this.slug;
                            const d = json.data;
@else
                            const d = json.data;
                            this.allowOverwrite = '1';
@endif
                            this.title = d.title;
@if($isEdit)
                            this.slug = prevSlug;
@else
                            this.slug = d.slug;
@endif
                            this.synopsis = d.synopsis;
                            this.metaTitle = d.meta_title || '';
                            this.metaKeywords = d.meta_keywords || '';
                            this.metaDescription = d.meta_description || '';

                            if (!this.metaTitle || !this.metaDescription) {
                                this.autoGenerateAllSeo(false);
                            }

                            this.translationArGenres = JSON.stringify(d.translations?.ar?.genres_map || {});

                            // Match genres
                            this.selectedGenres = [];
                            (d.genres || []).forEach(tmdbGenre => {
                                const match = this.categoriesList.find(c => c.toLowerCase() === tmdbGenre.toLowerCase());
                                if (!match) {
                                    this.categoriesList.push(tmdbGenre);
                                }
                                const finalName = match || tmdbGenre;
                                if (!this.selectedGenres.includes(finalName)) {
                                    this.selectedGenres.push(finalName);
                                }
                            });
@if(!$isEdit)

                            // Match tags
                            this.selectedTags = [];
                            const allTags = ['Revenge', 'Billionaire', 'Secret Identity', 'Romance', 'CEO', 'Reincarnation', 'Workplace', 'Action'];
                            allTags.forEach(tag => {
                                const keywordString = (d.meta_keywords || '').toLowerCase();
                                if (keywordString.includes(tag.toLowerCase()) || (d.synopsis && d.synopsis.toLowerCase().includes(tag.toLowerCase()))) {
                                    this.selectedTags.push(tag);
                                }
                            });
@endif

                            if (d.poster_url) {
                                this.posterPreview = d.poster_url;
                                this.tmdbPosterUrl = d.poster_url;
                            }
                            if (d.poster_ar_url) {
                                this.posterArPreview = d.poster_ar_url;
                                this.tmdbPosterArUrl = d.poster_ar_url;
                            }

                            if (d.featured_image_url) {
                                this.bannerPreview = d.featured_image_url;
                                this.tmdbFeaturedImageUrl = d.featured_image_url;
                            }
                            if (d.featured_image_ar_url) {
                                this.bannerArPreview = d.featured_image_ar_url;
                                this.tmdbFeaturedImageArUrl = d.featured_image_ar_url;
                            }

                            const pickedLogo = d.logo_url || '';
                            const pickedLogoAr = d.logo_ar_url || pickedLogo;

                            this.logoPreview = pickedLogo;
                            this.tmdbLogoUrl = pickedLogo;
                            this.logoArPreview = pickedLogoAr;
                            this.tmdbLogoArUrl = pickedLogoAr;

                            this.tmdbResults = [];
                            this.tmdbQuery = '';
                        }
                    } catch(e) {
                        console.error(e);
                    } finally {
                        this.tmdbLoading = false;
                    }
                },

                updatePoster(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.posterPreview = URL.createObjectURL(file);
                        this.tmdbPosterUrl = '';
                    }
                },
                updateBanner(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.bannerPreview = URL.createObjectURL(file);
                        this.tmdbFeaturedImageUrl = '';
                    }
                },
                updateLogo(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.logoPreview = URL.createObjectURL(file);
                        this.tmdbLogoUrl = '';
                    }
                }
            };
        }
    </script>
@endsection
