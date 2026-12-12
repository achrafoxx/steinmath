@php
    // =========================================================================
    // SMART FORMATTER ENGINE POUR LES LISTES DE NIVEAUX & CARTES EXTERNES
    // =========================================================================
    if (!function_exists('steinmath_clean_Data')) {
        function steinmath_clean_Data($rawTitle, $rawChapter, $levelName = '', $levelCode = '') {
            $t = trim((string) ($rawTitle ?? ''));
            $c = trim((string) ($rawChapter ?? ''));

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

            // CAS 1 : Examens Nationaux codés (ex: 62-SE2023N, 01-SX2022R, 32-SM2021N, SX2020N-cor)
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
            }
            // CAS 2 : Examens Nationaux Blancs
            elseif (preg_match('/(examen.*blanc|examan.*blanc)/i', $t)) {
                $docType = 'examen_national';
                $num = '';
                if (preg_match('/0?(\d+)/', $t, $nm)) { $num = ' N°' . $nm[1]; }
                $formattedTitle = "Examen National Blanc de Maths{$num} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Examen Blanc{$num}";
            }
            // CAS 3 : Examens Régionaux (ER-1 .. ER-6)
            elseif (preg_match('/^ER[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'examen_regional';
                $num = $m[1];
                $formattedTitle = "Examen Régional de Mathématiques (Modèle {$num}) – {$levelName} PDF";
                $formattedChapter = "Examen Régional – Modèle {$num}";
            }
            // CAS 4 : Examens Locaux (EL-1 .. EL-6)
            elseif (preg_match('/^EL[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'examen_local';
                $num = $m[1];
                $formattedTitle = "Examen Local de Mathématiques (Modèle {$num}) – {$levelName} PDF";
                $formattedChapter = "Examen Local – Modèle {$num}";
            }
            // CAS 5 : Devoirs Libres / Devoirs Maison (DM-1, D.L-N01, devoirs-libre-1)
            elseif (preg_match('/^(?:DM[\s\-_]*0?(\d+)|D\.?L[\s\-_]*N?0?(\d+)|devoirs?[\s\-_]*libres?[\s\-_]*0?(\d+)|correction[\s\-_]*dl0?(\d+))/i', $t, $m)) {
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
            }
            // CAS 6 : Devoirs Surveillés / Contrôles (DS-1, 1D-1BSX, D.S-N-01, DEV04, contole01s1)
            elseif (preg_match('/^(?:DS[\s\-_]*0?(\d+)|(\d+)D(?:S)?[\s\-_]|D\.?S[\s\-_]*N?[\s\-_]*0?(\d+)|dev(?:oir)?[\s\-_]*N?0?(\d+)|cont(?:r)?ole[\s\-_]*0?(\d+)|corrigee?[\s\-_]*D\.?s0?(\d+))/i', $t, $m)) {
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
            }
            // CAS 7 : Séries d'exercices numérotées (serie-01, Serie 5, serie-10-2)
            elseif (preg_match('/^serie[\s\-_]*N?[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'exercices';
                $num = $m[1];
                $mod = '';
                if (preg_match('/^serie[\s\-_]*\d+[\s\-_]+(\d+)$/i', $t, $mm)) {
                    $mod = ' (Série ' . $mm[1] . ')';
                }
                $formattedTitle = "Série d'Exercices de Mathématiques N°{$num}{$mod} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Série d'Exercices N°{$num}";
            }
            // CAS 8 : Tests Diagnostiques
            elseif (preg_match('/test[\s\-_]*diagnostique/i', $t)) {
                $docType = 'test_diag';
                $formattedTitle = "Test Diagnostique de Mathématiques – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Test Diagnostique";
            }
            // CAS 9 : Cours et Exercices thématiques
            else {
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

            // Nettoyage du chapitre pour les badges et les filtres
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
                'topic' => 'general',
                'is_corrige' => $isCorrige,
            ];
        }
    }

    if (!function_exists('steinmath_word_truncate')) {
        function steinmath_word_truncate(?string $text, int $maxLength = 155, string $suffix = '...'): string {
            $clean = preg_replace('/\s+/u', ' ', trim(strip_tags((string) $text)));
            if ($clean === '' || mb_strlen($clean) <= $maxLength) {
                return $clean;
            }
            $limit = max(20, $maxLength - mb_strlen($suffix));
            $slice = mb_substr($clean, 0, $limit + 1);
            $lastSpace = mb_strrpos($slice, ' ');
            if ($lastSpace !== false && $lastSpace >= (int) ($limit * 0.6)) {
                $slice = mb_substr($slice, 0, $lastSpace);
            } else {
                $slice = mb_substr($clean, 0, $limit);
            }
            return rtrim($slice, " \t\n\r\0\x0B,;:.-–") . $suffix;
        }
    }

    if (!function_exists('steinmath_card_excerpt')) {
        function steinmath_card_excerpt($lesson, $smartData, $levelName, $levelCode) {
            if (!empty($lesson->description) && !preg_match('/^Consultez le cours\/document/i', trim(strip_tags($lesson->description)))) {
                $plain = preg_replace('/\s+/u', ' ', trim(strip_tags($lesson->description)));
                $plain = preg_replace('/^Présentation du chapitre\s*:\s*/iu', '', $plain);
                return steinmath_word_truncate($plain, 160);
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

    // =========================================================================
    // CALIBRAGE EXACT META TITLE (40-60 chars) & META DESCRIPTION (140-160 chars)
    // =========================================================================
    $optTitle = 'Maths ' . $level->name . ' (' . $level->code . ') : Cours & Exercices PDF';
    if (mb_strlen($optTitle) > 58) {
        $optTitle = 'Cours & Exercices Maths ' . $level->code . ' (' . $level->cycle . ') PDF | SteinMath';
    }
    if (mb_strlen($optTitle) > 58) {
        $optTitle = 'Cours et Exercices Maths ' . $level->code . ' PDF — SteinMath Maroc';
    }

    $optDesc = 'Cours, résumés et séries d\'exercices de maths ' . $level->name . ' (' . $level->code . ') en PDF. Révisez les chapitres, devoirs surveillés et examens du programme marocain sur SteinMath.';
    if (mb_strlen($optDesc) > 158) {
        $optDesc = steinmath_word_truncate($optDesc, 155);
    } elseif (mb_strlen($optDesc) < 140) {
        $optDesc = 'Téléchargez les cours, résumés de chapitres et séries d\'exercices de maths ' . $level->name . ' (' . $level->code . ') en PDF conformes au programme marocain BIOF sur SteinMath.';
        if (mb_strlen($optDesc) > 158) {
            $optDesc = steinmath_word_truncate($optDesc, 155);
        }
    }

    $seo = new \App\Models\PageSeo([
        'meta_title' => $optTitle,
        'meta_description' => $optDesc,
        'meta_keywords' => 'cours ' . $level->code . ' maths pdf, serie exercices ' . $level->code . ', programme maths ' . $level->name . ', devoirs maths ' . $level->code . ', examens ' . $level->code . ', steinmath',
    ]);
    $settings = \App\Models\SiteSetting::getSettings();
    $canonicalUrl = $canonicalUrl ?? route('lessons.level', $level->slug);
@endphp
@extends('layouts.app')

@section('content')

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Accueil',
            'item' => route('home'),
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Niveaux',
            'item' => route('niveaux'),
        ],
        [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $level->name . ' (' . $level->code . ')',
            'item' => route('lessons.level', $level->slug),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
@endpush

    {{-- Clean Level Header --}}
    <div class="bg-white border-b border-slate-200/70 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Breadcrumb Navigation --}}
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-4" aria-label="Fil d'Ariane">
                <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Accueil</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <a href="{{ route('niveaux') }}" class="hover:text-blue-600 transition-colors">Niveaux</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-slate-800 font-semibold">{{ $level->code }}</span>
            </nav>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200/80">
                            {{ $level->code }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200/60">
                            {{ $level->cycle }}
                        </span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        {{ $level->name }}
                    </h1>
                </div>

                {{-- Counter Badge --}}
                <div class="flex items-center gap-2.5 bg-slate-50 border border-slate-200/80 px-4 py-3 rounded-2xl flex-shrink-0">
                    <span class="text-2xl font-black text-blue-600">{{ $lessons->total() }}</span>
                    <span class="text-xs font-medium text-slate-500 leading-tight">
                        cours & chapitres<br>disponibles
                    </span>
                </div>
            </div>

        </div>
    </div>

    {{-- Filter Bar & Content Area --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        {{-- H2 Heading for SEO Hierarchy (Fixes Missing H2 Issue) --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
            <h2 class="text-lg sm:text-xl font-bold text-slate-900">
                Programme de Mathématiques {{ $level->name }} ({{ $level->code }}) : Cours, Exercices & Devoirs PDF
            </h2>
            <span class="text-xs font-semibold text-slate-500">
                Filière Internationale (BIOF)
            </span>
        </div>

        {{-- Interactive Filter & Search Controls --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm mb-8 space-y-4">
            {{-- Top Chapter Filter Pills --}}
            @php
                $displayChapterFilters = $chapterFilters ?? collect($chapters ?? [])->map(function ($ch) use ($level) {
                    return [
                        'raw' => $ch,
                        'label' => steinmath_clean_Data($ch, $ch, $level->name, $level->code)['chapter'],
                        'badge' => null,
                    ];
                })->all();
            @endphp
            @if(!empty($displayChapterFilters))
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                    <span class="font-bold text-slate-400 mr-1 flex-shrink-0">Chapitres :</span>
                    <a href="{{ request('q') ? route('lessons.level', ['slug' => $level->slug, 'q' => request('q')]) : route('lessons.level', $level->slug) }}"
                       @if(request('q')) rel="nofollow" @endif
                       class="px-3 py-1.5 rounded-xl font-semibold transition-all flex-shrink-0 {{ !request('chapitre') ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                        Tous les chapitres
                    </a>
                    @foreach($displayChapterFilters as $filterItem)
                        @php
                            $rawChapterVal = $filterItem['raw'];
                            $pillLabel = $filterItem['label'];
                            $pillBadge = $filterItem['badge'] ?? null;
                            $isActiveChap = request('chapitre') === $rawChapterVal;
                            $filterParams = array_filter([
                                'slug' => $level->slug,
                                'chapitre' => $rawChapterVal,
                                'q' => request('q'),
                            ], fn ($v) => $v !== null && $v !== '');
                        @endphp
                        <a href="{{ route('lessons.level', $filterParams) }}"
                           rel="nofollow"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-semibold transition-all flex-shrink-0 {{ $isActiveChap ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                            @if($pillBadge)
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide {{ $isActiveChap ? 'bg-white/20 text-white' : ($pillBadge === 'Exercices' ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-100 text-blue-700') }}">
                                    {{ $pillBadge }}
                                </span>
                            @endif
                            <span>{{ $pillLabel }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Keyword Search Form --}}
            <form method="GET" action="{{ route('lessons.level', $level->slug) }}" class="flex flex-col sm:flex-row gap-3">
                <input type="hidden" name="chapitre" value="{{ request('chapitre') }}">

                <div class="flex-1 relative">
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Filtrer par mot-clé (ex: Limites, Suites, Dérivée...)"
                           class="w-full pl-10 pr-4 py-2.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:border-blue-400 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-2xs transition-all">
                        Rechercher
                    </button>
                    @if(request('q') || request('chapitre'))
                        <a href="{{ route('lessons.level', $level->slug) }}"
                           class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                            Réinitialiser
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Lessons Grid --}}
        @if($lessons->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center max-w-lg mx-auto shadow-sm">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 text-2xl flex items-center justify-center mx-auto mb-4">
                    🔍
                </div>
                <h2 class="text-base font-bold text-slate-900 mb-1">Aucun cours trouvé</h2>
                <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                    Aucun cours ne correspond à vos critères de recherche dans ce niveau. Essayez d'élargir votre recherche.
                </p>
                <a href="{{ route('lessons.level', $level->slug) }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-2xs transition-all">
                    <span>Afficher tous les cours de {{ $level->code }}</span>
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($lessons as $lesson)
                    @php
                        $cardSmart = steinmath_clean_Data($lesson->title, $lesson->chapter, $level->name, $level->code);
                        $cardExcerpt = steinmath_card_excerpt($lesson, $cardSmart, $level->name, $level->code);
                    @endphp
                    <a href="{{ route('lessons.show', $lesson->slug) }}"
                       class="group bg-white rounded-2xl border border-slate-200/70 p-5 shadow-2xs hover:shadow-md hover:border-blue-300 transition-all flex flex-col justify-between">
                        <div>
                            {{-- Chapter & Format Badges --}}
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 truncate max-w-[180px]">
                                    {{ $cardSmart['chapter'] }}
                                </span>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if($lesson->hasPdf())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">PDF</span>
                                    @endif
                                    @if($lesson->hasImage())
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700">Image</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Title --}}
                            <h3 class="text-sm font-bold text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-2 leading-snug">
                                {{ $cardSmart['title'] }}
                            </h3>

                            <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
                                {{ $cardExcerpt }}
                            </p>
                        </div>

                        {{-- Footer Metadata --}}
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
                    {{ $lessons->links() }}
                </div>
            @endif
        @endif

    </div>

@endsection