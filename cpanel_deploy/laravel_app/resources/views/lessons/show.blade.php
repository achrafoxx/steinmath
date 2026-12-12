@php
    // =========================================================================
    // 1. WORD-BOUNDARY TRUNCATION & SMART TITLE / CHAPTER ENGINE
    // =========================================================================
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

    if (!function_exists('steinmath_clean_Data')) {
        function steinmath_clean_Data($rawTitle, $rawChapter, $levelName = '', $levelCode = '', $rawSlug = '') {
            $t = trim((string) ($rawTitle ?? ''));
            $c = trim((string) ($rawChapter ?? ''));

            $cleanStr = function($str) {
                $s = preg_replace('/(www\.steinmaths?\.com_?|_?steinma+ths?|_?-?copie)/iu', '', (string) $str);
                $s = str_replace(['_', '.'], [' ', ' '], $s);
                $typos = [
                    '/\bles\s+suite\s+numeriques?\b/iu' => 'Les suites numériques',
                    '/\bsuites?\s+numeriques?\b/iu' => 'Suites numériques',
                    '/\bintgrale\b/iu' => 'Intégrale',
                    '/\bntion\b/iu' => 'Notion',
                    '/\bcacul\b/iu' => 'Calcul',
                    '/\bvecteures\b/iu' => 'Vecteurs',
                    '/\bexercies\b/iu' => 'Exercices',
                    '/\bexaman\b/iu' => 'Examen',
                    '/\bcontole\b/iu' => 'Contrôle',
                    '/\blogarithmiqes\b/iu' => 'Logarithmes',
                    '/\bintroducton\b/iu' => 'Introduction',
                    '/\bgeneralites?\b/iu' => 'Généralités',
                    '/\bprobabilites?\b/iu' => 'Probabilités',
                    '/\bderivation\b/iu' => 'Dérivation',
                    '/\bcontinuite\b/iu' => 'Continuité',
                    '/\bgeometrie\b/iu' => 'Géométrie',
                    '/\bsymetrie\b/iu' => 'Symétrie',
                    '/\btheoreme\b/iu' => 'Théorème',
                    '/\bequations?\b/iu' => 'Équations',
                    '/\binequations?\b/iu' => 'Inéquations',
                    '/Ordre-et-operationsOrdre-et-operations/iu' => 'Ordre et opérations',
                ];
                foreach ($typos as $pattern => $replacement) {
                    $s = preg_replace($pattern, $replacement, $s);
                }
                $s = preg_replace('/\s+\d{2,5}$/', '', $s);
                return trim(preg_replace('/\s+/u', ' ', str_replace('-', ' ', $s)));
            };

            $docType = 'cours';
            $isCorrige = (bool) preg_match('/(\bcor\b|corrig|correction)/iu', $t . ' ' . $rawSlug);
            $formattedTitle = $t;
            $formattedChapter = $c;

            // CAS 1 : Examens Nationaux codés
            if (preg_match('/(?:^\d+[\s\-_]+)?(SM|SX|SE|PC|SVT|ECO)[\.\s\-_]*(\d{4})\s*(N\d?|R)/i', $t, $m)) {
                $docType = 'examen_national';
                $branchCode = strtoupper($m[1]);
                $year = $m[2];
                $sessionRaw = strtoupper($m[3]);
                $sessionName = (strpos($sessionRaw, 'N') === 0) ? 'Session Normale' : 'Session Rattrapage';
                if ($branchCode === 'SM') {
                    $branchLabel = '2 Bac Sciences Mathématiques';
                } elseif (in_array($branchCode, ['SX', 'PC', 'SVT'])) {
                    $branchLabel = '2 Bac PC / SVT (Sciences Expérimentales)';
                } elseif (in_array($branchCode, ['SE', 'ECO'])) {
                    $branchLabel = '2 Bac Sciences Économiques';
                } else {
                    $branchLabel = $levelName ?: $levelCode;
                }
                $prefix = $isCorrige ? 'Corrigé Examen National Maths ' : 'Examen National Maths ';
                $formattedTitle = "{$prefix}{$year} ({$sessionName}) – {$branchLabel} (BIOF) PDF";
                $formattedChapter = "Examen National {$year} ({$sessionName})";
            }
            // CAS 2 : Examens Nationaux Blancs
            elseif (preg_match('/(examen.*blanc|examan.*blanc)/i', $t)) {
                $docType = 'examen_national';
                $num = '';
                if (preg_match('/0?(\d+)/', $t, $nm)) { $num = ' N°' . $nm[1]; }
                $prefix = $isCorrige ? 'Corrigé Examen National Blanc de Mathématiques' : 'Examen National Blanc de Mathématiques';
                $formattedTitle = "{$prefix}{$num} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Préparation Examen National Blanc{$num}";
            }
            // CAS 3 : Examens Régionaux (ER-1 .. ER-6)
            elseif (preg_match('/^ER[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'examen_regional';
                $num = $m[1];
                $prefix = $isCorrige ? 'Corrigé Examen Régional de Mathématiques' : 'Examen Régional de Mathématiques';
                $formattedTitle = "{$prefix} (Modèle {$num}) – {$levelName} PDF";
                $formattedChapter = "Examen Régional – Modèle {$num}";
            }
            // CAS 4 : Examens Locaux (EL-1 .. EL-6)
            elseif (preg_match('/^EL[\s\-_]*0?(\d+)/i', $t, $m)) {
                $docType = 'examen_local';
                $num = $m[1];
                $prefix = $isCorrige ? 'Corrigé Examen Local de Mathématiques' : 'Examen Local de Mathématiques';
                $formattedTitle = "{$prefix} (Modèle {$num}) – {$levelName} PDF";
                $formattedChapter = "Examen Local – Modèle {$num}";
            }
            // CAS 5 : Devoirs Libres / Devoirs Maison
            elseif (preg_match('/^(?:DM[\s\-_]*0?(\d+)|D\.?L[\s\-_]*N?0?(\d+)|devoirs?[\s\-_]*libres?[\s\-_]*0?(\d+)|correction[\s\-_]*dl0?(\d+))/i', $t, $m)) {
                $docType = 'dm';
                $num = !empty($m[1]) ? $m[1] : (!empty($m[2]) ? $m[2] : (!empty($m[3]) ? $m[3] : (!empty($m[4]) ? $m[4] : '1')));
                $mod = '';
                if (preg_match('/modele[\s\-_]*0?(\d+)/i', $t, $mm)) {
                    $mod = ' (Modèle ' . $mm[1] . ')';
                } elseif (preg_match('/^(?:DM)[\s\-_]*\d+[\s\-_]+(\d+)$/i', $t, $mm)) {
                    $mod = ' (Modèle ' . $mm[1] . ')';
                }
                $prefix = $isCorrige ? "Corrigé Devoir Libre (DM) N°{$num}" : "Devoir Libre (DM) de Mathématiques N°{$num}";
                $formattedTitle = "{$prefix}{$mod} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Devoir Libre (DM) N°{$num}{$mod}";
            }
            // CAS 6 : Devoirs Surveillés / Contrôles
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
                    $sem = ' Semestre ' . $sm[1];
                }
                $prefix = $isCorrige ? "Corrigé Devoir Surveillé N°{$num}{$sem}" : "Devoir Surveillé N°{$num}{$sem} Maths";
                $formattedTitle = "{$prefix}{$mod} – {$levelName} ({$levelCode}) PDF";
                $formattedChapter = "Devoir Surveillé N°{$num}{$sem}{$mod}";
            }
            // CAS 7 : Séries d'exercices numérotées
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
                $formattedChapter = "Évaluation & Test Diagnostique";
            }
            // CAS 9 : Cours et Exercices thématiques
            else {
                if (preg_match('/(exercice|exo|serie|s[eé]rie)/iu', $t . ' ' . $c)) {
                    $docType = 'exercices';
                } else {
                    $docType = 'cours';
                }
                if (preg_match('/(steinmath|--|^\d{1,2}[\.\-_])/i', $t)) {
                    $cleaned = $cleanStr($t);
                    $cleaned = preg_replace('/^\d+\s+/', '', $cleaned);
                    $cleaned = ucfirst($cleaned);
                    if ($docType === 'exercices' && !preg_match('/exercice/i', $cleaned)) {
                        $formattedTitle = "Série d'exercices : {$cleaned} – {$levelName} ({$levelCode}) PDF";
                    } elseif ($docType === 'cours' && !preg_match('/cours/i', $cleaned)) {
                        $formattedTitle = "Cours : {$cleaned} – {$levelName} ({$levelCode}) PDF";
                    } else {
                        $formattedTitle = "{$cleaned} – {$levelName} ({$levelCode}) PDF";
                    }
                    $formattedChapter = preg_replace('/\b(cours|exercices?|exo|serie)\b/i', '', $cleaned);
                    $formattedChapter = trim(preg_replace('/\s+/', ' ', $formattedChapter)) ?: $cleaned;
                }
            }

            if (preg_match('/(steinmath|^\d+[\s\-_]*(SX|SM|SE|DS|DM)|modele|^[0-9\s\-_]+$)/i', $formattedChapter) || strlen($formattedChapter) <= 7) {
                $formattedChapter = $cleanStr($formattedChapter);
            }

            // Détection fine de la thématique mathématique
            $haystack = mb_strtolower($formattedTitle . ' ' . $formattedChapter . ' ' . $t);
            $mathTopic = 'general';
            if (preg_match('/(logique|ensemble|application)/iu', $haystack)) {
                $mathTopic = 'logique_ensembles';
            } elseif (preg_match('/(limite|continuit)/iu', $haystack)) {
                $mathTopic = 'limites_continuite';
            } elseif (preg_match('/(dériv|deriv|étude de fonction|etude de fonction|etude des fonction|représentation graphique|representation graphique|taf|rolle|fonction)/iu', $haystack)) {
                $mathTopic = 'derivation_fonctions';
            } elseif (preg_match('/(suite)/iu', $haystack)) {
                $mathTopic = 'suites';
            } elseif (preg_match('/(logarithm|exponentiel)/iu', $haystack)) {
                $mathTopic = 'log_exp';
            } elseif (preg_match('/(intégral|integral|primitive|différentiel|differentiel)/iu', $haystack)) {
                $mathTopic = 'integrales_primitives';
            } elseif (preg_match('/(complexe)/iu', $haystack)) {
                $mathTopic = 'complexes';
            } elseif (preg_match('/(probabilit|dénombrement|denombrement|statistique|proportionnalit)/iu', $haystack)) {
                $mathTopic = 'proba_stat';
            } elseif (preg_match('/(arithmétiq|arithmetiq|ensemble in|structure|espace vectoriel|matrice)/iu', $haystack)) {
                $mathTopic = 'arithmetique_structures';
            } elseif (preg_match('/(espace|prisme|cylindre|pyramide|cône|cone|sphère|sphere)/iu', $haystack)) {
                $mathTopic = 'geometrie_espace';
            } elseif (preg_match('/(trigonom|pythagore|thalès|thales|angle|triangle|cercle|parallélogramme|parallelogramme|quadrilat|symétrie|symetrie|rotation|translation|vecteur|barycentre|scalaire|droite|repère|repere|périmètre|perimetre|projection|transformation)/iu', $haystack)) {
                $mathTopic = 'geometrie_plane';
            } elseif (preg_match('/(équation|equation|inéquation|inequation|système|systeme|polynôme|polynome|ordre)/iu', $haystack)) {
                $mathTopic = 'equations_algebre';
            } elseif (preg_match('/(fraction|relatif|rationnel|décimaux|decimaux|puissance|racine|littéral|litteral|développement|developpement|factorisation|calcul numérique|calcul numerique|opérations|operations)/iu', $haystack)) {
                $mathTopic = 'calcul_nombres';
            }

            return [
                'title' => $formattedTitle,
                'chapter' => $formattedChapter ?: $levelName,
                'type' => $docType,
                'topic' => $mathTopic,
                'is_corrige' => $isCorrige,
            ];
        }
    }

    // =========================================================================
    // 2. LEVEL-ADAPTED FALLBACK CONTENT GENERATOR (STRICTLY SCOPED BY LEVEL)
    // =========================================================================
    if (!function_exists('steinmath_generate_rich_content')) {
        function steinmath_generate_rich_content($lesson, $displayTitle, $displayChapter, $docType, $mathTopic, $isCorrige, $levelName, $levelCode, $levelCycle) {
            $seed = abs(crc32(($lesson->id ?? '0') . '_' . ($lesson->slug ?? $displayTitle)));
            $v1 = $seed % 4;
            $v2 = ($seed >> 3) % 4;
            $v3 = ($seed >> 6) % 4;

            $codeUpper = strtoupper((string) $levelCode);
            $is1AC = ($codeUpper === '1AC');
            $is2AC = ($codeUpper === '2AC');
            $is3AC = ($codeUpper === '3AC');
            $isCollege = in_array($codeUpper, ['1AC', '2AC', '3AC'], true) || stripos((string) $levelCycle, 'Collège') !== false;
            $isLiterary = in_array($codeUpper, ['TCL', '1BACSHL', '2BACSHL'], true);

            $corrigeMention = $isCorrige ? ' accompagné de ses éléments de correction' : '';

            // Paragraph 1: Accurate introduction without unverified promises
            if (in_array($docType, ['examen_national', 'examen_regional', 'examen_local'], true)) {
                $intros = [
                    "Ce support PDF met à la disposition des élèves de <strong>{$levelName} ({$levelCode})</strong> le sujet <strong>{$displayTitle}</strong>{$corrigeMention}, conforme au cadre référentiel du programme marocain BIOF.",
                    "Retrouvez sur cette page le document d'évaluation <strong>{$displayTitle}</strong>{$corrigeMention} destiné aux élèves de <strong>{$levelName} ({$levelCode})</strong> pour s'entraîner en conditions réelles d'examen.",
                    "Dans le cadre de la préparation aux épreuves officielles du cycle <strong>{$levelCycle}</strong>, SteinMath propose aux élèves de <strong>{$levelName} ({$levelCode})</strong> ce sujet complet : <strong>{$displayTitle}</strong>.",
                    "Consultez en ligne ou téléchargez gratuitement l'épreuve <strong>{$displayTitle}</strong>{$corrigeMention} afin de réviser méthodiquement les chapitres clés du niveau <strong>{$levelName} ({$levelCode})</strong>.",
                ];
            } elseif (in_array($docType, ['devoir', 'dm', 'test_diag'], true)) {
                $evalType = $docType === 'dm' ? 'devoir libre à travailler à la maison' : ($docType === 'test_diag' ? 'test diagnostique de positionnement' : 'devoir surveillé de contrôle continu');
                $intros = [
                    "Préparez efficacement vos évaluations en classe de <strong>{$levelName} ({$levelCode})</strong> grâce à ce {$evalType} : <strong>{$displayTitle}</strong>{$corrigeMention}.",
                    "Cette fiche PDF (<strong>{$displayTitle}</strong>{$corrigeMention}) offre aux élèves de <strong>{$levelName} ({$levelCode})</strong> un support d'entraînement structuré pour vérifier leurs acquis du semestre.",
                    "Testez votre maîtrise des notions récemment étudiées en <strong>{$levelName}</strong> avec ce {$evalType} intitulé <strong>{$displayTitle}</strong>.",
                    "Accédez gratuitement au sujet PDF <strong>{$displayTitle}</strong>{$corrigeMention}, calibré selon la progression officielle du niveau <strong>{$levelName} ({$levelCode})</strong>.",
                ];
            } elseif ($docType === 'exercices') {
                $intros = [
                    "Renforcez votre pratique du chapitre <strong>{$displayChapter}</strong> grâce à cette série d'exercices PDF (<strong>{$displayTitle}</strong>{$corrigeMention}) conçue pour le niveau <strong>{$levelName} ({$levelCode})</strong>.",
                    "Cette fiche d'entraînement en PDF (<strong>{$displayTitle}</strong>{$corrigeMention}) permet aux élèves de <strong>{$levelName} ({$levelCode})</strong> d'appliquer pas à pas les règles et propriétés étudiées en classe.",
                    "Développez vos réflexes de calcul et de rédaction sur l'unité <strong>{$displayChapter}</strong> avec ce support d'exercices destiné aux élèves de <strong>{$levelName} ({$levelCode})</strong>.",
                    "Passez de la leçon à l'application pratique sur le thème <strong>{$displayChapter}</strong> grâce au document PDF <strong>{$displayTitle}</strong> (programme marocain BIOF – <strong>{$levelCode}</strong>).",
                ];
            } else {
                $intros = [
                    "Consultez et téléchargez gratuitement ce support de cours PDF consacré au chapitre <strong>{$displayChapter}</strong> (<strong>{$displayTitle}</strong>), destiné aux élèves de <strong>{$levelName} ({$levelCode})</strong>.",
                    "Cette fiche pédagogique dédiée à l'unité <strong>{$displayChapter}</strong> synthétise les définitions, propriétés et exemples types inscrits au programme marocain BIOF de <strong>{$levelName} ({$levelCode})</strong>.",
                    "Pour accompagner vos révisions en <strong>{$levelName} ({$levelCode})</strong>, SteinMath met à votre disposition le document structuré <strong>{$displayTitle}</strong> au format PDF.",
                    "Approfondissez les notions essentielles du chapitre <strong>{$displayChapter}</strong> grâce à ce support pédagogique PDF adapté aux exigences du cycle <strong>{$levelCycle}</strong> (<strong>{$levelCode}</strong>).",
                ];
            }
            $p1 = $intros[$v1];

            // Paragraph 2: Strictly level-appropriate mathematical scope (ZERO advanced leakage onto 1AC/2AC/Collège!)
            if ($is1AC) {
                $p2Map = [
                    'calcul_nombres' => "Adapté au programme de 1ère Année Collège (1AC), ce chapitre travaille les bases fondamentales du calcul : respect des priorités opératoires sur les nombres décimaux positifs, écriture et comparaison de fractions, opérations sur les nombres décimaux relatifs, puissances à exposant entier et initiation au développement et à la factorisation simple.",
                    'equations_algebre' => "Conforme au programme officiel de 1AC, cette unité initie l'élève au calcul littéral élémentaire, à la simplification d'expressions algébriques et à la résolution pas à pas d'équations simples du premier degré à une inconnue pour modéliser de petits problèmes concrets.",
                    'geometrie_plane' => "Dans le cadre du programme de géométrie de 1AC, ce support aborde les constructions et démonstrations fondamentales : droites dans le plan, somme des angles d'un triangle, triangles particuliers, droites remarquables (médiatrices, hauteurs, bissectrices), symétrie centrale, parallélogramme, quadrilatères particuliers et cercle.",
                    'geometrie_espace' => "En géométrie dans l'espace au niveau 1AC, l'étude porte sur l'observation et la représentation en perspective cavalière du prisme droit et du cylindre de révolution, le tracé de leurs patrons ainsi que le calcul de leurs aires latérales et de leurs volumes.",
                    'proba_stat' => "Ce chapitre de 1ère Année Collège initie les élèves au traitement de données numériques : tableaux de proportionnalité, calcul d'un quatrième proportionnel, pourcentages, échelles, ainsi que la lecture d'effectifs, le calcul de fréquences et la représentation graphique en statistique.",
                    'general' => "Ce document suit fidèlement la progression officielle de mathématiques de 1ère Année Collège (1AC BIOF) en consolidant le calcul sur les nombres décimaux, relatifs et fractionnaires ainsi que la précision des constructions et justifications géométriques de base.",
                ];
                $p2 = $p2Map[$mathTopic] ?? $p2Map['general'];
            } elseif ($is2AC) {
                $p2Map = [
                    'calcul_nombres' => "Au programme de 2ème Année Collège (2AC), cette ressource approfondit les quatre opérations sur les nombres rationnels, les règles de calcul sur les puissances d'exposant positif ou négatif, l'écriture scientifique et les techniques de développement et de factorisation d'expressions algébriques.",
                    'equations_algebre' => "Pour les élèves de 2AC, ce chapitre développe la résolution d'équations du premier degré à coefficients rationnels, les règles de comparaison et d'ordre sur les nombres rationnels ainsi que la traduction méthodique d'énoncés en équations.",
                    'geometrie_plane' => "Ce volet géométrique de 2AC couvre la symétrie axiale, les propriétés de la droite des milieux dans un triangle, le triangle rectangle et son cercle circonscrit, le théorème de Pythagore, le cosinus d'un angle aigu et l'initiation aux vecteurs et à la translation.",
                    'geometrie_espace' => "En 2ème Année Collège, l'étude des solides porte principalement sur la pyramide et le cône de révolution : description des faces et arêtes, patrons de construction, application du théorème de Pythagore dans l'espace et formules d'aires et de volumes.",
                    'proba_stat' => "Ce support de 2AC consolide la proportionnalité, l'introduction aux fonctions linéaires ainsi que l'organisation de séries statistiques (effectifs cumulés, fréquences cumulées, moyenne arithmétique et diagrammes).",
                    'derivation_fonctions' => "En classe de 2AC, ce chapitre introduit la relation de proportionnalité à travers la fonction linéaire f(x) = ax, le calcul du coefficient de linéarité et sa représentation graphique par une droite passant par l'origine du repère.",
                    'general' => "Ce support couvre avec clarté les objectifs du programme de 2ème Année Collège (2AC BIOF), articulant la maîtrise des nombres rationnels, le calcul littéral et la démonstration géométrique structurée.",
                ];
                $p2 = $p2Map[$mathTopic] ?? $p2Map['general'];
            } elseif ($is3AC) {
                $p2Map = [
                    'calcul_nombres' => "Inscrit au programme de 3ème Année Collège (3AC), ce chapitre porte sur les propriétés des racines carrées, la simplification des radicaux, les puissances, l'écriture scientifique ainsi que l'utilisation maîtrisée des trois identités remarquables pour développer et factoriser.",
                    'equations_algebre' => "Ce support de 3AC traite l'ordre et l'encadrement des nombres réels, la résolution d'équations et d'inéquations du premier degré à une inconnue ainsi que la résolution algébrique et graphique de systèmes de deux équations à deux inconnues.",
                    'geometrie_plane' => "Pour préparer l'examen normalisé de 3AC, cette unité approfondit les théorèmes de Thalès et de Pythagore (directs et réciproques), la trigonométrie dans le triangle rectangle, les angles inscrits et au centre, les triangles semblables, les vecteurs, le repère dans le plan et l'équation réduite d'une droite.",
                    'geometrie_espace' => "En 3ème Année Collège, la géométrie dans l'espace met l'accent sur l'orthogonalité d'une droite et d'un plan, le calcul de longueurs et de volumes dans les solides usuels ainsi que les effets d'un agrandissement ou d'une réduction de rapport k sur les aires et les volumes.",
                    'derivation_fonctions' => "Au niveau 3AC, l'étude porte sur les fonctions linéaires et les fonctions affines : détermination algébrique de l'expression f(x) = ax + b, calcul d'images et d'antécédents et interprétation graphique du coefficient directeur et de l'ordonnée à l'origine.",
                    'proba_stat' => "Ce module de statistique de 3AC entraîne l'élève à déterminer la moyenne pondérée, la médiane, le mode et l'étendue d'une série statistique présentée sous forme de valeurs discrètes ou de classes.",
                    'general' => "Ce support prépare méthodiquement les élèves de 3ème Année Collège (3AC BIOF) aux évaluations continues et aux examens normalisés locaux et régionaux en algèbre, fonctions affines et géométrie.",
                ];
                $p2 = $p2Map[$mathTopic] ?? $p2Map['general'];
            } elseif ($isLiterary) {
                $p2 = "Adapté aux filières littéraires et sciences humaines ({$levelCode}), ce document présente les notions mathématiques de manière progressive et accessible : calcul numérique et pourcentages, résolution d'équations et d'inéquations, étude des suites arithmétiques et géométriques, dénombrement, probabilités élémentaires et étude guidée de fonctions de référence.";
            } else {
                // Lycée Scientifique & Économique (TCS, 1BAC, 2BAC)
                $lyceeTopics = [
                    'logique_ensembles' => "Cette unité de cycle qualifiant ({$levelCode}) pose les bases du raisonnement mathématique : propositions, quantificateurs, implication, équivalence et méthodes de démonstration (contraposée, disjonction des cas, absurde et récurrence), complétées par les opérations sur les ensembles et les applications.",
                    'limites_continuite' => "Ce chapitre d'analyse en {$levelCode} détaille le calcul des limites finies et infinies, les techniques algébriques de levée d'indétermination, la continuité sur un intervalle, l'application du théorème des valeurs intermédiaires (TVI) et les propriétés de la fonction réciproque.",
                    'derivation_fonctions' => "Ce support d'analyse fonctionnelle ({$levelCode}) couvre l'ensemble de définition, la dérivabilité, l'équation de la tangente, l'étude du signe de la fonction dérivée, le tableau de variations, les branches infinies et la construction soignée de la courbe représentative.",
                    'suites' => "Consacré aux suites numériques en {$levelCode}, ce document aborde les suites arithmétiques et géométriques, la démonstration par récurrence, l'étude de la monotonie, l'encadrement de termes ainsi que les critères de convergence et le calcul de limites.",
                    'log_exp' => "Ce chapitre fondamental de {$levelCode} étudie les propriétés algébriques et analytiques des fonctions logarithme népérien et exponentielle : domaine de définition, équations et inéquations, limites de référence (croissances comparées) et études complètes de fonctions.",
                    'integrales_primitives' => "Cette ressource de {$levelCode} traite la détermination des fonctions primitives usuelles, les propriétés du calcul intégral, la technique d'intégration par parties ainsi que le calcul d'aires planes et de volumes délimités par des courbes.",
                    'complexes' => "Ce module de {$levelCode} explore l'ensemble des nombres complexes sous forme algébrique, trigonométrique et exponentielle : conjugué, module, argument, résolution d'équations dans C et écriture complexe des transformations planes.",
                    'proba_stat' => "Ce support de {$levelCode} développe les outils du dénombrement (arrangements, permutations, combinaisons) et du calcul des probabilités : équiprobabilité, probabilités conditionnelles, indépendance d'événements, variables aléatoires et loi binomiale.",
                    'arithmetique_structures' => "Ce chapitre d'algèbre de {$levelCode} approfondit la divisibilité, la division euclidienne, le PGCD, le PPCM, les nombres premiers et les congruences (ainsi que les structures algébriques selon le programme officiel de la filière).",
                    'geometrie_espace' => "En géométrie dans l'espace ({$levelCode}), l'étude porte sur le repérage analytique, la colinéarité et la coplanarité de vecteurs, les représentations paramétriques de droites, les équations cartésiennes de plans, le produit scalaire et l'étude de la sphère.",
                    'geometrie_plane' => "Ce chapitre géométrique et trigonométrique de {$levelCode} consolide le calcul vectoriel, la projection, le barycentre, le produit scalaire dans le plan, les équations de droites et de cercles ainsi que les formules trigonométriques.",
                    'equations_algebre' => "Ce document d'algèbre ({$levelCode}) porte sur l'ordre dans R, la valeur absolue, les polynômes, la résolution d'équations et d'inéquations du premier et du second degré (discriminant Delta, tableau de signes) et les systèmes linéaires.",
                    'calcul_nombres' => "Ce chapitre consolide les outils de calcul algébrique indispensables au lycée ({$levelCode}) : ensembles de nombres, puissances, radicaux, identités remarquables, factorisation et manipulation rigoureuse de quotients et d'encadrements.",
                    'general' => "Ce support couvre de façon structurée les attendus du programme officiel marocain BIOF de {$levelName} ({$levelCode}), associant rigueur théorique, maîtrise des méthodes types et entraînement aux évaluations.",
                ];
                $p2 = $lyceeTopics[$mathTopic] ?? $lyceeTopics['general'];
            }

            // Paragraph 3: Methodological application tailored to Collège vs Lycée
            if ($isCollege) {
                $p3List = [
                    "Chaque activité proposée dans ce document aide l'élève de <strong>{$levelCode}</strong> à organiser ses calculs étape par étape, à utiliser un vocabulaire mathématique précis et à soigner la présentation de sa copie.",
                    "Un travail régulier sur cette fiche de <strong>{$levelName}</strong> permet d'acquérir les bons automatismes opératoires et géométriques attendus lors des devoirs surveillés en classe.",
                    "Ce support favorise l'autonomie au cycle <strong>{$levelCycle}</strong> en reliant directement les règles expliquées en cours aux exercices types posés lors des contrôles du semestre.",
                    "L'accent est porté sur la clarté du raisonnement : bien lire les données de l'énoncé, rappeler la propriété utilisée et vérifier la cohérence du résultat trouvé.",
                ];
            } else {
                $p3List = [
                    "Ce support de <strong>{$levelName} ({$levelCode})</strong> entraîne l'élève à identifier rapidement les hypothèses utiles d'un énoncé, à choisir le théorème approprié et à rédiger des démonstrations rigoureuses.",
                    "La progression proposée permet de consolider d'abord les applications directes du cours avant d'aborder des questions de synthèse conformes aux exigences des devoirs surveillés et examens du cycle <strong>{$levelCycle}</strong>.",
                    "Une attention particulière est accordée à la précision des justifications mathématiques, à la vérification des conditions d'application des théorèmes et à la maîtrise des étapes de calcul.",
                    "En travaillant méthodiquement ce chapitre (<em>{$displayChapter}</em>), l'élève consolide des outils fondamentaux réinvestis tout au long de l'année scolaire en filière <strong>{$levelCode}</strong>.",
                ];
            }
            $p3 = $p3List[$v2];

            // Paragraph 4: Practical PDF usage advice (no mention of videos or unverified corrigés)
            $closings = [
                "Vous pouvez consulter ce document directement dans l'aperçu ci-dessous, l'ouvrir en plein écran sur mobile ou télécharger gratuitement le fichier PDF afin de l'imprimer pour vos révisions.",
                "<strong>Conseil pratique :</strong> Munissez-vous d'un cahier d'exercices et d'un brouillon afin de rédiger vous-même chaque calcul et chaque justification tout en parcourant cette fiche PDF.",
                "N'hésitez pas à compléter votre travail sur <em>{$displayChapter}</em> en explorant les autres cours, séries d'exercices et sujets de devoirs du niveau <strong>{$levelCode}</strong> disponibles dans la colonne latérale.",
                "Prenez l'habitude de résumer sur une fiche personnelle les définitions et formules essentielles de ce chapitre (<em>{$displayChapter}</em>) pour faciliter vos révisions avant chaque contrôle.",
            ];
            $p4 = $closings[$v3];

            // Methodological Bullets (strictly level-safe!)
            if ($isCollege) {
                $bulletsPool = [
                    [
                        "<strong>Lecture attentive du cours :</strong> Révisez les définitions, règles de signes et propriétés du chapitre <em>{$displayChapter}</em> avant de traiter les exercices.",
                        "<strong>Étapes de calcul détaillées :</strong> Écrivez chaque ligne de calcul lisiblement sans brûler d'étape pour éviter les erreurs d'inattention en <strong>{$levelCode}</strong>.",
                        "<strong>Soin des figures et notations :</strong> En géométrie comme en algèbre, respectez scrupuleusement les notations mathématique et codages de figure vus en classe.",
                    ],
                    [
                        "<strong>Analyse des consignes :</strong> Repérez les données importantes de l'énoncé et identifiez la règle ou la formule du chapitre <em>{$displayChapter}</em> qui s'applique.",
                        "<strong>Vérification du résultat :</strong> Relisez toujours vos opérations (priorités, signes, dénominateurs) avant d'encadrer votre réponse finale.",
                        "<strong>Régularité d'entraînement :</strong> Refaire par écrit les exemples types de <strong>{$levelName}</strong> pendant 30 à 45 minutes consolide durablement la mémoire.",
                    ],
                ];
                $bullets = $bulletsPool[$seed % 2];
            } else {
                $bulletsPool = [
                    [
                        "<strong>Maîtrise préalable des théorèmes :</strong> Vérifiez systématiquement les hypothèses exactes de chaque propriété liée à <em>{$displayChapter}</em> avant de conclure.",
                        "<strong>Rigueur de la rédaction :</strong> En <strong>{$levelName} ({$levelCode})</strong>, enchaînez vos étapes avec des connecteurs logiques précis et justifiez chaque passage clé.",
                        "<strong>Entraînement chronométré :</strong> Après les exercices d'application directe, exercez-vous en temps limité sur des sujets de devoirs surveillés du programme BIOF.",
                    ],
                    [
                        "<strong>Analyse structurée de l'énoncé :</strong> Dégagez dès la première lecture les données, les ensembles d'étude et l'enchaînement logique entre les sous-questions.",
                        "<strong>Contrôle de cohérence :</strong> Vérifiez les signes, les factorisations et la cohérence numérique ou graphique des résultats obtenus à chaque étape.",
                        "<strong>Fiche de synthèse :</strong> Récapitulez les 3 à 4 méthodes classiques du chapitre <em>{$displayChapter}</em> afin de les mobiliser rapidement le jour de l'examen.",
                    ],
                ];
                $bullets = $bulletsPool[$seed % 2];
            }

            return [
                'paragraphs' => [$p1, $p2, $p3, $p4],
                'bullets' => $bullets,
            ];
        }
    }

    $levelName = $lesson->level?->name ?? 'Secondaire';
    $levelCode = $lesson->level?->code ?? 'BIOF';
    $levelCycle = $lesson->level?->cycle ?? 'Cursus Marocain';
    $canonicalUrl = $canonicalUrl ?? route('lessons.show', $lesson->slug);

    // Lesson-only dynamic ISO-8601 meta dates for layouts/app.blade.php
    $isLessonPage = true;
    $publishedTime = $lesson->created_at?->toIso8601String();
    $modifiedTime = ($lesson->updated_at ?? $lesson->created_at)?->toIso8601String();

    $smartData = steinmath_clean_Data($lesson->title, $lesson->chapter, $levelName, $levelCode, $lesson->slug ?? '');
    $displayTitle = $smartData['title'];
    $displayChapter = $smartData['chapter'];
    $docType = $smartData['type'];
    $mathTopic = $smartData['topic'] ?? 'general';
    $isCorrige = $smartData['is_corrige'];

    $richContent = steinmath_generate_rich_content(
        $lesson, $displayTitle, $displayChapter, $docType, $mathTopic, $isCorrige, $levelName, $levelCode, $levelCycle
    );

    // Check if the existing description column contains a unique pedagogical summary
    $rawLessonDescription = trim((string) ($lesson->description ?? ''));
    $plainLessonDescription = trim(strip_tags($rawLessonDescription));
    $hasUniqueDbSummary = $plainLessonDescription !== ''
        && mb_strlen($plainLessonDescription) >= 120
        && !preg_match('/^Consultez le cours\/document/iu', $plainLessonDescription);
    $dbSummaryHasHtml = $hasUniqueDbSummary && (bool) preg_match('/<(p|ul|ol|li|strong|em|br|h3|h4)\b/i', $rawLessonDescription);

    // =========================================================================
    // 3. SEO META TAGS (ACCURATE WORDING & WORD-BOUNDARY TRUNCATION)
    // =========================================================================
    $shortChap = trim(preg_replace('/^(Cours\s*:\s*|Série d\'exercices\s*:\s*|Exercices\s*:\s*)/iu', '', $displayChapter));

    if ($docType === 'examen_national') {
        $prefixSeo = $isCorrige ? 'Corrigé Exam ' : 'Examen ';
    } elseif ($docType === 'examen_regional') {
        $prefixSeo = $isCorrige ? 'Corrigé Régional ' : 'Régional ';
    } elseif ($docType === 'examen_local') {
        $prefixSeo = $isCorrige ? 'Corrigé Local ' : 'Examen Local ';
    } elseif ($docType === 'devoir') {
        $prefixSeo = $isCorrige ? 'Corrigé Devoir ' : 'Devoir ';
    } elseif ($docType === 'dm') {
        $prefixSeo = $isCorrige ? 'Corrigé DM ' : 'DM ';
    } elseif ($docType === 'exercices') {
        $prefixSeo = $isCorrige ? 'Exercices corrigés ' : 'Série d\'exercices ';
    } else {
        $prefixSeo = 'Cours ';
    }

    // 1. Meta Title (word-boundary safe, <= 60 chars)
    $suffixSeo = ' (' . $levelCode . ') PDF | SteinMath';
    $seoTitle = $prefixSeo . $shortChap . $suffixSeo;
    if (mb_strlen($seoTitle) > 60) {
        $maxChapLen = 60 - mb_strlen($prefixSeo . $suffixSeo);
        if ($maxChapLen >= 14) {
            $seoTitle = $prefixSeo . steinmath_word_truncate($shortChap, $maxChapLen, '') . $suffixSeo;
        } else {
            $maxChapLen2 = max(16, 60 - mb_strlen($suffixSeo));
            $seoTitle = steinmath_word_truncate($shortChap, $maxChapLen2, '') . $suffixSeo;
        }
    } elseif (mb_strlen($seoTitle) < 40) {
        $candidate = $prefixSeo . 'Maths : ' . $shortChap . $suffixSeo;
        $seoTitle = mb_strlen($candidate) <= 60 ? $candidate : steinmath_word_truncate($candidate, 60);
    }

    // 2. Meta Description (never claims "corrigés" unless $isCorrige is explicitly true; word-boundary safe <= 155 chars)
    if ($isCorrige) {
        $seoDescRaw = "Téléchargez en PDF : {$shortChap} avec corrigé pour {$levelName} ({$levelCode}). Support pédagogique de mathématiques conforme au programme marocain BIOF.";
    } elseif ($docType === 'exercices') {
        $seoDescRaw = "Téléchargez en PDF : Série d'exercices sur {$shortChap} pour {$levelName} ({$levelCode}). Support d'entraînement conforme au programme marocain BIOF.";
    } elseif (in_array($docType, ['devoir', 'dm', 'examen_national', 'examen_regional', 'examen_local', 'test_diag'], true)) {
        $seoDescRaw = "Téléchargez en PDF : {$displayTitle} pour {$levelName} ({$levelCode}). Sujet d'évaluation de mathématiques conforme au programme marocain BIOF.";
    } else {
        $seoDescRaw = "Téléchargez en PDF : Cours et résumé sur {$shortChap} pour {$levelName} ({$levelCode}). Support pédagogique conforme au programme marocain BIOF.";
    }
    $seoDesc = steinmath_word_truncate($seoDescRaw, 155);

    // 3. Meta Keywords (word-boundary safe)
    $kwType = $isCorrige ? 'corrigé pdf' : ($docType === 'exercices' ? 'série exercices pdf' : 'cours résumé pdf');
    $seoKeywords = steinmath_word_truncate(mb_strtolower("{$shortChap}, maths {$levelCode}, {$kwType}, biof maroc, steinmath"), 98, '');

    $seo = new \App\Models\PageSeo([
        'meta_title' => $seoTitle,
        'meta_description' => $seoDesc,
        'meta_keywords' => $seoKeywords,
    ]);
    $settings = \App\Models\SiteSetting::getSettings();

    $learningResourceSchema = [
        '@context' => 'https://schema.org',
        '@type' => ['LearningResource', 'Article'],
        'headline' => $seoTitle,
        'name' => $displayTitle,
        'description' => $seo->meta_description,
        'educationalLevel' => $levelName,
        'learningResourceType' => $docType === 'exercices' ? 'Practice problems' : 'Lesson',
        'inLanguage' => 'fr',
        'author' => [
            '@type' => 'EducationalOrganization',
            'name' => 'SteinMath Maroc',
            'url' => url('/'),
        ],
        'provider' => [
            '@type' => 'EducationalOrganization',
            'name' => 'SteinMath Maroc',
            'url' => url('/'),
            'sameAs' => [
                'https://www.wikidata.org/wiki/Q395',
                'https://fr.wikipedia.org/wiki/Math%C3%A9matiques',
            ],
        ],
        'url' => route('lessons.show', $lesson->slug),
    ];
    if ($publishedTime) {
        $learningResourceSchema['datePublished'] = $publishedTime;
    }
    if ($modifiedTime) {
        $learningResourceSchema['dateModified'] = $modifiedTime;
    }
