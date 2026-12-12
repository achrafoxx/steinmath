@php
    $seo = new \App\Models\PageSeo([
        'meta_title' => 'Recherche : ' . $term . ' | SteinMath',
        'meta_description' => 'Résultats de recherche pour "' . $term . '" sur SteinMath.',
    ]);
    $settings = \App\Models\SiteSetting::getSettings();
@endphp
@extends('layouts.app')

@section('content')

    {{-- Clean Header --}}
    <div class="bg-white border-b border-slate-200/70 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-3" aria-label="Fil d'Ariane">
                <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Accueil</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-slate-800 font-semibold">Recherche</span>
            </nav>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        Résultats de recherche
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        {{ $lessons->total() }} cours trouvé(s) pour le terme « <span class="font-bold text-slate-800">{{ $term }}</span> »
                    </p>
                </div>

                {{-- Quick Return --}}
                <a href="{{ route('niveaux') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700">
                    <span>Voir tous les niveaux</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>

    {{-- Search Results Body --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        {{-- Search Input Bar --}}
        <form action="{{ route('lessons.search') }}" method="GET" class="mb-10 max-w-2xl">
            <div class="relative flex items-center">
                <svg class="w-4 h-4 text-slate-400 absolute left-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text"
                       name="q"
                       value="{{ $term }}"
                       placeholder="Rechercher un autre terme, cours ou chapitre..."
                       class="w-full pl-11 pr-28 py-3 text-xs bg-white border border-slate-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none shadow-2xs transition-all">
                <button type="submit"
                        class="absolute right-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-lg shadow-2xs transition-all">
                    Rechercher
                </button>
            </div>
        </form>

        @if($lessons->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center max-w-lg mx-auto shadow-sm">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 text-2xl flex items-center justify-center mx-auto mb-4">
                    🔍
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">Aucun cours trouvé</h3>
                <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                    Nous n'avons trouvé aucun cours correspondant à « {{ $term }} ». Essayez d'utiliser des termes plus généraux comme « Dérivée », « Suites », « Géométrie » ou explorez les niveaux.
                </p>
                <div class="flex items-center justify-center gap-3">
                    <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                        Retour à l'accueil
                    </a>
                    <a href="{{ route('niveaux') }}" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-2xs transition-all">
                        Tous les niveaux
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($lessons as $lesson)
                    <a href="{{ route('lessons.show', $lesson->slug) }}"
                       class="group bg-white rounded-2xl border border-slate-200/70 p-5 shadow-2xs hover:shadow-md hover:border-blue-300 transition-all flex flex-col justify-between">
                        <div>
                            {{-- Badges --}}
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/80">
                                    {{ $lesson->level->code ?? 'MATH' }}
                                </span>
                                <div class="flex items-center gap-1">
                                    @if($lesson->hasPdf())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">PDF</span>
                                    @endif
                                    @if($lesson->hasImage())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700">Image</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Chapter --}}
                            <div class="text-xs font-semibold text-slate-400 mb-1">
                                {{ $lesson->chapter }}
                            </div>

                            {{-- Title --}}
                            <h3 class="text-sm font-bold text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-2 leading-snug">
                                {{ $lesson->title }}
                            </h3>

                            @if($lesson->description)
                                @php
                                    $plainSearchExcerpt = preg_replace('/\s+/u', ' ', trim(strip_tags($lesson->description)));
                                    $plainSearchExcerpt = preg_replace('/^Présentation du chapitre\s*:\s*/iu', '', $plainSearchExcerpt);
                                @endphp
                                <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
                                    {{ $plainSearchExcerpt }}
                                </p>
                            @endif
                        </div>

                        {{-- Metadata --}}
                        <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                            <span>{{ optional($lesson->created_at)->format('d/m/Y') ?? 'Récemment' }}</span>
                            <span class="flex items-center gap-1 font-medium">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                {{ number_format($lesson->views_count ?? 0) }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- Pagination Links --}}
            @if($lessons->hasPages())
                <div class="mt-10">
                    {{ $lessons->appends(['q' => $term])->links() }}
                </div>
            @endif
        @endif

    </div>

@endsection
