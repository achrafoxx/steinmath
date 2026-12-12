@php
    $seo = $seo ?? \App\Models\PageSeo::forPage('about');
    $settings = $settings ?? \App\Models\SiteSetting::getSettings();
    $totalLessons = $totalLessons ?? \App\Models\Lesson::cachedTotalCount();
@endphp
@extends('layouts.app')

@section('content')

    {{-- Clean Editorial Header --}}
    <div class="bg-white border-b border-slate-200/70 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-3" aria-label="Fil d'Ariane">
                <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Accueil</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-slate-800 font-semibold">À Propos</span>
            </nav>

            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200/80 text-blue-700 text-xs font-semibold mb-3">
                    <span>Projet Éducatif Marocain Indépendant</span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    {{ $settings->about_title ?? 'À Propos de SteinMath' }}
                </h1>
                <p class="text-slate-600 text-base sm:text-lg mt-3 leading-relaxed">
                    Initiative pédagogique marocaine indépendante dédiée à simplifier l'apprentissage des mathématiques pour les élèves du Collège au Baccalauréat (BIOF).
                </p>
            </div>
        </div>
    </div>

    {{-- Editorial Content Canvas --}}
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">

        {{-- Mission & Image Card --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-8 lg:p-10 shadow-sm">
            <div class="grid grid-cols-1 {{ !empty($settings->about_image) ? 'lg:grid-cols-12' : '' }} gap-10 items-center">

                @if(!empty($settings->about_image))
                    <div class="lg:col-span-5">
                        <div class="rounded-2xl overflow-hidden border border-slate-200/80 shadow-md">
                            <img src="{{ asset('storage/' . $settings->about_image) }}"
                                 alt="{{ $settings->about_title ?? 'À Propos de SteinMath' }}"
                                 class="w-full h-auto object-cover max-h-96">
                        </div>
                    </div>
                @endif

                <div class="{{ !empty($settings->about_image) ? 'lg:col-span-7' : 'w-full' }} space-y-5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl font-bold">
                            ∑
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-slate-900">Mission & Démarche Pédagogique</h2>
                            <p class="text-xs text-slate-400 font-semibold uppercase tracking-wider">Initiative Éducative Indépendante & Gratuite</p>
                        </div>
                    </div>

                    <div class="prose prose-slate max-w-none text-slate-600 leading-relaxed text-sm space-y-3.5">
                        <p>
                            <strong>SteinMath</strong> est un projet éducatif marocain indépendant né d'une conviction simple : chaque élève au Maroc, quelle que soit sa ville ou son établissement, doit pouvoir accéder gratuitement à des supports mathématiques clairs, structurés et rigoureux.
                        </p>
                        <p>
                            De la 1ère année du Collège jusqu'à la 2ème année du Baccalauréat (Sciences Mathématiques, Sciences Expérimentales, Sciences Économiques, Lettres), nous organisons et mettons à disposition des cours complets, des résumés méthodologiques par chapitre, des séries d'exercices progressifs ainsi que des sujets de devoirs surveillés et d'examens en PDF conformes au cursus marocain (BIOF).
                        </p>
                        <p>
                            Notre approche privilégie la compréhension des définitions, la maîtrise des méthodes types et la rigueur de la rédaction afin d'aider chaque élève à progresser durablement et à aborder ses contrôles continus et examens officiels en toute confiance. Pour toute question ou suggestion pédagogique, notre équipe est joignable à l'adresse <a href="mailto:contact@steinmath.com" class="text-blue-600 font-semibold hover:underline">contact@steinmath.com</a>.
                        </p>
                    </div>
                </div>

            </div>
        </div>

        {{-- Key Metrics / Numbers (Dynamic Unified Count) --}}
        @php
            $stats = [
                ['number' => $totalLessons . '+', 'label' => 'Ressources & Supports PDF'],
                ['number' => '13', 'label' => 'Niveaux & Filières BIOF'],
                ['number' => '100%', 'label' => 'Gratuit & Sans Inscription'],
                ['number' => '24/7', 'label' => 'Accès Libre en Ligne'],
            ];
        @endphp
        <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
            @foreach($stats as $stat)
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 text-center shadow-2xs hover:shadow-sm transition-all">
                    <div class="text-3xl lg:text-4xl font-extrabold text-blue-600 mb-1.5">
                        {{ $stat['number'] }}
                    </div>
                    <div class="text-xs font-semibold text-slate-600">
                        {{ $stat['label'] }}
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Pedagogical Pillars --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-7 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-sm transition-all">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mb-4">
                    📚
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-2">Cours & Résumés Structurés</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Définitions rigoureuses, propriétés essentielles et synthèses méthodologiques organisées chapitre par chapitre selon le programme BIOF.
                </p>
            </div>

            <div class="bg-white p-7 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-sm transition-all">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl mb-4">
                    ✍️
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-2">Entraînement & Évaluations</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Séries d'exercices progressifs, modèles de devoirs surveillés et sujets d'examens locaux, régionaux et nationaux classés par niveau.
                </p>
            </div>

            <div class="bg-white p-7 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-sm transition-all">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl mb-4">
                    📄
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-2">Fiches PDF Téléchargeables</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Documents imprimables et consultables en ligne pour réviser efficacement avant chaque contrôle sans inscription préalable.
                </p>
            </div>
        </div>

        {{-- Levels Covered --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-8 shadow-sm">
            <h2 class="text-xl font-bold text-slate-900 mb-6 flex items-center gap-2.5">
                <span>🎓</span>
                <span>Niveaux et Filières Couverts</span>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @php $aboutLevels = \App\Models\Level::orderBy('order')->get()->groupBy('cycle'); @endphp
                @foreach($aboutLevels as $cycle => $cycleLevels)
                    <div class="p-5 rounded-xl bg-slate-50 border border-slate-200/70">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-2">{{ $cycle }}</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($cycleLevels as $level)
                                <a href="{{ route('lessons.level', $level->slug) }}"
                                   class="px-2.5 py-1 text-xs font-bold rounded-lg bg-white border border-slate-200 text-slate-800 hover:bg-blue-600 hover:text-white hover:border-blue-600 transition-all shadow-2xs">
                                    {{ $level->code }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Call To Action --}}
        <div class="text-center bg-white rounded-2xl border border-slate-200/80 p-10 shadow-sm max-w-2xl mx-auto">
            <h3 class="text-xl font-black text-slate-900 mb-2">Commencez dès aujourd'hui vos révisions</h3>
            <p class="text-xs text-slate-500 mb-6">Accédez gratuitement à tous les cours sans inscription préalable.</p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('niveaux') }}"
                   class="px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all">
                    Explorer les cours
                </a>
                <a href="{{ route('contact') }}"
                   class="px-6 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                    Nous contacter
                </a>
            </div>
        </div>

    </div>

@endsection