@endphp
@extends('layouts.app')

@section('content')

@push('head')
<script type="application/ld+json">
{!! json_encode($learningResourceSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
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
            'name' => $levelName,
            'item' => $lesson->level?->slug ? route('lessons.level', $lesson->level->slug) : route('niveaux'),
        ],
        [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $displayTitle,
            'item' => route('lessons.show', $lesson->slug),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
@endpush

    {{-- TOP BREADCRUMB & HEADER --}}
    <div class="border-b border-slate-200/70 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            {{-- Breadcrumb Navigation --}}
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-4 flex-wrap" aria-label="Fil d'Ariane">
                <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Accueil</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <a href="{{ route('niveaux') }}" class="hover:text-blue-600 transition-colors">Niveaux</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <a href="{{ $lesson->level?->slug ? route('lessons.level', $lesson->level->slug) : route('niveaux') }}" class="hover:text-blue-600 transition-colors">{{ $levelCode }} ({{ $levelCycle }})</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-slate-800 font-semibold truncate max-w-xs">{{ $displayChapter }}</span>
            </nav>

            {{-- Title & Meta Chips --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-2 flex-wrap">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200/80">
                            {{ $levelCode }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200/60">
                            Chapitre : {{ $displayChapter }}
                        </span>
                        @if($lesson->hasPdf())
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                {{ $docType === 'exercices' ? 'Série d\'exercices PDF' : 'Support pédagogique PDF' }}
                            </span>
                        @endif
                        @if($lesson->hasImage())
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                Fiche Image
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        {{ $displayTitle }}
                    </h1>
                </div>

                {{-- Action / Quick Info --}}
                <div class="flex items-center gap-3 text-xs text-slate-500 flex-shrink-0">
                    <span class="flex items-center gap-1.5 bg-slate-50 border border-slate-200/70 px-3 py-2 rounded-xl">
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Publié le {{ optional($lesson->created_at)->format('d/m/Y') ?? 'Récemment' }}</span>
                    </span>
                    <span class="flex items-center gap-1.5 bg-slate-50 border border-slate-200/70 px-3 py-2 rounded-xl">
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span>{{ number_format($lesson->views_count ?? 0) }} vues</span>
                    </span>
                </div>
            </div>

        </div>
    </div>

    {{-- MAIN CONTENT AREA --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- Left: Lesson Main Material (8 cols) --}}
            <div class="lg:col-span-8 space-y-8">

                {{-- Alert messages --}}
                @if(session('error'))
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-3">
                        <svg class="w-5 h-5 text-rose-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div>
                            <p class="font-bold">Téléchargement indisponible</p>
                            <p class="mt-0.5 text-xs text-rose-700">{{ session('error') }}</p>
                        </div>
                    </div>
                @endif

                {{-- Presentation & Pedagogical Summary (Rich HTML from existing description column, with level-adapted fallback) --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 p-6 sm:p-7 shadow-sm">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">
                            📖
                        </div>
                        <h2 class="text-lg font-bold text-slate-900">Présentation & Objectifs Pédagogiques</h2>
                    </div>
                    <div class="text-slate-600 leading-relaxed text-sm space-y-3.5 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_ul]:my-2.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-1.5 [&_strong]:text-slate-800 [&_strong]:font-semibold">
                        @if($hasUniqueDbSummary)
                            @if($dbSummaryHasHtml)
                                {!! strip_tags($rawLessonDescription, '<p><ul><ol><li><strong><em><br><h3><h4>') !!}
                            @else
                                {!! nl2br(e($rawLessonDescription)) !!}
                            @endif
                        @else
                            @foreach($richContent['paragraphs'] as $paragraph)
                                <p>{!! $paragraph !!}</p>
                            @endforeach
                        @endif
                    </div>
                </div>

                {{-- Visual Image Sheet Card (when an image is attached) --}}
                @if($lesson->hasImage())
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="bg-indigo-50 text-indigo-600 p-3 rounded-xl shrink-0">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-lg sm:text-xl font-bold text-slate-900">Fiche Pédagogique (Image)</h2>
                                    <p class="text-sm text-slate-500 mt-0.5">Consultez directement le support visuel ou téléchargez-le pour vos révisions.</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                <a href="{{ asset('storage/' . $lesson->getImagePath()) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/>
                                    </svg>
                                    <span>Agrandir</span>
                                </a>

                                @if($lesson->is_downloadable)
                                    <a href="{{ route('lessons.download', [$lesson->slug, 'type' => 'image']) }}"
                                       rel="nofollow"
                                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition-colors">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                        <span>Télécharger l'image</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="rounded-xl overflow-hidden border border-slate-200/80 bg-slate-50">
                            <a href="{{ asset('storage/' . $lesson->getImagePath()) }}" target="_blank" rel="noopener" class="block">
                                <img src="{{ asset('storage/' . $lesson->getImagePath()) }}"
                                     alt="{{ $displayTitle }}"
                                     class="w-full h-auto max-h-[800px] object-contain mx-auto">
                            </a>
                        </div>
                    </div>
                @endif

                {{-- PDF Document Center (Mobile-Safe Smooth Scrolling & Clear Actions) --}}
                @if($lesson->hasPdf() || ! $lesson->hasImage())
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-8 shadow-sm">
                        {{-- Top Row: Icon + Title & Subtitle --}}
                        <div class="flex items-center gap-4 mb-5">
                            <div class="bg-emerald-50 text-emerald-600 p-3 rounded-xl shrink-0">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Document Pédagogique (Fiche PDF)</h2>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    {{ $docType === 'exercices' ? 'Série d\'exercices PDF prête à consulter en ligne ou à imprimer.' : 'Support pédagogique PDF complet conforme au programme marocain BIOF.' }}
                                </p>
                            </div>
                        </div>

                        {{-- Download & Fullscreen Buttons + Mobile-Friendly Embedded PDF Viewer --}}
                        @if($lesson->hasPdf())
                            @php
                                $pdfPath = method_exists($lesson, 'getPdfPath') ? $lesson->getPdfPath() : ($lesson->pdf_path ?? $lesson->file_path ?? null);
                                $pdfUrl = $pdfPath ? asset('storage/' . $pdfPath) : null;
                            @endphp

                            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
                                @if($lesson->is_downloadable)
                                    <a href="{{ route('lessons.download', [$lesson->slug, 'type' => 'pdf']) }}"
                                       rel="nofollow"
                                       class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-6 py-3.5 rounded-xl text-sm shadow-sm transition">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                        <span>Télécharger le PDF</span>
                                    </a>
                                @endif

                                @if($pdfUrl)
                                    <a href="{{ $pdfUrl }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200/80 font-semibold px-5 py-3.5 rounded-xl text-sm transition">
                                        <svg class="w-4 h-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                        <span>Ouvrir en plein écran</span>
                                    </a>
                                @endif
                            </div>

                            @if(!$lesson->is_downloadable)
                                <div class="mt-4 p-4 rounded-xl bg-amber-50/80 border border-amber-200/90 text-amber-900 flex items-start gap-3">
                                    <span class="text-lg">⏳</span>
                                    <div>
                                        <h4 class="font-bold text-xs">Téléchargement temporairement désactivé</h4>
                                        <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">
                                            Ce document est actuellement en cours d'actualisation pédagogique par notre équipe.
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Embedded PDF Viewer (Anti-Scroll-Trap Height on Mobile/iOS + Full Page on Desktop) --}}
                            @if($pdfUrl)
                                <div class="mt-6 w-full rounded-xl overflow-hidden border border-slate-200 shadow-inner bg-slate-100">
                                    <div class="bg-slate-800 text-slate-200 px-3.5 sm:px-4 py-2.5 text-xs font-medium flex items-center justify-between gap-2">
                                        <span class="truncate">📄 Aperçu direct : {{ $displayTitle }}</span>
                                        <a href="{{ $pdfUrl }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="text-blue-300 hover:text-white font-semibold shrink-0 inline-flex items-center gap-1">
                                            <span>Plein écran</span>
                                            <span aria-hidden="true">↗</span>
                                        </a>
                                    </div>

                                    <div class="sm:hidden bg-blue-50 border-b border-blue-100 px-3.5 py-2 text-[11px] text-blue-900 flex items-center justify-between gap-2">
                                        <span>Sur mobile / iPhone, ouvrez en plein écran pour lire toutes les pages facilement.</span>
                                    </div>

                                    <div class="w-full overflow-auto overscroll-auto" style="-webkit-overflow-scrolling: touch;">
                                        <iframe
                                            src="{{ $pdfUrl }}#toolbar=1&navpanes=0&view=FitH"
                                            class="w-full block h-[420px] sm:h-[580px] lg:h-[840px]"
                                            title="Aperçu PDF {{ $displayTitle }}"
                                            loading="lazy">
                                        </iframe>
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-xs flex items-center gap-2.5">
                                <span class="text-base">ℹ️</span>
                                <span>Aucun fichier PDF téléchargeable n'est actuellement rattaché à cette page. Consultez les supports ci-dessus.</span>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Methodology & Revision Guide Card --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 p-6 sm:p-7 shadow-sm">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm">
                            🎯
                        </div>
                        <h2 class="text-lg font-bold text-slate-900">Méthodologie & Conseils de Révision ({{ $levelCode }})</h2>
                    </div>
                    <div class="text-slate-600 leading-relaxed text-sm space-y-3">
                        <p>
                            Pour tirer pleinement profit de ce support (<strong>{{ $displayChapter }}</strong>) en <strong>{{ $levelName }}</strong>, voici les recommandations méthodologiques adaptées à votre niveau :
                        </p>
                        <ul class="list-disc pl-5 space-y-2 text-slate-600">
                            @foreach($richContent['bullets'] as $bullet)
                                <li>{!! $bullet !!}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

            </div>

            {{-- Right Sidebar: Meta & Related Lessons (4 cols) --}}
            <aside class="lg:col-span-4 space-y-6">

                {{-- Level & Chapter Info Card --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 border-b border-slate-100 pb-3">
                        Détails du Programme
                    </h3>
                    <dl class="divide-y divide-slate-100">
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500 text-sm">Niveau Scolaire</dt>
                            <dd class="text-right font-semibold text-slate-900 text-sm leading-snug break-words">{{ $levelName }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500 text-sm">Code Filière</dt>
                            <dd class="text-right font-bold text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded text-xs">{{ $levelCode }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500 text-sm">Cycle</dt>
                            <dd class="text-right font-semibold text-slate-900 text-sm leading-snug break-words">{{ $levelCycle }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500 text-sm">Chapitre</dt>
                            <dd class="text-right font-semibold text-slate-900 text-sm leading-snug break-words">{{ $displayChapter }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-slate-500 text-sm">Format</dt>
                            <dd class="text-right font-semibold text-slate-900 text-sm leading-snug break-words">
                                @php
                                    $formats = [];
                                    if ($lesson->hasPdf()) $formats[] = 'PDF';
                                    if ($lesson->hasImage()) $formats[] = 'Image';
                                @endphp
                                {{ ! empty($formats) ? implode(' + ', $formats) : 'Support Texte' }}
                            </dd>
                        </div>
                    </dl>

                    {{-- Back to level button --}}
                    <a href="{{ $lesson->level?->slug ? route('lessons.level', $lesson->level->slug) : route('niveaux') }}"
                       class="mt-6 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-xs border border-slate-200 transition-colors">
                        <span>Tous les cours de {{ $levelCode }}</span>
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                {{-- Related Lessons in the same level --}}
                @if($relatedLessons->isNotEmpty())
                    <div class="bg-white rounded-2xl border border-slate-200/70 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                                Même Niveau
                            </h3>
                            <span class="text-[11px] font-semibold text-slate-400">{{ $relatedLessons->count() }} supports</span>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($relatedLessons as $related)
                                @php
                                    $relSmart = steinmath_clean_Data($related->title, $related->chapter, $related->level?->name ?? $levelName, $related->level?->code ?? $levelCode, $related->slug ?? '');
                                @endphp
                                <a href="{{ route('lessons.show', $related->slug) }}"
                                   class="block p-3 rounded-xl hover:bg-blue-50/70 border border-transparent hover:border-blue-100 transition-all group">
                                    @if($relSmart['chapter'] !== $relSmart['title'])
                                        <div class="flex items-center justify-between text-[10px] text-slate-400 mb-1">
                                            <span class="font-semibold text-blue-600">
                                                {{ $relSmart['chapter'] }}
                                            </span>
                                        </div>
                                    @endif
                                    <h4 class="text-xs font-bold text-slate-800 group-hover:text-blue-600 transition-colors line-clamp-2 leading-snug">
                                        {{ $relSmart['title'] }}
                                    </h4>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Share & Navigation Card --}}
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50/60 rounded-2xl border border-blue-100 p-6 text-center">
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Partagez ce support</h3>
                    <p class="text-xs text-slate-500 mb-4">Aidez vos camarades de classe à réviser ce chapitre.</p>

                    <div class="flex items-center justify-center gap-2">
                        <a href="https://wa.me/?text={{ urlencode($displayTitle . ' sur SteinMath : ' . $canonicalUrl) }}"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-bold shadow-2xs transition-all">
                            <span>Partager sur WhatsApp</span>
                        </a>
                    </div>
                </div>

            </aside>

        </div>
    </div>

@endsection
