@php
    $seo = \App\Models\PageSeo::forPage('levels_archive');
    $settings = \App\Models\SiteSetting::getSettings();
@endphp
@extends('layouts.app')

@section('content')

    {{-- Clean Header --}}
    <div class="bg-white border-b border-slate-200/70 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-3" aria-label="Fil d'Ariane">
                <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Accueil</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-slate-800 font-semibold">Niveaux & Séries</span>
            </nav>

            <div class="max-w-3xl">
                <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Tous les Niveaux du Cursus Marocain
                </h1>
                <p class="text-slate-600 text-sm sm:text-base mt-2 leading-relaxed">
                    Sélectionnez votre niveau scolaire pour accéder directement à la liste complète des cours, résumés de chapitres, séries d'exercices et fiches PDF ({{ $totalLessons ?? \App\Models\Lesson::cachedTotalCount() }}+ ressources disponibles).
                </p>
            </div>
        </div>
    </div>

    {{-- Cycles & Levels Grid --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-14">
        @php
            $cycleMeta = [
                'Collège' => [
                    'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'icon' => '📐',
                    'subtitle' => 'Enseignement secondaire collégial marocain (1AC, 2AC, 3AC).',
                ],
                'Tronc Commun' => [
                    'badge' => 'bg-orange-50 text-orange-700 border-orange-200',
                    'icon' => '⚙️',
                    'subtitle' => 'Première année du lycée : Tronc Commun Scientifique & Littéraire.',
                ],
                '1ère Bac' => [
                    'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'icon' => '📊',
                    'subtitle' => 'Préparation de l\'Examen Régional : Sciences Maths, Expérimentales, Économie et Lettres.',
                ],
                '2ème Bac' => [
                    'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'icon' => '🎓',
                    'subtitle' => 'Année terminale de l\'Examen National du Baccalauréat marocain.',
                ],
            ];
        @endphp

        @foreach($levels as $cycle => $cycleLevels)
            @php $meta = $cycleMeta[$cycle] ?? $cycleMeta['Collège']; @endphp
            <div>
                {{-- Cycle Section Header --}}
                <div class="flex items-center gap-3 mb-6">
                    <span class="text-2xl">{{ $meta['icon'] }}</span>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                            <span>{{ $cycle }}</span>
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full border {{ $meta['badge'] }}">
                                {{ count($cycleLevels) }} Niveaux
                            </span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $meta['subtitle'] }}</p>
                    </div>
                </div>

                {{-- Level Cards --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($cycleLevels as $level)
                        <a href="{{ route('lessons.level', $level->slug) }}"
                           class="group bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs hover:shadow-md hover:border-blue-300 transition-all flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-xs font-bold bg-slate-100 group-hover:bg-blue-600 group-hover:text-white text-slate-700 px-2.5 py-1 rounded-lg transition-colors">
                                        {{ $level->code }}
                                    </span>
                                    <span class="text-xs font-semibold text-slate-400 group-hover:text-blue-600 transition-colors">
                                        {{ $level->lessons_count ?? $level->lessons()->count() }} cours
                                    </span>
                                </div>

                                <h3 class="text-sm font-bold text-slate-900 group-hover:text-blue-600 transition-colors leading-snug">
                                    {{ $level->name }}
                                </h3>
                            </div>

                            <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-blue-600">
                                <span>Voir le programme</span>
                                <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

@endsection
