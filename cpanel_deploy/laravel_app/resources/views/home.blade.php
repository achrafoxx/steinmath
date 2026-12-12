@php
    // =========================================================================
    // SMART FORMATTER ENGINE POUR LA PAGE D'ACCUEIL (DERNIERS COURS & VIDÉOS)
    // =========================================================================
    if (!function_exists('steinmath_clean_Data')) {
        function steinmath_clean_Data($rawTitle, $rawChapter, $levelName = '', $levelCode = '') {
            $t = trim((string) $rawTitle);
            $c = trim((string) $rawChapter);

            $cleanStr = function($str) {
                $s = preg_replace('/(www\.steinmaths?\.com_?|_?steinma+ths?|_?-?copie)/i', '', $str);
                $s = str_replace(['_', '.'], [' ', ' '], $s);
                $typos = [
                    '/\bintgrale\b/i' => 'Intégrale',
                    '/\bntion\b/i' => 'Notion',
                    '/\bcacul\b/i' => 'Calcul',
                    '/\bvecteures\b/i' => 'Vecteurs',
                    '/\bexercies\b/i' => 'Exercices',
                    '/\bexaman\b/i' => 'Examen',
                    '/\bcontole\b/i' => 'Contrôle',
                    '/\blogarithmiqes\b/i' => 'Logarithmes',
                    '/\bintroducton\b/i' => 'Introduction',
                    '/\bgeneralite\b/i' => 'Généralités',
                    '/\bprobabilite\b/i' => 'Probabilités',
                    '/\bderivation\b/i' => 'Dérivation',
                    '/\bcontinuite\b/i' => 'Continuité',
                    '/\bgeometrie\b/i' => 'Géométrie',
                    '/\bsymetrie\b/i' => 'Symétrie',
                    '/\btheoreme\b/i' => 'Théorème',
                    '/\bequations?\b/i' => 'Équations',
                    '/\binequations?\b/i' => 'Inéquations',
                    '/Ordre-et-operationsOrdre-et-operations/i' => 'Ordre et opérations',
                ];
                foreach ($typos as $pattern => $replacement) {
                    $s = preg_replace($pattern, $replacement, $s);
                }
                $s = preg_replace('/\s+\d{2,5}$/', '', $s);
                return trim(preg_replace('/\s+/', ' ', str_replace('-', ' ', $s)));
            };

            $docType = 'cours';
            $isCorrige = (bool) preg_match('/(\bcor\b|corrig|correction)/i', $t);
            $formattedTitle = $t;
            $formattedChapter = $c;

            if (preg_match('/(?:^\d+[\s\-_]+)?(SM|SX|SE|PC|SVT|ECO)[\.\s\-_]*(\d{4})\s*(N\d?|R)/i', $t, $m)) {
                $docType = 'examen_national';
                $branchCode = strtoupper($m[1]);
                $year = $m[2];
                $sessionRaw = strtoupper($m[3]);
                $sessionName = (strpos($sessionRaw, 'N') === 0) ? 'Session Normale' : 'Session Rattrapage';
                if ($branchCode === 'SM') {
                    $branchLabel = '2 Bac Sciences Mathématiques';
                } elseif (in_array($branchCode, ['SX', 'PC', 'SVT'])) {
                    $branchLabel = '2 Bac PC / SVT (Sciences Exp.)';
                } elseif (in_array($branchCode, ['SE', 'ECO'])) {
                    $branchLabel = '2 Bac Sciences Économiques';
                } else {
                    $branchLabel = $levelName ?: $levelCode;
                }
                $prefix = $isCorrige ? 'Corrigé Examen National Maths ' : 'Examen National Maths ';
                $formattedTitle = "{$prefix}{$year} ({$sessionName}) – {$branchLabel} PDF";
                $formattedChapter = "Examen National {$year} ({$sessionName})";
            } elseif (preg_match('/(examen.*blanc|examan.*blanc)/i', $t)) {
                $docType = 'examen_national';
                $num = '';
                if (preg_match('/0?(\d+)/', $t, $nm)) { $num = ' N°' . $nm[1]; }
                $formattedTitle = "Examen National Blanc de Maths{$num} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Examen Blanc{$num}";
            } elseif (preg_match('/^ER[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'examen_regional';
                $num = $m[1];
                $formattedTitle = "Examen Régional de Mathématiques (Modèle {$num}) – {$levelName} PDF";
                $formattedChapter = "Examen Régional – Modèle {$num}";
            } elseif (preg_match('/^EL[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'examen_local';
                $num = $m[1];
                $formattedTitle = "Examen Local de Mathématiques (Modèle {$num}) – {$levelName} PDF";
                $formattedChapter = "Examen Local – Modèle {$num}";
            } elseif (preg_match('/^(?:DM[\s\-_]*0?(\d+)|D\.?L[\s\-_]*N?0?(\d+)|devoirs?[\s\-_]*libres?[\s\-_]*0?(\d+)|correction[\s\-_]*dl0?(\d+))/i', $t, $m)) {
                $docType = 'dm';
                $num = !empty($m[1]) ? $m[1] : (!empty($m[2]) ? $m[2] : (!empty($m[3]) ? $m[3] : (!empty($m[4]) ? $m[4] : '1')));
                $mod = '';
                if (preg_match('/modele[\s\-_]*0?(\d+)/i', $t, $mm)) {
                    $mod = ' (Modèle ' . $mm[1] . ')';
                } elseif (preg_match('/^(?:DM)[\s\-_]*\d+[\s\-_]+(\d+)$/i', $t, $mm)) {
                    $mod = ' (Modèle ' . $mm[1] . ')';
                }
                $prefix = $isCorrige ? "Corrigé Devoir Libre (DM) N°{$num}" : "Devoir Libre (DM) de Maths N°{$num}";
                $formattedTitle = "{$prefix}{$mod} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Devoir Libre N°{$num}{$mod}";
            } elseif (preg_match('/^(?:DS[\s\-_]*0?(\d+)|(\d+)D(?:S)?[\s\-_]|D\.?S[\s\-_]*N?[\s\-_]*0?(\d+)|dev(?:oir)?[\s\-_]*N?0?(\d+)|cont(?:r)?ole[\s\-_]*0?(\d+)|corrigee?[\s\-_]*D\.?s0?(\d+))/i', $t, $m)) {
                $docType = 'devoir';
                $num = '';
                for ($i = 1; $i <= 6; $i++) {
                    if (!empty($m[$i])) { $num = $m[$i]; break; }
                }
                $num = $num ?: '1';
                $mod = '';
                if (preg_match('/(?:modele|m)[\s\-_]*0?(\d+)/i', $t, $mm)) {
                    $mod = ' (Modèle ' . $mm[1] . ')';
                } elseif (preg_match('/^DS[\s\-_]*\d+[\s\-_]+(\d+)$/i', $t, $mm)) {
                    $mod = ' (Modèle ' . $mm[1] . ')';
                }
                $sem = '';
                if (preg_match('/(?:semestre|semester|s)[\s\-_]*0?([12])/i', $t, $sm)) {
                    $sem = ' S' . $sm[1];
                }
                $prefix = $isCorrige ? "Corrigé Devoir Surveillé N°{$num}{$sem}" : "Devoir Surveillé N°{$num}{$sem} Maths";
                $formattedTitle = "{$prefix}{$mod} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Devoir Surveillé N°{$num}{$sem}";
            } elseif (preg_match('/^serie[\s\-_]*N?[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'exercices';
                $num = $m[1];
                $mod = '';
                if (preg_match('/^serie[\s\-_]*\d+[\s\-_]+(\d+)$/i', $t, $mm)) {
                    $mod = ' (Série ' . $mm[1] . ')';
                }
                $formattedTitle = "Série d'Exercices de Mathématiques N°{$num}{$mod} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Série d'Exercices N°{$num}";
            } elseif (preg_match('/test[\s\-_]*diagnostique/i', $t)) {
                $docType = 'test_diag';
                $formattedTitle = "Test Diagnostique de Mathématiques – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Test Diagnostique";
            } else {
                if (preg_match('/(exercice|exo|serie)/i', $t)) {
                    $docType = 'exercices';
                } else {
                    $docType = 'cours';
                }
                if (preg_match('/(steinmath|--|^\d{1,2}[\.\-_\s])/i', $t)) {
                    $cleaned = $cleanStr($t);
                    $cleaned = preg_replace('/^\d+\s+/', '', $cleaned);
                    $cleaned = ucfirst($cleaned);
                    if ($docType === 'exercices' && !preg_match('/exercice/i', $cleaned)) {
                        $formattedTitle = "Exercices : {$cleaned} – {$levelName} ({$levelCode}) PDF";
                    } elseif ($docType === 'cours' && !preg_match('/cours/i', $cleaned)) {
                        $formattedTitle = "Cours : {$cleaned} – {$levelName} ({$levelCode}) PDF";
                    } else {
                        $formattedTitle = "{$cleaned} – {$levelName} ({$levelCode}) PDF";
                    }
                    $formattedChapter = preg_replace('/\b(cours|exercices?|exo|serie)\b/i', '', $cleaned);
                    $formattedChapter = trim(preg_replace('/\s+/', ' ', $formattedChapter)) ?: $cleaned;
                }
            }

            $formattedChapClean = $cleanStr($formattedChapter);
            $formattedChapClean = preg_replace('/^\d+\s+/', '', $formattedChapClean);
            if (preg_match('/^serie\s*0?(\d+)/i', $formattedChapClean, $scm)) {
                $formattedChapClean = "Série d'Exercices N°" . $scm[1];
            } elseif (preg_match('/^ds\s*0?(\d+)/i', $formattedChapClean, $scm)) {
                $formattedChapClean = "Devoir Surveillé N°" . $scm[1];
            } elseif (preg_match('/^dm\s*0?(\d+)/i', $formattedChapClean, $scm)) {
                $formattedChapClean = "Devoir Libre N°" . $scm[1];
            }
            $formattedChapter = ucfirst($formattedChapClean ?: $levelName);

            return [
                'title' => $formattedTitle,
                'chapter' => $formattedChapter,
                'type' => $docType,
                'is_corrige' => $isCorrige,
            ];
        }
    }

    if (!function_exists('steinmath_card_excerpt')) {
        function steinmath_card_excerpt($lesson, $smartData, $levelName, $levelCode) {
            if (!empty($lesson->description) && !preg_match('/^Consultez le cours\/document/i', trim(strip_tags($lesson->description)))) {
                $plain = preg_replace('/\s+/u', ' ', trim(strip_tags($lesson->description)));
                $plain = preg_replace('/^Présentation du chapitre\s*:\s*/iu', '', $plain);
                if (mb_strlen($plain) > 160) {
                    $cut = mb_substr($plain, 0, 157);
                    $lastSpace = mb_strrpos($cut, ' ');
                    if ($lastSpace !== false && $lastSpace > 80) {
                        $cut = mb_substr($cut, 0, $lastSpace);
                    }
                    return rtrim($cut, " \t\n\r\0\x0B,;:.-–") . '...';
                }
                return $plain;
            }

            $seed = abs(crc32(($lesson->id ?? '0') . '_' . ($lesson->slug ?? $smartData['title'])));
            $v = $seed % 5;
            $type = $smartData['type'];
            $chap = $smartData['chapter'];

            if ($type === 'examen_national') {
                $excerpts = [
                    "Sujet officiel d'entraînement au Baccalauréat ({$levelCode}) avec barème et exercices d'analyse, algèbre et probabilités.",
                    "Archive officielle de l'examen national de mathématiques pour {$levelName}, idéale pour réviser en conditions réelles.",
                    "Épreuve complète du Baccalauréat BIOF ({$levelCode}) couvrant les chapitres clés du programme officiel marocain.",
                    "Support PDF de préparation intensive à l'examen national de mathématiques ({$levelName} – {$levelCode}).",
                    "Entraînez-vous sur ce sujet type du Baccalauréat ({$levelCode}) pour maîtriser la rédaction et la gestion du temps."
                ];
            } elseif ($type === 'examen_regional' || $type === 'examen_local') {
                $excerpts = [
                    "Modèle d'examen normalisé de mathématiques pour {$levelName} ({$levelCode}) couvrant l'algèbre et la géométrie.",
                    "Sujet d'évaluation officielle ({$chap}) conçu pour préparer efficacement les épreuves de fin de cycle en {$levelCode}.",
                    "Support PDF d'entraînement aux examens certifiants de {$levelName} conforme au cadre référentiel marocain.",
                    "Révisez l'ensemble des chapitres du semestre grâce à ce modèle d'examen complet pour {$levelName} ({$levelCode}).",
                    "Épreuve type de mathématiques ({$chap}) permettant de consolider vos acquis et réussir le jour de l'examen."
                ];
            } elseif ($type === 'devoir' || $type === 'dm' || $type === 'test_diag') {
                $excerpts = [
                    "Sujet d'évaluation continue ({$chap}) pour tester vos connaissances et préparer vos contrôles en classe de {$levelCode}.",
                    "Modèle de contrôle de mathématiques ({$levelName}) regroupant des exercices progressifs et problèmes de synthèse.",
                    "Préparez vos devoirs surveillés du semestre en {$levelCode} avec ce support PDF conforme au programme BIOF.",
                    "Évaluation formative ({$chap}) permettant de vérifier la maîtrise des théorèmes et méthodes de calcul en {$levelName}.",
                    "Entraînement ciblé aux contrôles continus de mathématiques pour les élèves de {$levelName} ({$levelCode})."
                ];
            } elseif ($type === 'exercices') {
                $excerpts = [
                    "Fiche d'exercices progressifs sur {$chap} pour développer vos réflexes de calcul et de démonstration en {$levelCode}.",
                    "Série d'entraînement complète ({$levelName}) avec applications directes du cours et problèmes d'approfondissement.",
                    "Consolidez la pratique du chapitre {$chap} grâce à cette sélection d'exercices types pour la filière {$levelCode}.",
                    "Support PDF d'exercices ciblés permettant de maîtriser les méthodes de résolution essentielles en {$levelName}.",
                    "Révisez efficacement le module {$chap} en résolvant cette série d'exercices adaptée au programme de {$levelCode}."
                ];
            } else {
                $excerpts = [
                    "Support de cours complet sur {$chap} ({$levelCode}) : définitions, théorèmes fondamentaux et exemples d'application.",
                    "Fiche pédagogique structurée pour maîtriser les notions essentielles et propriétés du chapitre {$chap} en {$levelName}.",
                    "Résumé de cours et méthodes types sur {$chap}, entièrement conforme au programme marocain BIOF de {$levelCode}.",
                    "Document PDF détaillant les démonstrations, formules clés et règles de calcul du chapitre {$chap} ({$levelName}).",
                    "Révisez les bases théoriques et préparez vos contrôles sur l'unité {$chap} grâce à ce cours complet de {$levelCode}."
                ];
            }

            return $excerpts[$v];
        }
    }

    $seo = $seo ?? null;
    $settings = $settings ?? \App\Models\SiteSetting::getSettings();
    $totalLessons = $totalLessons ?? \App\Models\Lesson::cachedTotalCount();
@endphp
@extends('layouts.app')

@section('content')

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    '@id' => url('/') . '#faq',
    'mainEntity' => [
        [
            '@type' => 'Question',
            'name' => "Qu'est-ce que SteinMath et comment fonctionne la plateforme ?",
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "SteinMath est un projet éducatif marocain indépendant et gratuit qui accompagne les élèves du Collège et du Lycée au Maroc (cursus BIOF) grâce à des cours structurés en PDF, des résumés de chapitres, des séries d'exercices et des sujets d'examens."
            ]
        ],
        [
            '@type' => 'Question',
            'name' => 'Quels sont les niveaux scolaires disponibles sur SteinMath ?',
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "Les ressources de mathématiques sur SteinMath couvrent les 7 niveaux de l'enseignement secondaire au Maroc : Collège (1AC, 2AC, 3AC), Tronc Commun, 1ère Année Bac et 2ème Année Bac (Sciences Mathématiques, PC, SVT et Sciences Économiques)."
            ]
        ],
        [
            '@type' => 'Question',
            'name' => 'Comment progresser efficacement en mathématiques au collège et au lycée ?',
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "La progression en mathématiques repose sur la maîtrise des démonstrations de cours suivie d'une pratique régulière à travers la résolution autonome d'exercices variés et de problèmes d'annales."
            ]
        ]
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
@endpush

    {{-- HERO SECTION (Off-white / Modern SaaS Aesthetic) --}}
    <section class="relative pt-12 pb-20 lg:pt-20 lg:pb-28 overflow-hidden">
        {{-- Ambient Soft Glow --}}
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[720px] h-[360px] bg-blue-100/60 rounded-full blur-3xl -z-10 pointer-events-none"></div>
        <div class="absolute top-1/3 right-10 w-[300px] h-[300px] bg-indigo-50/60 rounded-full blur-2xl -z-10 pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto">

                {{-- Pill Badge --}}
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50 border border-blue-200/80 text-blue-700 text-xs font-semibold mb-6 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                    <span>Plateforme Pédagogique Marocaine de Mathématiques</span>
                </div>

                {{-- Main Headline --}}
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight leading-[1.12] mb-6">
                    Maîtrisez les Mathématiques, <span class="bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">du Collège au Baccalauréat</span>
                </h1>

                {{-- Subtitle / Description --}}
                <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto mb-8">
                    {{ $settings->hero_subtitle ?? 'Des cours structurés par chapitre, des résumés méthodologiques et des fiches PDF gratuites à télécharger, 100% conformes au programme marocain BIOF.' }}
                </p>

                {{-- CTAs --}}
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
                    <a href="{{ $settings->hero_cta_link ?? route('niveaux') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl shadow-md shadow-blue-500/20 hover:shadow-lg hover:shadow-blue-500/30 hover:-translate-y-0.5 transition-all">
                        <span>{{ $settings->hero_cta_text ?? 'Explorer les cours' }}</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </a>
                    <a href="#cycles"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-sm rounded-xl border border-slate-200/80 shadow-2xs hover:border-slate-300 transition-all">
                        <span>Parcourir par cycle</span>
                        <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </a>
                </div>

                {{-- Stats Strip (Unified with À Propos & Dynamic Database Count) --}}
                <div class="mt-14 max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200/70 p-6 shadow-sm shadow-slate-900/5 grid grid-cols-2 sm:grid-cols-4 gap-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
                    <div class="text-center pt-2 sm:pt-0">
                        <div class="text-2xl lg:text-3xl font-extrabold text-blue-600">{{ $totalLessons }}+</div>
                        <div class="text-xs font-medium text-slate-600 mt-0.5">Ressources & Supports PDF</div>
                    </div>
                    <div class="text-center pt-2 sm:pt-0">
                        <div class="text-2xl lg:text-3xl font-extrabold text-slate-900">13</div>
                        <div class="text-xs font-medium text-slate-600 mt-0.5">Niveaux & Filières BIOF</div>
                    </div>
                    <div class="text-center pt-2 sm:pt-0">
                        <div class="text-2xl lg:text-3xl font-extrabold text-emerald-700">100%</div>
                        <div class="text-xs font-medium text-slate-600 mt-0.5">Gratuit & Sans Inscription</div>
                    </div>
                    <div class="text-center pt-2 sm:pt-0">
                        <div class="text-2xl lg:text-3xl font-extrabold text-slate-900">24/7</div>
                        <div class="text-xs font-medium text-slate-600 mt-0.5">Accès Libre en Ligne</div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- CYCLES & LEVELS SELECTOR --}}
    <section id="cycles" class="py-16 scroll-mt-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-10">
                <div>
                    <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Programme Officiel</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-1">
                        Accès Rapide par Cycle Scolaire
                    </h2>
                </div>
                <a href="{{ route('niveaux') }}" class="mt-3 md:mt-0 inline-flex items-center gap-1.5 text-sm font-semibold text-blue-700 hover:text-blue-800 group">
                    <span>Voir l'ensemble des 13 niveaux</span>
                    <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            @php
                $cycleMeta = [
                    'Collège' => [
                        'badge' => 'bg-blue-50 text-blue-800 border-blue-200',
                        'icon_bg' => 'bg-blue-50 text-blue-700',
                        'desc' => 'Bases fondamentales du calcul, de l\'algèbre et de la géométrie euclidienne.',
                    ],
                    'Tronc Commun' => [
                        'badge' => 'bg-orange-50 text-orange-800 border-orange-200',
                        'icon_bg' => 'bg-orange-50 text-orange-700',
                        'desc' => 'Transition vers le cycle qualifiant : ensembles de nombres, vecteurs et fonctions.',
                    ],
                    '1ère Bac' => [
                        'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        'icon_bg' => 'bg-emerald-50 text-emerald-700',
                        'desc' => 'Préparation intensive aux examens régionaux : logique, suites, dérivation.',
                    ],
                    '2ème Bac' => [
                        'badge' => 'bg-rose-50 text-rose-800 border-rose-200',
                        'icon_bg' => 'bg-rose-50 text-rose-700',
                        'desc' => 'Année décisive du Baccalauréat National : analyse approfondie, nombres complexes, probabilités.',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($levels as $cycle => $cycleLevels)
                    @php $meta = $cycleMeta[$cycle] ?? $cycleMeta['Collège']; @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-6 shadow-sm hover:shadow-md hover:border-slate-300 transition-all flex flex-col justify-between group">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-11 h-11 rounded-xl {{ $meta['icon_bg'] }} flex items-center justify-center font-bold text-lg">
                                    @if($cycle === 'Collège') 📐
                                    @elseif($cycle === 'Tronc Commun') ⚙️
                                    @elseif($cycle === '1ère Bac') 📊
                                    @else 🎓 @endif
                                </div>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border {{ $meta['badge'] }}">
                                    {{ count($cycleLevels) }} Niveaux
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-slate-900 group-hover:text-blue-600 transition-colors">
                                {{ $cycle }}
                            </h3>
                            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                                {{ $meta['desc'] }}
                            </p>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100">
                            {{-- Contrast Fixed: text-slate-600 instead of text-slate-400 (WCAG AA/AAA Compliant) --}}
                            <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider block mb-2">Filières</span>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($cycleLevels as $level)
                                    <a href="{{ route('lessons.level', $level->slug) }}"
                                       class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-800 transition-all"
                                       title="{{ $level->name }}">
                                        {{ $level->code }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- LATEST LESSONS SECTION --}}
    @if($latestLessons->isNotEmpty())
    <section class="py-16 bg-white border-y border-slate-200/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10">
                <div>
                    <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Mises à Jour</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-1">
                        Derniers Cours Ajoutés
                    </h2>
                </div>
                <a href="{{ route('niveaux') }}" class="mt-3 sm:mt-0 inline-flex items-center gap-1.5 text-sm font-semibold text-blue-700 hover:text-blue-800 group">
                    <span>Explorer toute la bibliothèque</span>
                    <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($latestLessons as $lesson)
                    @php
                        $lName = $lesson->level->name ?? 'Secondaire';
                        $lCode = $lesson->level->code ?? 'MATH';
                        $homeSmart = steinmath_clean_Data($lesson->title, $lesson->chapter, $lName, $lCode);
                        $homeExcerpt = steinmath_card_excerpt($lesson, $homeSmart, $lName, $lCode);
                    @endphp
                    <a href="{{ route('lessons.show', $lesson->slug) }}"
                       class="group bg-[#F8FAFC] hover:bg-white rounded-2xl border border-slate-200/70 p-5 shadow-2xs hover:shadow-md hover:border-blue-200 transition-all flex flex-col justify-between">
                        <div>
                            {{-- Header tags --}}
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-blue-100 text-blue-800">
                                    {{ $lCode }}
                                </span>
                                <div class="flex items-center gap-1">
                                    @if($lesson->hasPdf())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">PDF</span>
                                    @endif
                                    @if($lesson->hasImage())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800">Image</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Chapter (Contrast Fixed: text-slate-600) --}}
                            <div class="text-xs font-semibold text-slate-600 mb-1 truncate">
                                {{ $homeSmart['chapter'] }}
                            </div>

                            {{-- Title --}}
                            <h3 class="text-base font-bold text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-2 leading-snug">
                                {{ $homeSmart['title'] }}
                            </h3>

                            <p class="text-xs text-slate-600 mt-2 line-clamp-2 leading-relaxed">
                                {{ $homeExcerpt }}
                            </p>
                        </div>

                        {{-- Footer meta (Contrast Fixed: text-slate-600) --}}
                        <div class="mt-5 pt-3 border-t border-slate-200/60 flex items-center justify-between text-[11px] text-slate-600">
                            <span>{{ optional($lesson->created_at)->format('d/m/Y') ?? 'Récemment' }}</span>
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                {{ number_format($lesson->views_count ?? 0) }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- POURQUOI STEINMATH ? (High-Contrast Clean Cards) --}}
    <section class="py-16 bg-white border-t border-slate-200/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Avantages Pédagogiques</span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-1">
                    Pourquoi Choisir SteinMath ?
                </h2>
                <p class="text-sm text-slate-600 mt-2">
                    Une approche rigoureuse pour exceller aux contrôles continus et aux examens nationaux.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Feature 1 --}}
                <div class="bg-[#F8FAFC] p-7 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-md hover:-translate-y-1 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mb-5 shadow-2xs">
                        📚
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">
                        Cours Structurés & Complets
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Des fiches synthétiques organisées par chapitre avec définitions, propriétés fondamentales et méthodes types de résolution.
                    </p>
                </div>

                {{-- Feature 2 --}}
                <div class="bg-[#F8FAFC] p-7 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-md hover:-translate-y-1 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl mb-5 shadow-2xs">
                        ✍️
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">
                        Séries d'Exercices & Devoirs
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Des séries d'exercices progressifs, modèles de devoirs surveillés et sujets d'examens pour s'entraîner régulièrement toute l'année.
                    </p>
                </div>

                {{-- Feature 3 --}}
                <div class="bg-[#F8FAFC] p-7 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-md hover:-translate-y-1 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl mb-5 shadow-2xs">
                        📄
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">
                        PDF Téléchargeables 100% Gratuits
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Emportez vos cours partout : imprimez vos fiches et révisez hors ligne sans aucune restriction ni inscription obligatoire.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Section Interactive Pro : Tabs + FAQ Accordion (100% WAI-ARIA & Agentic Navigation Compliant) --}}
    <section class="sm-faq-section" aria-labelledby="sm-faq-heading">
        <style>
            .sm-faq-section {
                background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
                padding: 3.5rem 1rem;
                border-top: 1px solid #e2e8f0;
                font-family: inherit;
            }
            .sm-faq-container {
                max-width: 900px;
                margin: 0 auto;
            }
            .sm-faq-header {
                text-align: center;
                margin-bottom: 2rem;
            }
            .sm-faq-badge {
                display: inline-flex;
                align-items: center;
                gap: 0.4rem;
                background: #eff6ff;
                color: #1d4ed8;
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                padding: 0.35rem 0.85rem;
                border-radius: 9999px;
                border: 1px solid #bfdbfe;
                margin-bottom: 0.75rem;
            }
            .sm-faq-main-title {
                font-size: 1.65rem;
                font-weight: 800;
                color: #0f172a;
                margin: 0 0 0.5rem 0;
            }
            .sm-faq-subtitle {
                font-size: 0.9rem;
                color: #475569;
                margin: 0;
            }
            /* Tabs Bar */
            .sm-tabs-nav {
                display: flex;
                justify-content: center;
                gap: 0.5rem;
                background: #e2e8f0;
                padding: 0.35rem;
                border-radius: 0.85rem;
                max-width: 540px;
                margin: 0 auto 1.75rem auto;
            }
            .sm-tab-btn {
                flex: 1;
                padding: 0.6rem 1rem;
                font-size: 0.82rem;
                font-weight: 700;
                color: #334155;
                background: transparent;
                border: none;
                border-radius: 0.65rem;
                cursor: pointer;
                transition: all 0.2s ease;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.4rem;
            }
            .sm-tab-btn:hover {
                color: #0f172a;
            }
            .sm-tab-btn.active {
                background: #ffffff;
                color: #1d4ed8;
                box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
            }
            /* Card Box */
            .sm-card-panel {
                background: #ffffff;
                border-radius: 1rem;
                border: 1px solid #e2e8f0;
                box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.05);
                padding: 1.75rem;
                margin-bottom: 1rem;
                transition: all 0.25s ease;
            }
            .sm-tab-pane {
                display: none;
            }
            .sm-tab-pane.active {
                display: block;
                animation: smFadeIn 0.25s ease;
            }
            @keyframes smFadeIn {
                from { opacity: 0; transform: translateY(4px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .sm-question-h2 {
                font-size: 1.15rem;
                font-weight: 700;
                color: #0f172a;
                margin: 0 0 0.75rem 0;
                display: flex;
                align-items: center;
                gap: 0.6rem;
            }
            .sm-icon-box {
                width: 32px;
                height: 32px;
                border-radius: 8px;
                background: #eff6ff;
                color: #1d4ed8;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                font-weight: 800;
                font-size: 0.9rem;
            }
            .sm-lead-p {
                font-size: 0.9rem;
                color: #334155;
                line-height: 1.65;
                margin: 0 0 1.25rem 0;
            }
            /* Feature Grid List */
            .sm-feature-list {
                list-style: none;
                padding: 0;
                margin: 0;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 0.85rem;
            }
            .sm-feature-list li {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 0.75rem;
                padding: 0.9rem 1rem;
                font-size: 0.83rem;
                color: #334155;
                line-height: 1.5;
            }
            .sm-feature-list li strong {
                display: block;
                color: #0f172a;
                font-size: 0.88rem;
                margin-bottom: 0.25rem;
            }
            /* Modern Table */
            .sm-table-wrap {
                overflow-x: auto;
                border: 1px solid #e2e8f0;
                border-radius: 0.75rem;
            }
            .sm-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.84rem;
                text-align: left;
            }
            .sm-table th {
                background: #f8fafc;
                color: #1e293b;
                font-weight: 700;
                padding: 0.75rem 1rem;
                border-bottom: 1px solid #e2e8f0;
            }
            .sm-table td {
                padding: 0.75rem 1rem;
                color: #334155;
                border-bottom: 1px solid #f1f5f9;
            }
            .sm-table tr:last-child td {
                border-bottom: none;
            }
            .sm-level-badge {
                display: inline-block;
                padding: 0.2rem 0.6rem;
                background: #eff6ff;
                color: #1d4ed8;
                font-weight: 700;
                font-size: 0.75rem;
                border-radius: 0.4rem;
            }
            /* Quote Box */
            .sm-quote {
                margin: 1rem 0 0 0;
                padding: 1rem 1.25rem;
                background: #f8fafc;
                border-left: 4px solid #2563eb;
                border-radius: 0 0.75rem 0.75rem 0;
                font-style: italic;
                font-size: 0.85rem;
                color: #334155;
            }
            .sm-quote-footer {
                margin-top: 0.5rem;
                font-style: normal;
                font-weight: 600;
                font-size: 0.78rem;
                color: #475569;
            }
            .sm-quote-footer a {
                color: #1d4ed8;
                text-decoration: underline;
            }
        </style>

        <div class="sm-faq-container">
            {{-- Section Header --}}
            <div class="sm-faq-header">
                <span class="sm-faq-badge">∑ Guide & Questions Fréquentes</span>
                <h2 id="sm-faq-heading" class="sm-faq-main-title">Tout savoir sur la plateforme SteinMath</h2>
                <p class="sm-faq-subtitle">Ressources mathématiques gratuites du Collège au Baccalauréat (BIOF)</p>
            </div>

            {{-- Interactive Tabs Navigation (Proper ARIA role="tablist" -> role="tab" structure) --}}
            <div class="sm-tabs-nav" role="tablist" aria-label="Rubriques d'informations sur SteinMath">
                <button type="button"
                        id="btn-sm-tab-1"
                        role="tab"
                        aria-selected="true"
                        aria-controls="sm-tab-1"
                        tabindex="0"
                        class="sm-tab-btn active"
                        onclick="switchSmTab(event, 'sm-tab-1')">
                    <span>📚 Présentation</span>
                </button>
                <button type="button"
                        id="btn-sm-tab-2"
                        role="tab"
                        aria-selected="false"
                        aria-controls="sm-tab-2"
                        tabindex="-1"
                        class="sm-tab-btn"
                        onclick="switchSmTab(event, 'sm-tab-2')">
                    <span>🎓 Niveaux & Cycles</span>
                </button>
                <button type="button"
                        id="btn-sm-tab-3"
                        role="tab"
                        aria-selected="false"
                        aria-controls="sm-tab-3"
                        tabindex="-1"
                        class="sm-tab-btn"
                        onclick="switchSmTab(event, 'sm-tab-3')">
                    <span>💡 Méthodologie</span>
                </button>
            </div>

            {{-- Tab 1: Question 1 + Answer-First + Grid List --}}
            <div id="sm-tab-1" class="sm-tab-pane active" role="tabpanel" aria-labelledby="btn-sm-tab-1">
                <div class="sm-card-panel">
                    <h3 class="sm-question-h2">
                        <span class="sm-icon-box" aria-hidden="true">?</span>
                        Qu'est-ce que SteinMath et comment fonctionne la plateforme ?
                    </h3>
                    <p class="sm-lead-p">
                        <strong>SteinMath est une plateforme éducative indépendante et gratuite</strong> qui aide les élèves du Collège et du Lycée au Maroc (cursus Biof) à réviser les mathématiques grâce à des supports pédagogiques simplifiés et accessibles en ligne.
                    </p>
                    <ul class="sm-feature-list">
                        <li>
                            <strong>📄 Cours et résumés PDF</strong>
                            Fiches de révision structurées pour assimiler rapidement les théorèmes, définitions et formules.
                        </li>
                        <li>
                            <strong>✍️ Séries d'exercices PDF</strong>
                            Exercices d'application progressifs et problèmes d'entraînement pour préparer les devoirs surveillés.
                        </li>
                        <li>
                            <strong>🏆 Sujets d'examens</strong>
                            Annales et sujets d'évaluation locaux, régionaux et nationaux pour s'entraîner en conditions réelles.
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Tab 2: Question 2 + Answer-First + Table --}}
            <div id="sm-tab-2" class="sm-tab-pane" role="tabpanel" aria-labelledby="btn-sm-tab-2" hidden>
                <div class="sm-card-panel">
                    <h3 class="sm-question-h2">
                        <span class="sm-icon-box" aria-hidden="true">🎓</span>
                        Quels sont les niveaux scolaires disponibles sur SteinMath ?
                    </h3>
                    <p class="sm-lead-p">
                        Les ressources de mathématiques sur SteinMath couvrent les 13 filières et niveaux de l'enseignement secondaire (Collège et Lycée), permettant à chaque élève d'accéder directement aux chapitres de sa filière :
                    </p>
                    <div class="sm-table-wrap">
                        <table class="sm-table">
                            <thead>
                                <tr>
                                    <th scope="col">Cycle d'Études</th>
                                    <th scope="col">Niveaux & Filières (BIOF)</th>
                                    <th scope="col">Supports Proposés</th>
                                    <th scope="col">Objectif Pédagogique</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="sm-level-badge">Collège</span></td>
                                    <td>1AC, 2AC, 3AC (3ème Année Collège)</td>
                                    <td>Cours, Exercices & Modèles de devoirs</td>
                                    <td>Maîtrise des bases du calcul et de la géométrie</td>
                                </tr>
                                <tr>
                                    <td><span class="sm-level-badge">Tronc Commun & 1ère Bac</span></td>
                                    <td>Sciences, Lettres, Sciences Mathématiques, Exp. & Éco</td>
                                    <td>Fiches résumées & Séries d'exercices PDF</td>
                                    <td>Analyse fonctionnelle, logique et algèbre</td>
                                </tr>
                                <tr>
                                    <td><span class="sm-level-badge">2ème Année Bac</span></td>
                                    <td>Sciences Math (A/B), PC, SVT, Sciences Économiques</td>
                                    <td>Cours complets, Problèmes & Annales</td>
                                    <td>Préparation intensive au Baccalauréat</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Tab 3: Question 3 + Answer-First + Citation --}}
            <div id="sm-tab-3" class="sm-tab-pane" role="tabpanel" aria-labelledby="btn-sm-tab-3" hidden>
                <div class="sm-card-panel">
                    <h3 class="sm-question-h2">
                        <span class="sm-icon-box" aria-hidden="true">💡</span>
                        Comment progresser efficacement en mathématiques au collège et au lycée ?
                    </h3>
                    <p class="sm-lead-p">
                        La progression en mathématiques repose sur la maîtrise des démonstrations de cours suivie d'une pratique régulière à travers la résolution autonome d'exercices variés et de problèmes d'annales.
                    </p>
                    <blockquote cite="https://fr.wikipedia.org/wiki/Math%C3%A9matiques" class="sm-quote">
                        « La nature est un livre écrit en langage mathématique, et sans la maîtrise de ses symboles et de sa logique, il est impossible d'en comprendre pleinement les lois. »
                        <footer class="sm-quote-footer">
                            — Galilée (Mathématicien et Physicien), cité sur <a href="https://fr.wikipedia.org/wiki/Math%C3%A9matiques" target="_blank" rel="noopener noreferrer">l'Encyclopédie Wikipédia (Histoire des Mathématiques)</a>
                        </footer>
                    </blockquote>
                </div>
            </div>
        </div>

        <script>
            function switchSmTab(evt, tabId) {
                var panes = document.querySelectorAll('.sm-tab-pane');
                panes.forEach(function(pane) {
                    pane.classList.remove('active');
                    pane.setAttribute('hidden', 'hidden');
                });
                var btns = document.querySelectorAll('.sm-tab-btn');
                btns.forEach(function(btn) {
                    btn.classList.remove('active');
                    btn.setAttribute('aria-selected', 'false');
                    btn.setAttribute('tabindex', '-1');
                });
                var activePane = document.getElementById(tabId);
                activePane.classList.add('active');
                activePane.removeAttribute('hidden');

                var activeBtn = evt.currentTarget;
                activeBtn.classList.add('active');
                activeBtn.setAttribute('aria-selected', 'true');
                activeBtn.setAttribute('tabindex', '0');
            }
        </script>
    </section>
@endsection