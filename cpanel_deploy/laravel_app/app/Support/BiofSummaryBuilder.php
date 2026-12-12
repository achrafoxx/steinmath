<?php

namespace App\Support;

use App\Models\Lesson;

class BiofSummaryBuilder
{
    /**
     * Generate a unique 180–250 word HTML summary (<p>, <ul>, <li>, <strong> only)
     * strictly tailored to the lesson's Moroccan BIOF level, chapter, title, and resource type.
     */
    public function generate(Lesson $lesson): string
    {
        $levelName = trim((string) ($lesson->level?->name ?? 'Enseignement Secondaire'));
        $levelCode = strtoupper(trim((string) ($lesson->level?->code ?? 'BIOF')));
        $levelCycle = trim((string) ($lesson->level?->cycle ?? 'Cursus Marocain'));

        $rawTitle = trim((string) ($lesson->title ?? 'Support de mathématiques'));
        $rawChapter = trim((string) ($lesson->chapter ?? $rawTitle));
        $isCorrige = $lesson->hasConfirmedSolution();

        $cleanTitle = $this->cleanDisplayString($rawTitle);
        $cleanChapter = $this->cleanDisplayString($rawChapter) ?: $cleanTitle;

        $docType = $this->detectDocType($rawTitle, $rawChapter);
        $topicKey = $this->detectTopic($rawTitle . ' ' . $rawChapter, $levelCode);
        $kb = $this->getTopicKnowledge($topicKey, $levelCode, $levelName, $cleanChapter);

        // Deterministic hash per lesson for varied phrasing across 600+ records
        $seed = abs(crc32(($lesson->id ?? 0) . '|' . ($lesson->slug ?? '') . '|' . $rawTitle . '|' . $levelCode));
        $vIntro = $seed % 5;
        $vBridge = ($seed >> 3) % 5;
        $vExtra = ($seed >> 6) % 4;

        $introParagraph = $this->buildPresentationParagraph(
            $docType,
            $isCorrige,
            $cleanTitle,
            $cleanChapter,
            $levelName,
            $levelCode,
            $levelCycle,
            $kb['focus'],
            $vIntro,
            $vBridge
        );

        // Select 3 or 4 bullets deterministically if pool has >= 4
        $notions = $kb['notions'];
        if (count($notions) > 4) {
            $offset = $seed % count($notions);
            $picked = [];
            for ($i = 0; $i < 4; $i++) {
                $picked[] = $notions[($offset + $i) % count($notions)];
            }
            $notions = $picked;
        }

        // Select 2 practical tips / pitfalls specific to this topic & level
        $tipsPool = $kb['tips'];
        if (count($tipsPool) > 2) {
            $tIdx = ($seed >> 4) % count($tipsPool);
            $tips = [
                $tipsPool[$tIdx],
                $tipsPool[($tIdx + 1) % count($tipsPool)],
            ];
        } else {
            $tips = $tipsPool;
        }

        $html = $this->assembleHtml($introParagraph, $notions, $tips);
        $wordCount = $this->countWords($html);

        // Calibrate strictly into the 180–250 word window
        if ($wordCount < 182) {
            $paddingOptions = $this->getLevelContextSentences($levelCode, $levelName, $cleanChapter, $docType);
            $extraSentence = $paddingOptions[$vExtra % count($paddingOptions)];
            $introExpanded = $introParagraph . ' ' . $extraSentence;
            $html = $this->assembleHtml($introExpanded, $notions, $tips);
            $wordCount = $this->countWords($html);

            if ($wordCount < 182 && count($kb['notions']) >= 4 && count($notions) < 4) {
                $notions = array_slice($kb['notions'], 0, 4);
                $html = $this->assembleHtml($introExpanded, $notions, $tips);
            }
        } elseif ($wordCount > 248 && count($notions) === 4) {
            $notionsTrimmed = array_slice($notions, 0, 3);
            $candidate = $this->assembleHtml($introParagraph, $notionsTrimmed, $tips);
            if ($this->countWords($candidate) >= 180) {
                $html = $candidate;
            }
        }

        // Final safety check: never mention videos, and never mention corrigé unless confirmed
        $html = preg_replace('/\bvid[eé]os?\b/iu', 'supports écrits', $html);
        if (! $isCorrige) {
            $html = preg_replace('/\bexercices corrig[eé]s\b/iu', 'séries d\'exercices', $html);
            $html = preg_replace('/\bcorrig[eé]s?\b/iu', 'structurés', $html);
        }

        return strip_tags($html, '<p><ul><li><strong>');
    }

    protected function assembleHtml(string $intro, array $notions, array $tips): string
    {
        $out = '<p><strong>Présentation du chapitre :</strong> ' . $intro . '</p>';
        $out .= '<p><strong>Notions clés abordées :</strong></p><ul>';
        foreach ($notions as $n) {
            $out .= '<li>' . $n . '</li>';
        }
        $out .= '</ul>';
        $out .= '<p><strong>Conseils et erreurs fréquentes :</strong></p><ul>';
        foreach ($tips as $t) {
            $out .= '<li>' . $t . '</li>';
        }
        $out .= '</ul>';

        return $out;
    }

    protected function countWords(string $html): int
    {
        $plain = preg_replace('/\s+/u', ' ', trim(strip_tags($html)));
        if ($plain === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $plain));
    }

    public function cleanDisplayString(string $str): string
    {
        $s = preg_replace('/(www\.steinmaths?\.com_?|_?steinma+ths?|_?-?copie)/iu', '', $str);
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
        $s = trim(preg_replace('/\s+/u', ' ', str_replace('--', '-', $s)));

        return $s !== '' ? mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1) : '';
    }

    public function detectDocType(string $title, string $chapter): string
    {
        $combined = $title . ' ' . $chapter;

        if (preg_match('/(?:^\d+[\s\-_]+)?(SM|SX|SE|PC|SVT|ECO)[\.\s\-_]*(\d{4})\s*(N\d?|R)/i', $title) || preg_match('/examen.*national|examen.*blanc|examan.*blanc/iu', $combined)) {
            return 'examen_national';
        }
        if (preg_match('/^ER[\s\-_]*0?\d+|examen.*r[eé]gional/iu', $combined)) {
            return 'examen_regional';
        }
        if (preg_match('/^EL[\s\-_]*0?\d+|examen.*local/iu', $combined)) {
            return 'examen_local';
        }
        if (preg_match('/^(?:DM[\s\-_]*0?\d+|D\.?L[\s\-_]*N?0?\d+)|devoirs?\s*libres?|devoir.*maison|\bD\.?M\b/iu', $combined)) {
            return 'dm';
        }
        if (preg_match('/^(?:DS[\s\-_]*0?\d+|\d+D(?:S)?[\s\-_]|D\.?S[\s\-_]*N?[\s\-_]*0?\d+)|devoirs?\s*surveill[eé]s?|contr[oô]le|contole|\bdev(?:oir)?\s*0?\d+/iu', $combined)) {
            return 'devoir';
        }
        if (preg_match('/test[\s\-_]*diagnostique/iu', $combined)) {
            return 'test_diag';
        }
        if (preg_match('/(exercice|exo|\bserie\b|s[eé]rie)/iu', $combined)) {
            return 'exercices';
        }

        return 'cours';
    }

    public function detectTopic(string $text, string $levelCode): string
    {
        $h = mb_strtolower($text);

        // Collège-safe & Lycée-specific matching order
        if (preg_match('/(complexe)/iu', $h) && in_array($levelCode, ['2BACSM', '2BACSX'], true)) {
            return 'complexes';
        }
        if (preg_match('/(diff[eé]rentiel)/iu', $h) && str_starts_with($levelCode, '2BAC')) {
            return 'equations_differentielles';
        }
        if (preg_match('/(int[eé]gral|primitive)/iu', $h) && str_starts_with($levelCode, '2BAC')) {
            return 'primitives_integrales';
        }
        if (preg_match('/(logarithm)/iu', $h) && str_starts_with($levelCode, '2BAC')) {
            return 'logarithmes';
        }
        if (preg_match('/(exponentiel)/iu', $h) && str_starts_with($levelCode, '2BAC')) {
            return 'exponentielles';
        }
        if (preg_match('/(suite)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'suites_numeriques';
        }
        if (preg_match('/(probabilit|d[eé]nombrement|denombrement)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'denombrement_probabilites';
        }
        if (preg_match('/(statistique)/iu', $h)) {
            return 'statistiques';
        }
        if (preg_match('/(proportionnalit|pourcentage|[eé]chelle)/iu', $h)) {
            return 'proportionnalite';
        }
        if (preg_match('/(logique|quantificateur|r[eé]currence)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'logique_raisonnement';
        }
        if (preg_match('/(structure|groupe|anneau|corps|matrice|espace vectoriel)/iu', $h) && $levelCode === '2BACSM') {
            return 'structures_algebriques';
        }
        if (preg_match('/(arithm[eé]tiq|divisibilit|pgcd|ppcm|congruence|ensemble\s*in)/iu', $h)) {
            return $levelCode === 'TCS' ? 'arithmetique_tc' : 'arithmetique_z';
        }
        if (preg_match('/(application|injection|surjection|bijection)/iu', $h) && str_starts_with($levelCode, '1BAC')) {
            return 'ensembles_applications';
        }
        if (preg_match('/(ensemble.*nombre|\bn\s*z\s*d\s*q\s*r\b)/iu', $h) && $levelCode === 'TCS') {
            return 'ensembles_nombres_tc';
        }
        if (preg_match('/(limite|continuit|tvi|valeurs interm[eé]diaires)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'limites_continuite';
        }
        if (preg_match('/(d[eé]riv|[eé]tude\s+de\s*fonction|etude\s+des?\s*fonction|branche|concavit|taf|rolle)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'derivation_etude_fonctions';
        }
        if (preg_match('/(lin[eé]aire|affine)/iu', $h)) {
            return 'fonctions_lineaires_affines';
        }
        if (preg_match('/(fonction)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC'], true)) {
            return $levelCode === '3AC' ? 'fonctions_lineaires_affines' : 'generalites_fonctions';
        }
        if (preg_match('/(prisme|cylindre|pyramide|c[oô]ne|sph[eè]re|espace|solide)/iu', $h)) {
            return 'geometrie_espace';
        }
        if (preg_match('/(barycentre)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'barycentre';
        }
        if (preg_match('/(produit\s+scalaire|scalaire)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'produit_scalaire';
        }
        if (preg_match('/(trigonom|cosinus|sinus|tangente)/iu', $h) && $levelCode !== '1AC') {
            return 'trigonometrie';
        }
        if (preg_match('/(thal[eè]s|semblable|isom[eé]trique|angle\s+inscrit)/iu', $h) && $levelCode === '3AC') {
            return 'thales_triangles_3ac';
        }
        if (preg_match('/(pythagore)/iu', $h) && in_array($levelCode, ['2AC', '3AC'], true)) {
            return 'pythagore';
        }
        if (preg_match('/(vecteur|translation|homoth[eé]tie|projection)/iu', $h) && $levelCode !== '1AC') {
            return 'vecteurs_translation';
        }
        if (preg_match('/(sym[eé]trie|rotation)/iu', $h)) {
            return 'symetrie_transformations';
        }
        if (preg_match('/(rep[eè]re|droite\s+gradu|[eé]quation.*droite|droite\s+dans\s+le\s+plan)/iu', $h)) {
            return 'droite_repere';
        }
        if (preg_match('/(parall[eé]logramme|quadrilat|s[eé]cante|cercle)/iu', $h)) {
            return 'parallelogramme_cercle';
        }
        if (preg_match('/(angle|triangle|m[eé]diatrice|bissectrice|hauteur|p[eé]rim[eè]tre|aire|geometrie|g[eé]om[eé]trie)/iu', $h)) {
            return 'geometrie_triangles_angles';
        }
        if (preg_match('/(racine\s+carr[eé]|radical)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC'], true)) {
            return 'racines_carrees';
        }
        if (preg_match('/(polyn[oô]me|second\s+degr[eé]|trin[oô]me|discriminant)/iu', $h) && ! in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return 'second_degre_polynomes';
        }
        if (preg_match('/(ordre|encadrement|intervalle|valeur\s+absolue)/iu', $h) && $levelCode !== '1AC') {
            return 'ordre_operations';
        }
        if (preg_match('/(syst[eè]me)/iu', $h) && $levelCode !== '1AC') {
            return 'systemes_equations';
        }
        if (preg_match('/([eé]quation|in[eé]quation)/iu', $h)) {
            return in_array($levelCode, ['1AC', '2AC', '3AC'], true) ? 'equations_college' : 'second_degre_polynomes';
        }
        if (preg_match('/(litt[eé]ral|d[eé]veloppement|developpement|factorisation|identit[eé])/iu', $h)) {
            return 'calcul_litteral';
        }
        if (preg_match('/(puissance)/iu', $h)) {
            return 'puissances';
        }
        if (preg_match('/(fraction|rationnel)/iu', $h)) {
            return 'fractions_rationnels';
        }
        if (preg_match('/(relatif)/iu', $h)) {
            return 'nombres_relatifs';
        }
        if (preg_match('/(entier|d[eé]cimaux|decimaux|op[eé]ration|priorit|calcul\s+num[eé]rique)/iu', $h)) {
            return 'operations_decimaux';
        }

        return 'general_level';
    }

    protected function buildPresentationParagraph(
        string $docType,
        bool $isCorrige,
        string $cleanTitle,
        string $cleanChapter,
        string $levelName,
        string $levelCode,
        string $levelCycle,
        string $topicFocus,
        int $vIntro,
        int $vBridge
    ): string {
        $solutionClause = $isCorrige ? ' avec éléments de correction détaillés' : '';

        if ($docType === 'examen_national') {
            $openers = [
                "Ce sujet d'examen national de mathématiques (<strong>{$cleanTitle}</strong>{$solutionClause}) s'adresse aux élèves de <strong>{$levelName} ({$levelCode})</strong> préparant l'épreuve terminale du Baccalauréat marocain BIOF.",
                "Destiné aux candidats de la filière <strong>{$levelName} ({$levelCode})</strong>, le document PDF <strong>{$cleanTitle}</strong>{$solutionClause} reproduit fidèlement la structure et le barème de l'épreuve officielle du Baccalauréat.",
                "Cette ressource d'évaluation (<strong>{$cleanTitle}</strong>{$solutionClause}) accompagne les bacheliers de <strong>{$levelName} ({$levelCode})</strong> dans leur préparation finale aux épreuves nationales de mathématiques.",
                "Conçu pour un entraînement en conditions réelles d'examen en <strong>{$levelName} ({$levelCode})</strong>, ce support PDF regroupe l'énoncé complet de <strong>{$cleanTitle}</strong>{$solutionClause}.",
                "Pour consolider la préparation annuelle en <strong>{$levelName} ({$levelCode})</strong>, ce fichier PDF présente le sujet d'examen <strong>{$cleanTitle}</strong>{$solutionClause} conforme au cadre référentiel national.",
            ];
        } elseif ($docType === 'examen_regional' || $docType === 'examen_local') {
            $examLabel = $docType === 'examen_regional' ? "d'examen régional normalisé" : "d'examen local normalisé";
            $openers = [
                "Ce modèle {$examLabel} (<strong>{$cleanTitle}</strong>{$solutionClause}) est conçu pour les élèves de <strong>{$levelName} ({$levelCode})</strong> du cycle <strong>{$levelCycle}</strong> souhaitant réussir leur épreuve certifiante.",
                "Adapté au cadre référentiel officiel de <strong>{$levelName} ({$levelCode})</strong>, ce sujet {$examLabel} en PDF (<strong>{$cleanTitle}</strong>{$solutionClause}) balaie les compétences fondamentales du programme BIOF.",
                "Cette fiche PDF d'entraînement (<strong>{$cleanTitle}</strong>{$solutionClause}) permet aux apprenants de <strong>{$levelName} ({$levelCode})</strong> de s'exercer efficacement avant le jour de l'évaluation normalisée.",
                "Préparez méthodiquement l'épreuve {$examLabel} en <strong>{$levelName} ({$levelCode})</strong> à l'aide de ce support complet intitulé <strong>{$cleanTitle}</strong>{$solutionClause}.",
                "Mis à disposition des classes de <strong>{$levelName} ({$levelCode})</strong>, ce sujet {$examLabel} (<strong>{$cleanTitle}</strong>{$solutionClause}) mobilise les principaux chapitres étudiés durant la période.",
            ];
        } elseif (in_array($docType, ['devoir', 'dm', 'test_diag'], true)) {
            $evalLabel = $docType === 'dm' ? 'devoir libre de recherche à la maison' : ($docType === 'test_diag' ? 'test diagnostique des prérequis' : 'devoir surveillé de contrôle continu');
            $openers = [
                "Ce {$evalLabel} en PDF (<strong>{$cleanTitle}</strong>{$solutionClause}) accompagne les élèves de <strong>{$levelName} ({$levelCode})</strong> dans la préparation rigoureuse de leurs évaluations écrites.",
                "Calibré selon la progression officielle du programme marocain BIOF de <strong>{$levelName} ({$levelCode})</strong>, ce {$evalLabel} (<strong>{$cleanTitle}</strong>{$solutionClause}) permet de vérifier la solidité des acquis.",
                "Destiné au niveau <strong>{$levelName} ({$levelCode})</strong>, le support <strong>{$cleanTitle}</strong>{$solutionClause} propose un {$evalLabel} structuré pour s'entraîner à gérer le temps et la rédaction.",
                "Cette fiche d'évaluation PDF (<strong>{$cleanTitle}</strong>{$solutionClause}) offre aux élèves du cycle <strong>{$levelCycle}</strong> (<strong>{$levelCode}</strong>) un {$evalLabel} fidèle aux attentes des contrôles en classe.",
                "Pour réussir les échéances du semestre en <strong>{$levelName} ({$levelCode})</strong>, ce {$evalLabel} intitulé <strong>{$cleanTitle}</strong>{$solutionClause} rassemble des exercices progressifs et ciblés.",
            ];
        } elseif ($docType === 'exercices') {
            $openers = [
                "Cette série d'exercices PDF consacrée à <strong>{$cleanChapter}</strong> (<strong>{$cleanTitle}</strong>{$solutionClause}) est élaborée pour les élèves de <strong>{$levelName} ({$levelCode})</strong> du cursus marocain BIOF.",
                "Dédiée à la pratique régulière en <strong>{$levelName} ({$levelCode})</strong>, cette fiche d'entraînement en PDF (<strong>{$cleanTitle}</strong>{$solutionClause}) permet d'approfondir méthodiquement le chapitre <strong>{$cleanChapter}</strong>.",
                "Conçue pour passer de la théorie à l'application sur l'unité <strong>{$cleanChapter}</strong>, cette série d'exercices PDF (<strong>{$cleanTitle}</strong>{$solutionClause}) accompagne la progression des classes de <strong>{$levelName} ({$levelCode})</strong>.",
                "Ce support d'entraînement PDF intitulé <strong>{$cleanTitle}</strong>{$solutionClause} propose aux élèves de <strong>{$levelName} ({$levelCode})</strong> des exercices gradués couvrant l'essentiel du chapitre <strong>{$cleanChapter}</strong>.",
                "Afin de consolider les automatismes opératoires et démonstratifs en <strong>{$levelName} ({$levelCode})</strong>, cette série PDF (<strong>{$cleanTitle}</strong>{$solutionClause}) cible les questions classiques portant sur <strong>{$cleanChapter}</strong>.",
            ];
        } else {
            $openers = [
                "Ce support de cours PDF consacré au chapitre <strong>{$cleanChapter}</strong> (<strong>{$cleanTitle}</strong>) s'adresse aux élèves de <strong>{$levelName} ({$levelCode})</strong> suivant le programme marocain BIOF.",
                "Structuré selon les orientations pédagogiques officielles du cycle <strong>{$levelCycle}</strong>, ce document PDF (<strong>{$cleanTitle}</strong>) présente de manière claire l'unité <strong>{$cleanChapter}</strong> en <strong>{$levelName} ({$levelCode})</strong>.",
                "Cette fiche pédagogique PDF dédiée à <strong>{$cleanChapter}</strong> (<strong>{$cleanTitle}</strong>) rassemble les définitions, propriétés et méthodes indispensables aux élèves de <strong>{$levelName} ({$levelCode})</strong>.",
                "Conçu pour faciliter l'assimilation du cours en <strong>{$levelName} ({$levelCode})</strong>, le support PDF <strong>{$cleanTitle}</strong> développe pas à pas les notions fondamentales du module <strong>{$cleanChapter}</strong>.",
                "Pour accompagner l'apprentissage en classe et les révisions personnelles en <strong>{$levelName} ({$levelCode})</strong>, ce document PDF (<strong>{$cleanTitle}</strong>) synthétise avec rigueur le chapitre <strong>{$cleanChapter}</strong>.",
            ];
        }

        $bridges = [
            $topicFocus . ' Ce travail régulier renforce la précision du raisonnement et la qualité de la rédaction mathématique attendue lors des contrôles.',
            $topicFocus . ' L\'organisation progressive du document aide l\'élève à relier chaque propriété théorique à ses applications directes en exercice.',
            $topicFocus . ' La maîtrise de ces outils constitue un socle essentiel pour aborder sereinement les devoirs surveillés et la suite du programme annuel.',
            $topicFocus . ' Chaque notion y est abordée avec un souci de clarté afin de développer l\'autonomie de réflexion et la rigueur de justification.',
            $topicFocus . ' Cette approche méthodique permet de fixer durablement les formules clés tout en évitant les confusions classiques le jour de l\'évaluation.',
        ];

        return $openers[$vIntro] . ' ' . $bridges[$vBridge];
    }

    protected function getLevelContextSentences(string $levelCode, string $levelName, string $cleanChapter, string $docType): array
    {
        if (in_array($levelCode, ['1AC', '2AC', '3AC'], true)) {
            return [
                "En classe de <strong>{$levelName}</strong>, nous recommandons de rédiger chaque étape sur un cahier d'entraînement avant de vérifier la cohérence finale du résultat.",
                "Ce support imprimable en PDF facilite une révision autonome à la maison afin de consolider les bases acquises au collège sur <strong>{$cleanChapter}</strong>.",
                "Une relecture attentive des définitions et exemples vus en classe permet de tirer le meilleur parti de ce document pédagogique en <strong>{$levelCode}</strong>.",
                "Travailler cette ressource par séquences de trente minutes favorise la mémorisation durable des règles opératoires et géométriques du programme BIOF.",
            ];
        }

        return [
            "Au cycle qualifiant en filière <strong>{$levelCode}</strong>, il est conseillé de refaire chaque démonstration par écrit afin d'affiner la rigueur argumentative exigée aux examens.",
            "Ce fichier PDF téléchargeable offre un support de révision synthétique idéal pour structurer vos fiches personnelles sur <strong>{$cleanChapter}</strong> tout au long du semestre.",
            "En travaillant ce document en temps limité, les élèves de <strong>{$levelName}</strong> développent la rapidité d'analyse indispensable aux épreuves écrites du programme BIOF.",
            "L'étude approfondie de ce chapitre consolide directement les méthodes analytiques et algébriques mobilisées dans les problèmes de synthèse en <strong>{$levelCode}</strong>.",
        ];
    }

    /**
     * Rich Moroccan BIOF Mathematics Knowledge Base mapped by topic & level.
     */
    protected function getTopicKnowledge(string $topic, string $levelCode, string $levelName, string $chapter): array
    {
        $is1AC = ($levelCode === '1AC');
        $is2AC = ($levelCode === '2AC');
        $is3AC = ($levelCode === '3AC');
        $isCollege = in_array($levelCode, ['1AC', '2AC', '3AC'], true);

        switch ($topic) {
            case 'operations_decimaux':
                return [
                    'focus' => 'Il consolide les règles de priorité opératoire sur les nombres entiers et décimaux positifs, avec ou sans parenthèses, ainsi que la distributivité simple.',
                    'notions' => [
                        '<strong>Enchaînement sans parenthèses :</strong> exécution des additions et soustractions de gauche à droite, et priorité absolue de la multiplication et de la division.',
                        '<strong>Expressions avec parenthèses :</strong> calcul prioritaire en commençant par les parenthèses les plus intérieures avant le reste de l\'expression.',
                        '<strong>Distributivité simple :</strong> transformation d\'un produit en somme ou différence à l\'aide de la relation k × (a + b) = k × a + k × b.',
                        '<strong>Vocabulaire des opérations :</strong> distinction précise entre somme, différence, produit, quotient, termes et facteurs d\'une expression numérique.',
                    ],
                    'tips' => [
                        '<strong>Respecter l\'ordre de lecture :</strong> ne jamais effectuer une addition avant une multiplication lorsqu\'aucune parenthèse ne l\'impose.',
                        '<strong>Présentation en colonne :</strong> écrire une seule étape par ligne en alignant les signes d\'égalité pour relire facilement chaque calcul.',
                    ],
                ];

            case 'fractions_rationnels':
                return [
                    'focus' => $is1AC
                        ? 'Il détaille la notion d\'écriture fractionnaire, l\'égalité de deux quotients, la simplification de fractions et les quatre opérations au programme de 1AC.'
                        : 'Il approfondit l\'ensemble des nombres rationnels, la gestion des signes d\'un quotient, la réduction au même dénominateur et les opérations complètes.',
                    'notions' => [
                        '<strong>Égalité et simplification :</strong> obtention d\'une fraction irréductible en divisant le numérateur et le dénominateur par un même diviseur commun non nul.',
                        '<strong>Comparaison et réduction :</strong> mise au même dénominateur positif afin de comparer, additionner ou soustraire deux écritures fractionnaires.',
                        '<strong>Multiplication de fractions :</strong> produit des numérateurs entre eux et des dénominateurs entre eux en simplifiant avant d\'effectuer les produits.',
                        $is1AC
                            ? '<strong>Applications concrètes :</strong> calcul d\'une fraction d\'une quantité donnée dans des situations concrètes de partage et de mesure.'
                            : '<strong>Inverse et quotient rationnel :</strong> division par un nombre rationnel non nul en multipliant la première fraction par l\'inverse de la seconde.',
                    ],
                    'tips' => [
                        '<strong>Simplifier avant de multiplier :</strong> décomposer les nombres pour simplifier les facteurs communs évite de manipuler de grands entiers sources d\'erreurs.',
                        '<strong>Attention à l\'addition :</strong> ne jamais additionner les dénominateurs entre eux ; seul le numérateur s\'additionne une fois le dénominateur commun établi.',
                    ],
                ];

            case 'nombres_relatifs':
                return [
                    'focus' => 'Il structure la découverte et la maîtrise des nombres décimaux relatifs : repérage sur une droite graduée, comparaison et règles des signes pour les quatre opérations.',
                    'notions' => [
                        '<strong>Droite graduée et distance à zéro :</strong> repérage par l\'abscisse d\'un point, définition de nombres opposés et comparaison de deux relatifs.',
                        '<strong>Addition et soustraction :</strong> somme de deux relatifs de même signe ou de signes contraires, et transformation d\'une soustraction en addition de l\'opposé.',
                        '<strong>Règle des signes du produit et du quotient :</strong> résultat positif pour deux nombres de même signe et négatif pour deux nombres de signes contraires.',
                        '<strong>Sommes algébriques :</strong> suppression méthodique des parenthèses et regroupement astucieux des termes positifs et des termes négatifs.',
                    ],
                    'tips' => [
                        '<strong>Ne pas confondre somme et produit :</strong> la phrase « moins par moins donne plus » s\'applique uniquement à la multiplication et à la division, jamais à l\'addition.',
                        '<strong>Comparer deux négatifs :</strong> entre deux nombres négatifs, le plus grand est toujours celui qui possède la plus petite distance à zéro.',
                    ],
                ];

            case 'puissances':
                return [
                    'focus' => $is1AC
                        ? 'Il introduit la notation puissance d\'un nombre relatif à exposant entier naturel, le signe d\'une puissance et les propriétés opératoires sur les puissances.'
                        : 'Il couvre les puissances à exposant entier relatif (positif ou négatif), les règles de calcul algébrique sur les exposants et la notation scientifique.',
                    'notions' => [
                        '<strong>Définition et signe :</strong> détermination du signe d\'une puissance à base négative selon la parité (paire ou impaire) de l\'exposant.',
                        '<strong>Produit et quotient de puissances :</strong> application des formules de même base ou de même exposant ainsi que de la puissance d\'une puissance.',
                        $is1AC
                            ? '<strong>Puissances de 10 :</strong> lecture rapide et utilisation des puissances positives de 10 dans la décomposition décimale des grands nombres.'
                            : '<strong>Exposants négatifs :</strong> interprétation de a exposant (-n) comme l\'inverse de a exposant n pour tout nombre non nul.',
                        '<strong>Écriture scientifique :</strong> expression d\'un nombre décimal sous la forme a × 10^n avec 1 ≤ |a| < 10 pour estimer des ordres de grandeur.',
                    ],
                    'tips' => [
                        '<strong>Rôle crucial des parenthèses :</strong> bien distinguer (-3)² qui vaut +9 et -3² qui vaut -9 car l\'exposant ne porte alors que sur le chiffre 3.',
                        '<strong>Opérations sans formule directe :</strong> il n\'existe pas de formule fusionnant une somme de puissances ; il faut calculer chaque terme ou factoriser.',
                    ],
                ];

            case 'calcul_litteral':
                return [
                    'focus' => $is1AC
                        ? 'Il initie les élèves de 1AC au calcul littéral : réduction d\'expressions algébriques, développement par distributivité et factorisation par un facteur commun.'
                        : 'Il approfondit la manipulation d\'expressions algébriques par le développement, la réduction ordonnée, la factorisation et l\'usage des identités remarquables.',
                    'notions' => [
                        '<strong>Simplification et réduction :</strong> regroupement des termes semblables de même partie littérale afin d\'obtenir une expression réduite et ordonnée.',
                        '<strong>Développement algébrique :</strong> suppression des parenthèses par distributivité simple ou double en gérant avec soin les signes précédant les parenthèses.',
                        '<strong>Factorisation par facteur commun :</strong> repérage d\'un facteur numérique ou littéral commun à tous les termes pour transformer une somme en produit.',
                        $is1AC
                            ? '<strong>Substitution numérique :</strong> calcul de la valeur d\'une expression littérale lorsqu\'on remplace la lettre par un nombre décimal ou relatif donné.'
                            : '<strong>Identités remarquables :</strong> utilisation dans les deux sens (développement et factorisation) du carré d\'une somme, d\'une différence et de (a - b)(a + b).',
                    ],
                    'tips' => [
                        '<strong>Signe moins devant une parenthèse :</strong> supprimer un signe moins précédant une parenthèse oblige à changer le signe de chacun des termes situés à l\'intérieur.',
                        '<strong>Contrôle rapide par valeur test :</strong> tester l\'expression de départ et l\'expression finale avec x = 2 permet de détecter immédiatement une erreur de calcul.',
                    ],
                ];

            case 'racines_carrees':
                return [
                    'focus' => 'Il traite la définition de la racine carrée d\'un réel positif, les règles de produit et de quotient des radicaux ainsi que la suppression du radical au dénominateur.',
                    'notions' => [
                        '<strong>Définition fondamentale :</strong> pour tout réel positif a, la racine carrée de a désigne l\'unique nombre positif dont le carré est égal à a.',
                        '<strong>Opérations sur les radicaux :</strong> simplification d\'expressions sous la forme a√b en extrayant les carrés parfaits grâce aux propriétés du produit et du quotient.',
                        '<strong>Expression conjuguée :</strong> multiplication du numérateur et du dénominateur par le conjugué afin de rendre rationnel le dénominateur d\'un quotient.',
                        '<strong>Équation x² = a :</strong> discussion complète du nombre de solutions réelles selon que la constante a est strictement positive, nulle ou négative.',
                    ],
                    'tips' => [
                        '<strong>Erreur classique sur la somme :</strong> la racine carrée d\'une somme √(a + b) n\'est jamais égale à √a + √b lorsque les deux termes sont non nuls.',
                        '<strong>Oubli de la solution négative :</strong> lorsque a > 0, l\'équation x² = a admet deux solutions opposées √a et -√a, et non une seule.',
                    ],
                ];

            case 'equations_college':
                return [
                    'focus' => $is3AC
                        ? 'Il développe la résolution méthodique des équations et inéquations du premier degré à une inconnue, les équations-produits nuls et la mise en équation de problèmes.'
                        : 'Il enseigne la méthode de résolution pas à pas des équations du premier degré à une inconnue et la traduction algébrique de problèmes concrets.',
                    'notions' => [
                        '<strong>Propriétés des égalités :</strong> transposition des termes d\'un membre à l\'autre et isolation progressive de l\'inconnue sans modifier l\'ensemble des solutions.',
                        $is3AC
                            ? '<strong>Équations-produits nuls :</strong> application de la règle fondamentale selon laquelle un produit de facteurs est nul si et seulement si l\'un des facteurs est nul.'
                            : '<strong>Équations avec fractions ou parenthèses :</strong> développement préalable ou réduction au même dénominateur pour se ramener à la forme ax = b.',
                        $is3AC
                            ? '<strong>Inéquations et représentation :</strong> résolution d\'inégalités du premier degré et hachurage précis de l\'ensemble des solutions sur une droite graduée.'
                            : '<strong>Vérification de la solution :</strong> remplacement de l\'inconnue dans les deux membres de l\'équation initiale pour valider l\'exactitude du résultat.',
                        '<strong>Modélisation d\'un problème :</strong> quatre étapes structurées : choix de l\'inconnue, mise en équation, résolution algébrique et conclusion rédigée.',
                    ],
                    'tips' => [
                        $is3AC
                            ? '<strong>Sens de l\'inégalité :</strong> diviser ou multiplier les deux membres d\'une inéquation par un nombre strictement négatif impose d\'inverser le sens du symbole.'
                            : '<strong>Changement de membre :</strong> tout terme déplacé d\'un membre à l\'autre d\'une égalité change obligatoirement de signe opératoire.',
                        '<strong>Cohérence avec l\'énoncé :</strong> dans un problème géométrique ou concret, vérifier que la valeur trouvée est positive lorsqu\'elle représente une longueur ou un âge.',
                    ],
                ];

            case 'second_degre_polynomes':
                return [
                    'focus' => 'Il couvre l\'étude des polynômes, la division euclidienne par (x - a) et la résolution complète des équations et inéquations du second degré à l\'aide du discriminant.',
                    'notions' => [
                        '<strong>Racines et factorisation d\'un polynôme :</strong> critère de divisibilité par (x - α) lorsqu\'un réel α annule le polynôme et identification des coefficients.',
                        '<strong>Discriminant Δ = b² - 4ac :</strong> discussion de l\'existence et du calcul des racines réelles d\'un trinôme ax² + bx + c ainsi que sa forme canonique.',
                        '<strong>Tableau de signes du trinôme :</strong> détermination du signe de ax² + bx + c sur R (signe de a à l\'extérieur des racines éventuelles) pour résoudre les inéquations.',
                        '<strong>Somme et produit des racines :</strong> exploitation des relations S = -b/a et P = c/a pour trouver rapidement une seconde racine à partir d\'une racine évidente.',
                    ],
                    'tips' => [
                        '<strong>Vérifier le coefficient dominant :</strong> s\'assurer que a est non nul avant d\'appliquer les formules du second degré, surtout en présence d\'un paramètre.',
                        '<strong>Signe de c et parenthèses :</strong> dans le calcul de b² - 4ac, placer systématiquement b et c entre parenthèses lorsqu\'ils sont négatifs.',
                    ],
                ];

            case 'ordre_operations':
                return [
                    'focus' => 'Il formalise les règles de comparaison de deux nombres, la compatibilité de l\'ordre avec les opérations, les techniques d\'encadrement et les intervalles.',
                    'notions' => [
                        '<strong>Comparaison par étude du signe :</strong> étude du signe de la différence a - b (par factorisation ou mise au même dénominateur) pour comparer a et b.',
                        '<strong>Encadrement d\'une somme et d\'une différence :</strong> encadrement de a - b en commençant impérativement par encadrer l\'opposé -b avant d\'additionner membre à membre.',
                        '<strong>Encadrement d\'un produit et d\'un inverse :</strong> précautions sur la stricte positivité des bornes avant de multiplier deux encadrements ou de passer à l\'inverse.',
                        $isCollege
                            ? '<strong>Applications géométriques et approximations :</strong> encadrement de périmètres, d\'aires et détermination d\'approximations décimales d\'un nombre réel.'
                            : '<strong>Valeur absolue et intervalles :</strong> interprétation de |x - a| ≤ r en termes de distance sur la droite réelle, d\'intervalle centré et d\'encadrement.',
                    ],
                    'tips' => [
                        '<strong>Interdiction de soustraire membre à membre :</strong> on ne soustrait jamais deux inégalités de même sens ; on encadre d\'abord -b puis on additionne à a.',
                        '<strong>Passage au carré ou à l\'inverse :</strong> élever au carré deux nombres négatifs ou prendre l\'inverse de deux nombres de même signe inverse l\'ordre des bornes.',
                    ],
                ];

            case 'systemes_equations':
                return [
                    'focus' => 'Il présente les méthodes algébriques et graphiques de résolution des systèmes linéaires de deux équations du premier degré à deux inconnues.',
                    'notions' => [
                        '<strong>Méthode de substitution :</strong> expression d\'une inconnue en fonction de l\'autre dans la première équation puis remplacement dans la seconde.',
                        '<strong>Combinaison linéaire :</strong> multiplication judicieuse des lignes afin d\'éliminer directement l\'une des deux inconnues par addition membre à membre.',
                        '<strong>Interprétation graphique :</strong> lecture du couple solution comme coordonnées du point d\'intersection de deux droites dans un repère du plan.',
                        '<strong>Mise en système de problèmes :</strong> traduction d\'un énoncé comportant deux grandeurs inconnues en deux relations indépendantes.',
                    ],
                    'tips' => [
                        '<strong>Exprimer le couple dans le bon ordre :</strong> noter clairement l\'ensemble solution sous la forme d\'un couple ordonné S = {(x ; y)} sans inverser les deux valeurs.',
                        '<strong>Double vérification finale :</strong> tester les valeurs trouvées dans chacune des deux équations initiales du système, car une seule ne suffit pas.',
                    ],
                ];

            case 'ensembles_nombres_tc':
            case 'arithmetique_tc':
                return [
                    'focus' => 'Il consolide au Tronc Commun Sciences la hiérarchie des ensembles de nombres (N, Z, D, Q, R) ainsi que l\'arithmétique fondamentale dans l\'ensemble N.',
                    'notions' => [
                        '<strong>Inclusions des ensembles :</strong> distinction précise entre entiers naturels, relatifs, décimaux, rationnels et irrationnels composant l\'ensemble R.',
                        '<strong>Parité et divisibilité dans N :</strong> écriture algébrique d\'un entier pair (2k) ou impair (2k + 1) et critères de divisibilité dans les démonstrations.',
                        '<strong>Nombres premiers :</strong> test de primalité d\'un entier naturel et décomposition unique en produit de facteurs premiers.',
                        '<strong>Calcul du PGCD et du PPCM :</strong> utilisation des décompositions premières pour simplifier des fractions et résoudre des problèmes arithmétiques.',
                    ],
                    'tips' => [
                        '<strong>Nature exacte d\'un nombre :</strong> toujours simplifier complètement une expression (racines ou fractions) avant de conclure sur le plus petit ensemble auquel elle appartient.',
                        '<strong>Étude de parité :</strong> penser à factoriser une expression du type n(n + 1) comme produit de deux entiers consécutifs, qui est nécessairement pair.',
                    ],
                ];

            case 'logique_raisonnement':
                return [
                    'focus' => 'Il pose les fondations rigoureuses du raisonnement mathématique en 1ère Bac : calcul propositionnel, quantificateurs et grandes méthodes de démonstration.',
                    'notions' => [
                        '<strong>Propositions et connecteurs :</strong> tables de vérité de la négation, conjonction, disjonction, implication (P ⇒ Q) et équivalence logique (P ⇔ Q).',
                        '<strong>Quantificateurs ∀ et ∃ :</strong> écriture symbolique d\'énoncés mathématiques et règles strictes de négation de propositions quantifiées.',
                        '<strong>Modes de raisonnement :</strong> maîtrise du raisonnement par contraposée, par disjonction des cas, par contre-exemple et par l\'absurde.',
                        '<strong>Raisonnement par récurrence :</strong> rédaction complète en trois étapes : initialisation au premier rang, hérédité rigoureuse et conclusion.',
                    ],
                    'tips' => [
                        '<strong>Négation d\'une implication :</strong> la négation de (P ⇒ Q) n\'est pas une implication mais la proposition (P et non Q), très utile pour un raisonnement par l\'absurde.',
                        '<strong>Ordre des quantificateurs :</strong> ne jamais permuter un quantificateur universel ∀ et un quantificateur existentiel ∃ car cela modifie totalement le sens de l\'énoncé.',
                    ],
                ];

            case 'ensembles_applications':
                return [
                    'focus' => 'Il développe le langage ensembliste et l\'étude structurelle des applications : opérations sur les parties d\'un ensemble, injectivité, surjectivité et bijectivité.',
                    'notions' => [
                        '<strong>Opérations ensemblistes :</strong> inclusion, égalité par double inclusion, réunion, intersection, complémentaire, différence et lois de Morgan.',
                        '<strong>Image directe et réciproque :</strong> détermination de f(A) et f⁻¹(B) pour des parties d\'ensembles à partir de la définition analytique de l\'application.',
                        '<strong>Injection et surjection :</strong> caractérisation d\'une application injective et d\'une application surjective selon les ensembles de départ et d\'arrivée.',
                        '<strong>Bijection et réciproque :</strong> démonstration de l\'existence et expression explicite de l\'application réciproque f⁻¹ lorsque f est bijective.',
                    ],
                    'tips' => [
                        '<strong>Rôle des ensembles de départ et d\'arrivée :</strong> une même formule algébrique peut être bijective ou non selon le choix des ensembles E et F.',
                        '<strong>Prouver l\'égalité de deux ensembles :</strong> procéder méthodiquement par double inclusion (A ⊂ B puis B ⊂ A) ou par chaîne d\'équivalences soigneusement justifiées.',
                    ],
                ];

            case 'arithmetique_z':
                return [
                    'focus' => 'Il explore en profondeur l\'arithmétique dans Z en filière Sciences Mathématiques : division euclidienne, théorèmes de Bézout et de Gauss et congruences.',
                    'notions' => [
                        '<strong>Division euclidienne et algorithme d\'Euclide :</strong> unicité du couple (quotient, reste) avec 0 ≤ r < |b| et détermination rapide du PGCD.',
                        '<strong>Congruences modulo n :</strong> compatibilité avec l\'addition, la multiplication et les puissances pour étudier les restes et la divisibilité.',
                        '<strong>Théorèmes de Bézout et de Gauss :</strong> caractérisation des entiers premiers entre eux et résolution complète des équations diophantiennes ax + by = c.',
                        '<strong>Nombres premiers et théorème de Fermat :</strong> décomposition primaire dans Z et utilisation du petit théorème de Fermat dans les calculs modulaires.',
                    ],
                    'tips' => [
                        '<strong>Condition du théorème de Gauss :</strong> avant de conclure que a divise c à partir de a divise bc, vérifier et énoncer explicitement que PGCD(a, b) = 1.',
                        '<strong>Division dans les congruences :</strong> on ne peut pas simplifier directement ac ≡ bc [n] par c sans vérifier que c et le module n sont premiers entre eux.',
                    ],
                ];

            case 'structures_algebriques':
                return [
                    'focus' => 'Il aborde au niveau 2ème Bac Sciences Mathématiques les structures algébriques abstraites : lois de composition interne, groupes, anneaux, corps et espaces vectoriels.',
                    'notions' => [
                        '<strong>Loi de composition interne :</strong> vérification de la stabilité d\'une partie, de l\'associativité, de la commutativité, de l\'élément neutre et des symétriques.',
                        '<strong>Groupes et morphismes :</strong> caractérisation d\'un sous-groupe et transfert des propriétés algébriques par morphisme ou isomorphisme de groupes.',
                        '<strong>Anneaux et corps :</strong> distributivité d\'une seconde loi par rapport à la première, intégrité d\'un anneau et structure de corps commutatif.',
                        '<strong>Espaces vectoriels et matrices :</strong> combinaisons linéaires, familles libres et génératrices, bases, dimension et calcul matriciel.',
                    ],
                    'tips' => [
                        '<strong>Vérifier la non-vacuité :</strong> pour montrer que H est un sous-groupe ou un sous-espace vectoriel, toujours commencer par justifier que l\'élément neutre appartient à H.',
                        '<strong>Non-commutativité matricielle :</strong> dans un anneau de matrices carrées, le produit M × N diffère généralement de N × M ; les identités usuelles exigent la commutation.',
                    ],
                ];

            case 'proportionnalite':
                return [
                    'focus' => 'Il met en œuvre les situations de proportionnalité : coefficient de proportionnalité, produit en croix, pourcentages, échelles et vitesses moyennes.',
                    'notions' => [
                        '<strong>Tableau de proportionnalité :</strong> reconnaissance d\'une situation proportionnelle par la constance des quotients entre deux lignes de grandeurs.',
                        '<strong>Quatrième proportionnelle :</strong> calcul d\'une valeur manquante par passage à l\'unité, linéarité des colonnes ou égalité des produits en croix.',
                        '<strong>Pourcentages et variations :</strong> application d\'un taux de pourcentage, calcul d\'une remise ou d\'une augmentation et détermination d\'une proportion.',
                        '<strong>Échelle et mouvement uniforme :</strong> conversion cohérente des unités pour utiliser une échelle de plan ou la relation vitesse-distance-durée.',
                    ],
                    'tips' => [
                        '<strong>Homogénéité des unités :</strong> convertir systématiquement les longueurs ou les durées dans la même unité avant de dresser un tableau de proportionnalité.',
                        '<strong>Vérifier la proportionnalité :</strong> toutes les grandeurs qui augmentent ensemble ne sont pas proportionnelles ; seul un quotient constant le garantit.',
                    ],
                ];

            case 'fonctions_lineaires_affines':
                return [
                    'focus' => 'Il étudie au collège les fonctions linéaires f(x) = ax et les fonctions affines g(x) = ax + b, tant du point de vue algébrique que graphique dans un repère.',
                    'notions' => [
                        '<strong>Images et antécédents :</strong> calcul direct de l\'image d\'un nombre et résolution d\'une équation pour déterminer l\'antécédent d\'un réel donné.',
                        '<strong>Coefficient directeur a :</strong> détermination algébrique du taux d\'accroissement a = (f(x₂) - f(x₁)) / (x₂ - x₁) à partir de deux valeurs distinctes.',
                        '<strong>Ordonnée à l\'origine b :</strong> calcul de la constante b dans une fonction affine et cas particulier où b = 0 (fonction linéaire associée à la proportionnalité).',
                        '<strong>Représentation graphique :</strong> tracé précis d\'une droite dans un repère orthogonal à l\'aide de deux points bien choisis et lecture graphique.',
                    ],
                    'tips' => [
                        '<strong>Ne pas inverser image et antécédent :</strong> l\'image de x se lit sur l\'axe des ordonnées, tandis que l\'antécédent se lit sur l\'axe des abscisses.',
                        '<strong>Ordre des coordonnées dans la pente :</strong> conserver exactement le même ordre des points au numérateur et au dénominateur lors du calcul de a.',
                    ],
                ];

            case 'generalites_fonctions':
                return [
                    'focus' => 'Il rassemble les outils fondamentaux d\'étude d\'une fonction numérique : ensemble de définition, parité, monotonie, extremums et comparaison graphique.',
                    'notions' => [
                        '<strong>Ensemble de définition Df :</strong> détermination des conditions d\'existence (dénominateurs non nuls et expressions sous radical positives ou nulles).',
                        '<strong>Parité d\'une fonction :</strong> étude de la symétrie de Df par rapport à 0 et comparaison de f(-x) avec f(x) pour en déduire les symétries de la courbe.',
                        '<strong>Variations et taux d\'accroissement :</strong> étude du signe du taux de variation sur un intervalle pour dresser le tableau de variations de f.',
                        '<strong>Extremums et interprétation graphique :</strong> caractérisation d\'un maximum ou d\'un minimum et résolution graphique d\'équations f(x) = g(x) ou d\'inéquations.',
                    ],
                    'tips' => [
                        '<strong>Première condition de parité :</strong> ne jamais calculer f(-x) sans avoir préalablement vérifié que pour tout x ∈ Df, l\'opposé -x appartient aussi à Df.',
                        '<strong>Lecture d\'inéquations graphiques :</strong> résoudre f(x) ≥ g(x) revient à lire les abscisses des points où la courbe Cf est située au-dessus de Cg.',
                    ],
                ];

            case 'limites_continuite':
                return [
                    'focus' => 'Il approfondit l\'analyse des limites de fonctions, la continuité en un point et sur un intervalle, le théorème des valeurs intermédiaires et la fonction réciproque.',
                    'notions' => [
                        '<strong>Calcul de limites et formes indéterminées :</strong> factorisation par le terme prépondérant, multiplication par l\'expression conjuguée et taux d\'accroissement.',
                        '<strong>Continuité ponctuelle et sur un intervalle :</strong> étude de la continuité à gauche et à droite en un point et image d\'un intervalle ou d\'un segment.',
                        '<strong>Théorème des valeurs intermédiaires (TVI) :</strong> justification de l\'existence et de l\'unicité d\'une solution α dans un intervalle avec encadrement par dichotomie.',
                        '<strong>Fonction réciproque f⁻¹ :</strong> conditions de continuité et de stricte monotonie garantissant la bijection, propriétés de f⁻¹ et symétrie par rapport à y = x.',
                    ],
                    'tips' => [
                        '<strong>Hypothèses complètes du TVI :</strong> citer systématiquement les trois arguments exigés au Baccalauréat : continuité, stricte monotonie (pour l\'unicité) et signe du produit aux bornes.',
                        '<strong>Extraction d\'un carré sous racine :</strong> au voisinage de -∞, se souvenir que √(x²) = |x| = -x afin d\'éviter une erreur de signe fatale dans la limite.',
                    ],
                ];

            case 'derivation_etude_fonctions':
                return [
                    'focus' => 'Il couvre la dérivabilité d\'une fonction numérique, ses interprétations géométriques, le théorème des accroissements finis et le plan complet d\'étude d\'une fonction.',
                    'notions' => [
                        '<strong>Dérivabilité en un point :</strong> calcul de la limite du taux d\'accroissement, équation de la tangente et interprétation d\'une demi-tangente verticale (point anguleux ou rebroussement).',
                        '<strong>Opérations sur les fonctions dérivables :</strong> dérivation d\'un produit, d\'un quotient, d\'une fonction composée, d\'une puissance rationnelle et de la fonction réciproque.',
                        '<strong>Sens de variation et concavité :</strong> étude rigoureuse du signe de f\'(x) pour les variations et de f\'\'(x) pour la concavité et les points d\'inflexion.',
                        '<strong>Branches infinies et représentation :</strong> détermination des asymptotes horizontales, verticales ou obliques et des branches paraboliques avant le tracé de Cf.',
                    ],
                    'tips' => [
                        '<strong>Dérivabilité d\'une racine en une borne :</strong> ne pas appliquer aveuglément la formule de dérivation de √u en un point où u s\'annule ; revenir à la définition par la limite.',
                        '<strong>Cohérence globale du tableau :</strong> toujours confronter le sens des flèches de variation avec les limites calculées aux bornes du domaine de définition.',
                    ],
                ];

            case 'suites_numeriques':
                return [
                    'focus' => 'Il développe l\'étude complète des suites numériques : suites arithmétiques et géométriques, monotonie, raisonnement par récurrence et convergence.',
                    'notions' => [
                        '<strong>Suites de référence :</strong> terme général en fonction de n et calcul de la somme de termes consécutifs d\'une suite arithmétique ou géométrique.',
                        '<strong>Monotonie et encadrement :</strong> étude du signe de u(n+1) - u(n) et démonstration par récurrence qu\'une suite est majorée ou minorée.',
                        '<strong>Critères de convergence :</strong> théorème de la convergence monotone, gendarmes (encadrement) et limites des suites géométriques q^n selon la valeur de q.',
                        '<strong>Suites récurrentes u(n+1) = f(u(n)) :</strong> utilisation d\'une suite auxiliaire ou de la continuité de f sur un intervalle stable I pour déterminer la limite finie.',
                    ],
                    'tips' => [
                        '<strong>Nombre exact de termes d\'une somme :</strong> entre les indices p et n inclus, une somme comporte (n - p + 1) termes, et non (n - p) termes.',
                        '<strong>Suite récurrente et limite :</strong> avant de résoudre f(l) = l, prouver d\'abord que la suite converge, que I est stable par f et que f est continue sur I.',
                    ],
                ];

            case 'logarithmes':
                return [
                    'focus' => 'Il étudie au niveau 2ème Bac la fonction logarithme népérien ln (et logarithme décimal) : propriétés algébriques, équations, limites de référence et études de fonctions.',
                    'notions' => [
                        '<strong>Définition et propriétés algébriques :</strong> transformation d\'un produit en somme ln(ab) = ln(a) + ln(b) sur ]0, +∞[, dérivée 1/x et stricte croissance.',
                        '<strong>Équations et inéquations logarithmiques :</strong> détermination préalable du domaine d\'existence avant l\'application de la bijectivité de la fonction ln.',
                        '<strong>Limites fondamentales :</strong> maîtrise des limites usuelles en 0⁺ et en +∞, des croissances comparées ln(x)/x^n et de la limite de ln(1 + x)/x en 0.',
                        '<strong>Dérivée logarithmique u\'/u :</strong> étude du signe et recherche de primitives de quotients faisant intervenir des fonctions composées ln(|u(x)|).',
                    ],
                    'tips' => [
                        '<strong>Domaine d\'existence obligatoire :</strong> avant d\'écrire ln(A) = ln(B) ⇔ A = B, imposer d\'abord les conditions strictes A > 0 et B > 0 pour filtrer les solutions.',
                        '<strong>Attention à ln(x²) :</strong> sur un domaine pouvant contenir des réels négatifs non nuls, écrire ln(x²) = 2 ln(|x|) avec valeur absolue et non 2 ln(x).',
                    ],
                ];

            case 'exponentielles':
                return [
                    'focus' => 'Il traite en 2ème Bac la fonction exponentielle népérienne exp(x) = e^x (et exponentielle de base a) : propriétés algébriques, limites comparées et études analytiques.',
                    'notions' => [
                        '<strong>Propriétés fondamentales :</strong> stricte positivité de e^x sur R, relation fonctionnelle e^(a+b) = e^a × e^b, réciprocité avec ln et invariance par dérivation.',
                        '<strong>Équations et inéquations avec e^x :</strong> résolution directe par stricte croissance ou par changement de variable X = e^x ramenant à un trinôme du second degré.',
                        '<strong>Croissances comparées :</strong> limites usuelles de e^x / x^n en +∞, de x^n e^x en -∞ et limite remarquable (e^x - 1)/x = 1 en 0.',
                        '<strong>Dérivation de exp(u) :</strong> calcul de la dérivée u\'(x)e^(u(x)), dont le signe dépend exclusivement de celui de u\'(x) puisque l\'exponentielle reste strictement positive.',
                    ],
                    'tips' => [
                        '<strong>Changement de variable X = e^x :</strong> lors d\'une équation en e^(2x) et e^x, ne conserver que les racines strictement positives X > 0 avant de passer au logarithme.',
                        '<strong>Formes indéterminées en +∞ :</strong> mettre e^x en facteur dans les sommes ou quotients permet de lever rapidement la plupart des indéterminations.',
                    ],
                ];

            case 'primitives_integrales':
                return [
                    'focus' => 'Il développe en 2ème Bac la détermination des fonctions primitives, les propriétés du calcul intégral, l\'intégration par parties et les applications géométriques.',
                    'notions' => [
                        '<strong>Tableau des primitives usuelles :</strong> reconnaissance des formes u\'u^n, u\'/√u, u\'e^u et u\'/u sur un intervalle où la fonction est continue.',
                        '<strong>Propriétés de l\'intégrale :</strong> linéarité, relation de Chasles, positivité, croissance de l\'intégrale (encadrement) et valeur moyenne sur un segment [a, b].',
                        '<strong>Intégration par parties (IPP) :</strong> choix méthodique des fonctions u et v\' de classe C¹ pour intégrer des produits impliquant polynômes, ln ou exp.',
                        '<strong>Calcul d\'aires et de volumes :</strong> mesure en unités d\'aire du domaine plan compris entre deux courbes et volume d\'un solide de révolution.',
                    ],
                    'tips' => [
                        '<strong>Valeur absolue dans un calcul d\'aire :</strong> l\'aire entre Cf et l\'axe des abscisses sur [a, b] s\'exprime par l\'intégrale de |f(x)| ; il faut donc étudier le signe de f sur [a, b].',
                        '<strong>Choix judicieux dans une IPP :</strong> face à un produit P(x)ln(x), dériver systématiquement ln(x) et primitiver le polynôme P(x) pour simplifier l\'intégrale.',
                    ],
                ];

            case 'equations_differentielles':
                return [
                    'focus' => 'Il présente en 2ème Bac la résolution des équations différentielles linéaires du premier ordre y\' = ay + b et du second ordre à coefficients constants.',
                    'notions' => [
                        '<strong>Premier ordre y\' = ay + b :</strong> détermination de la solution générale somme des solutions de l\'équation homogène Ke^(ax) et de la constante -b/a.',
                        '<strong>Second ordre y\'\' + ay\' + by = 0 :</strong> écriture de l\'équation caractéristique r² + ar + b = 0 et discussion selon le signe de son discriminant Δ.',
                        '<strong>Solutions réelles selon Δ :</strong> combinaisons d\'exponentielles réelles lorsque Δ ≥ 0 et fonctions trigonométriques amorties e^(px)(A cos(qx) + B sin(qx)) lorsque Δ < 0.',
                        '<strong>Conditions initiales (problème de Cauchy) :</strong> détermination de l\'unique solution vérifiant la valeur de y(x₀) et éventuellement de y\'(x₀).',
                    ],
                    'tips' => [
                        '<strong>Raccourci de vérification :</strong> dériver une fois ou deux fois la solution particulière obtenue et l\'injecter dans l\'équation initiale garantit zéro erreur de constante.',
                        '<strong>Attention au signe dans y\' + ay = b :</strong> réécrire d\'abord l\'équation sous la forme normalisée y\' = -ay + b pour ne pas se tromper sur le signe de l\'exposant.',
                    ],
                ];

            case 'complexes':
                return [
                    'focus' => 'Il traite l\'ensemble C des nombres complexes en 2ème Bac scientifique : écritures algébrique, trigonométrique et exponentielle, équations et géométrie plane.',
                    'notions' => [
                        '<strong>Forme algébrique et conjugué :</strong> partie réelle, partie imaginaire, propriétés du conjugué et caractérisation d\'un réel pur ou d\'un imaginaire pur.',
                        '<strong>Module, argument et notation e^(iθ) :</strong> passage de la forme algébrique à la forme trigonométrique, formules d\'Euler et de Moivre pour linéariser.',
                        '<strong>Équations du second degré dans C :</strong> résolution complète avec racines complexes conjuguées ou détermination de racines carrées d\'un nombre complexe.',
                        '<strong>Interprétation géométrique :</strong> calcul de distances |zB - zA|, mesure d\'angles orientés arg((zC - zA)/(zB - zA)) et écriture complexe d\'une translation, homothétie ou rotation.',
                    ],
                    'tips' => [
                        '<strong>Condition d\'une forme trigonométrique :</strong> dans r(cos θ + i sin θ), le réel r devant la parenthèse doit impérativement être strictement positif pour représenter le module.',
                        '<strong>Ordre des affixes dans un angle :</strong> l\'angle orienté (AB, AC) correspond à l\'argument du quotient (zC - zA)/(zB - zA), sommet A soustrait en second.',
                    ],
                ];

            case 'denombrement_probabilites':
                return [
                    'focus' => 'Il articule l\'analyse combinatoire (dénombrement de tirages) et le calcul des probabilités : probabilités conditionnelles, indépendance et variables aléatoires.',
                    'notions' => [
                        '<strong>Modèles de tirage et dénombrement :</strong> choix raisonné entre p-listes (tirages successifs avec remise), arrangements (sans remise) et combinaisons (tirages simultanés).',
                        '<strong>Calcul de probabilités en équiprobabilité :</strong> détermination du cardinal de l\'univers Ω et utilisation de l\'événement contraire (au moins un).',
                        '<strong>Probabilités conditionnelles et arbres :</strong> probabilité sachant un événement P_A(B), formule des probabilités totales et test d\'indépendance de deux événements.',
                        '<strong>Variables aléatoires et loi binomiale :</strong> loi de probabilité d\'une variable X, espérance mathématique E(X), variance, écart-type et schéma de Bernoulli.',
                    ],
                    'tips' => [
                        '<strong>Identifier le mode de tirage dès le départ :</strong> lire attentivement les mots « simultanément », « successivement sans remise » ou « avec remise » avant toute formule.',
                        '<strong>Somme des probabilités égale à 1 :</strong> lors de l\'établissement de la loi d\'une variable aléatoire X, vérifier systématiquement que la somme des p(X = x_i) vaut exactement 1.',
                    ],
                ];

            case 'statistiques':
                return [
                    'focus' => 'Il présente les outils essentiels de la statistique descriptive : organisation en tableaux d\'effectifs et de fréquences, indicateurs centraux et représentations graphiques.',
                    'notions' => [
                        '<strong>Vocabulaire statistique :</strong> identification précise de la population étudiée, du caractère (quantitatif discret, continu en classes ou qualitatif) et de l\'effectif total.',
                        '<strong>Fréquences et effectifs cumulés :</strong> calcul des fréquences relatives (et en pourcentage) ainsi que des effectifs cumulés croissants.',
                        '<strong>Paramètres de position :</strong> calcul de la moyenne arithmétique pondérée (avec centres de classes si nécessaire), détermination du mode et de la médiane.',
                        '<strong>Diagrammes représentatifs :</strong> lecture et construction d\'un diagramme en bâtons, d\'un histogramme ou d\'un diagramme circulaire proportionnel aux angles.',
                    ],
                    'tips' => [
                        '<strong>Série regroupée en classes :</strong> pour calculer la moyenne d\'un caractère continu donné par intervalles, utiliser le centre de chaque classe pondéré par son effectif.',
                        '<strong>Détermination de la médiane :</strong> ranger ou cumuler les valeurs par ordre croissant avant de repérer la valeur partageant l\'effectif total en deux groupes égaux.',
                    ],
                ];

            case 'geometrie_triangles_angles':
                return [
                    'focus' => 'Il consolide les propriétés fondamentales de la géométrie plane : somme des angles d\'un triangle, inégalité triangulaire, droites remarquables et calcul d\'aires.',
                    'notions' => [
                        '<strong>Somme des angles d\'un triangle :</strong> utilisation de la propriété des 180° et des propriétés angulaires des triangles isocèles, équilatéraux et rectangles.',
                        '<strong>Inégalité triangulaire :</strong> condition nécessaire et suffisante de constructibilité d\'un triangle et caractérisation de l\'appartenance d\'un point à un segment.',
                        '<strong>Droites remarquables du triangle :</strong> construction et points de concours des médiatrices (cercle circonscrit), bissectrices (cercle inscrit), hauteurs et médianes.',
                        '<strong>Périmètres et aires usuelles :</strong> formules de périmètre et d\'aire des triangles et figures planes composées avec gestion rigoureuse des unités.',
                    ],
                    'tips' => [
                        '<strong>Ne pas confondre médiatrice et hauteur :</strong> la médiatrice coupe un côté perpendiculairement en son milieu sans passer nécessairement par le sommet opposé.',
                        '<strong>Justification géométrique :</strong> une observation visuelle sur la figure ne constitue jamais une preuve ; toujours citer les données codées et la propriété utilisée.',
                    ],
                ];

            case 'parallelogramme_cercle':
                return [
                    'focus' => 'Il étudie les propriétés directes et réciproques du parallélogramme, des quadrilatères particuliers, des angles formés par deux parallèles et du cercle.',
                    'notions' => [
                        '<strong>Propriétés du parallélogramme :</strong> côtés opposés parallèles et de même longueur, angles opposés égaux et diagonales se coupant en leur milieu.',
                        '<strong>Quadrilatères particuliers :</strong> conditions caractérisant un rectangle, un losange ou un carré à partir des angles ou des propriétés des diagonales.',
                        '<strong>Parallèles et sécante :</strong> reconnaissance des angles alternes-internes et correspondants pour démontrer le parallélisme de deux droites ou calculer un angle.',
                        '<strong>Cercle et tangente :</strong> définition métrique du cercle, cordes, diamètre et position perpendiculaire de la tangente au rayon au point de contact.',
                    ],
                    'tips' => [
                        '<strong>Ordre des sommets d\'un quadrilatère :</strong> nommer les sommets ABCD en tournant régulièrement autour de la figure sans croiser les côtés.',
                        '<strong>Distinguer propriété directe et réciproque :</strong> utiliser la propriété directe lorsque la figure est connue et la réciproque lorsqu\'on cherche à prouver sa nature.',
                    ],
                ];

            case 'symetrie_transformations':
                return [
                    'focus' => $is1AC
                        ? 'Il développe au niveau 1AC la construction de symétriques par symétrie centrale et les propriétés fondamentales de conservation des longueurs, angles et alignement.'
                        : 'Il étudie les transformations géométriques du plan (symétrie centrale, symétrie axiale, translation, homothétie ou rotation) et leurs invariants géométriques.',
                    'notions' => [
                        $is1AC
                            ? '<strong>Définition de la symétrie centrale :</strong> M\' est le symétrique de M par rapport à O lorsque le point O est exactement le milieu du segment [MM\'].'
                            : '<strong>Construction de l\'image d\'une figure :</strong> détermination précise de l\'image d\'un point, d\'un segment, d\'une droite, d\'une demi-droite et d\'un cercle.',
                        '<strong>Conservation de l\'alignement :</strong> démonstration de l\'alignement de trois points images à partir de l\'alignement des trois points initiaux.',
                        '<strong>Conservation des mesures :</strong> préservation des distances, des mesures d\'angles et des aires par les isométries du plan.',
                        '<strong>Image d\'une droite :</strong> par symétrie centrale, l\'image d\'une droite est une droite qui lui est parallèle (confondue si elle passe par le centre).',
                    ],
                    'tips' => [
                        '<strong>Précision des tracés aux instruments :</strong> conserver les traits légers de construction (compas et règle) et coder systématiquement les égalités de longueurs.',
                        '<strong>Centre de symétrie :</strong> le symétrique du centre O par rapport à O est le point O lui-même (point invariant).',
                    ],
                ];

            case 'pythagore':
                return [
                    'focus' => 'Il approfondit au collège l\'étude du triangle rectangle : théorème direct de Pythagore pour le calcul de longueurs, réciproque et contraposée pour l\'orthogonalité.',
                    'notions' => [
                        '<strong>Théorème direct de Pythagore :</strong> dans un triangle rectangle, le carré de la longueur de l\'hypoténuse est égal à la somme des carrés des deux autres côtés.',
                        '<strong>Calcul d\'un côté de l\'angle droit :</strong> soustraction du carré du côté connu au carré de l\'hypoténuse pour déterminer le côté manquant.',
                        '<strong>Réciproque de Pythagore :</strong> démonstration rigoureuse qu\'un triangle est rectangle en comparant séparément le carré du plus grand côté à la somme des deux autres.',
                        '<strong>Cercle circonscrit au triangle rectangle :</strong> propriété de la médiane relative à l\'hypoténuse égale à la moitié de la longueur de cette hypoténuse.',
                    ],
                    'tips' => [
                        '<strong>Rédaction de la réciproque :</strong> ne jamais écrire l\'égalité AB² + AC² = BC² dès la première ligne ; calculer d\'une part BC² et d\'autre part AB² + AC² séparément.',
                        '<strong>Identifier l\'hypoténuse :</strong> repérer d\'abord l\'angle droit car l\'hypoténuse est toujours le côté opposé à cet angle droit (et le plus long côté).',
                    ],
                ];

            case 'thales_triangles_3ac':
                return [
                    'focus' => 'Il couvre les configurations clés de géométrie de 3AC : théorème direct et réciproque de Thalès, angles inscrits et au centre, et triangles semblables.',
                    'notions' => [
                        '<strong>Théorème direct de Thalès :</strong> égalité des trois rapports de longueurs dans les configurations classique et papillon lorsque deux droites sont parallèles.',
                        '<strong>Réciproque du théorème de Thalès :</strong> démonstration du parallélisme de deux droites en vérifiant l\'égalité de deux rapports ET l\'ordre d\'alignement des points.',
                        '<strong>Angles inscrits et angle au centre :</strong> relation entre un angle inscrit et l\'angle au centre interceptant le même arc de cercle.',
                        '<strong>Triangles isométriques et semblables :</strong> cas d\'isométrie et cas de similitude permettant de démontrer des égalités d\'angles et des proportionnalités de côtés.',
                    ],
                    'tips' => [
                        '<strong>Ordre d\'alignement indispensable :</strong> pour la réciproque de Thalès, citer explicitement que les points A, M, B et A, N, C sont alignés dans le même ordre.',
                        '<strong>Sommets homologues :</strong> partir systématiquement du sommet commun aux deux droites sécantes pour écrire sans erreur les trois quotients de Thalès.',
                    ],
                ];

            case 'trigonometrie':
                return [
                    'focus' => $isCollege
                        ? 'Il traite la trigonométrie dans le triangle rectangle au collège : définitions du cosinus, du sinus et de la tangente d\'un angle aigu et relations fondamentales.'
                        : 'Il développe le calcul trigonométrique sur le cercle orienté : abscisse curviligne, formules de transformation, équations et inéquations trigonométriques.',
                    'notions' => $isCollege
                        ? [
                            '<strong>Rapports trigonométriques :</strong> définitions précises du cosinus (adjacent/hypoténuse), du sinus (opposé/hypoténuse) et de la tangente (opposé/adjacent).',
                            '<strong>Relations fondamentales :</strong> utilisation de l\'identité cos²(x) + sin²(x) = 1 et de tan(x) = sin(x) / cos(x) pour calculer les lignes d\'un angle aigu.',
                            '<strong>Angles complémentaires :</strong> égalité entre le sinus d\'un angle aigu et le cosinus de son complémentaire (90° - x) dans un triangle rectangle.',
                            '<strong>Valeurs remarquables :</strong> connaissance exacte des valeurs trigonométriques pour les angles usuels de 30°, 45° et 60°.',
                        ]
                        : [
                            '<strong>Cercle trigonométrique et radians :</strong> détermination de l\'abscisse curviligne principale dans ]-π, π] et lecture des lignes des angles associés.',
                            '<strong>Formules d\'addition et de duplication :</strong> développement de cos(a ± b), sin(a ± b), cos(2x) et sin(2x) pour transformer et linéariser des expressions.',
                            '<strong>Équations trigonométriques :</strong> résolution complète sur R ou sur un intervalle borné des équations cos(x) = cos(α), sin(x) = sin(α) et tan(x) = tan(α).',
                            '<strong>Inéquations sur le cercle :</strong> visualisation graphique des arcs solutions sur le cercle trigonométrique avant d\'écrire les intervalles correspondants.',
                        ],
                    'tips' => [
                        $isCollege
                            ? '<strong>Encadrement de cos et sin :</strong> pour tout angle aigu d\'un triangle rectangle, son cosinus et son sinus sont strictement compris entre 0 et 1.'
                            : '<strong>Ne pas oublier le modulo 2kπ :</strong> résoudre cos(x) = cos(α) donne deux familles de solutions (x = α + 2kπ ou x = -α + 2kπ, k ∈ Z) qu\'il faut encadrer.',
                        $isCollege
                            ? '<strong>Triangle rectangle requis :</strong> on n\'applique jamais cos, sin ou tan dans un triangle sans avoir précisé en quel sommet il est rectangle.'
                            : '<strong>Signe sur chaque quadrant :</strong> dessiner systématiquement un petit cercle trigonométrique au brouillon évite toute erreur de signe sur les angles associés.',
                    ],
                ];

            case 'vecteurs_translation':
                return [
                    'focus' => 'Il approfondit le calcul vectoriel et la translation : égalité de vecteurs, relation de Chasles, multiplication par un réel et démonstration de colinéarité.',
                    'notions' => [
                        '<strong>Égalité vectorielle et parallélogramme :</strong> lien fondamental entre l\'égalité des vecteurs AB = DC et la nature de parallélogramme du quadrilatère ABCD.',
                        '<strong>Somme de vecteurs et relation de Chasles :</strong> simplification d\'expressions vectorielles par enchaînement AB + BC = AC et règle du parallélogramme.',
                        '<strong>Produit d\'un vecteur par un réel :</strong> caractérisation vectorielle du milieu d\'un segment et traduction de la colinéarité u = k·v.',
                        '<strong>Applications géométriques :</strong> démonstration élégante de l\'alignement de trois points et du parallélisme de deux droites à l\'aide de vecteurs colinéaires.',
                    ],
                    'tips' => [
                        '<strong>Attention à l\'ordre des lettres :</strong> l\'égalité vectorielle AB = CD équivaut au parallélogramme ABDC (et non ABCD) ; faire un croquis rapide pour vérifier.',
                        '<strong>Appliquer Chasles proprement :</strong> dans AB + BC, l\'extrémité du premier vecteur doit coïncider exactement avec l\'origine du second vecteur.',
                    ],
                ];

            case 'barycentre':
                return [
                    'focus' => 'Il étudie en 1ère Bac le barycentre de deux, trois ou quatre points pondérés dans le plan : existence, réduction de sommes vectorielles et ensembles de points.',
                    'notions' => [
                        '<strong>Définition et condition d\'existence :</strong> unicité du barycentre G d\'un système pondéré dès lors que la somme des coefficients α + β est non nulle.',
                        '<strong>Propriété caractéristique :</strong> réduction de toute somme vectorielle αMA + βMB en (α + β)MG pour tout point M du plan et coordonnées de G.',
                        '<strong>Homogénéité et associativité :</strong> invariance par multiplication des poids par un réel non nul et regroupement par barycentres partiels.',
                        '<strong>Applications géométriques :</strong> démonstration d\'alignement, de concours de droites dans un triangle et détermination de lieux géométriques (cercles ou médiatrices).',
                    ],
                    'tips' => [
                        '<strong>Vérifier la somme des poids :</strong> avant de remplacer une somme vectorielle par (α + β)MG, calculer d\'abord α + β ; si elle vaut 0, le vecteur est indépendant de M.',
                        '<strong>Barycentre partiel valide :</strong> lorsqu\'on regroupe deux points pondérés par associativité, la somme partielle de leurs deux poids doit elle aussi être non nulle.',
                    ],
                ];

            case 'produit_scalaire':
                return [
                    'focus' => 'Il développe en 1ère Bac le produit scalaire dans le plan et ses applications : orthogonalité, relations métriques d\'Al-Kashi, équations de droites et de cercles.',
                    'notions' => [
                        '<strong>Expressions du produit scalaire :</strong> formule trigonométrique avec le cosinus, projection orthogonale et expression analytique xx\' + yy\' en repère orthonormé.',
                        '<strong>Théorème d\'Al-Kashi et de la médiane :</strong> généralisation du théorème de Pythagore dans un triangle quelconque pour calculer longueurs et angles.',
                        '<strong>Vecteur normal et droite :</strong> détermination d\'une équation cartésienne ax + by + c = 0 à partir d\'un vecteur normal n(a, b) et distance d\'un point à une droite.',
                        '<strong>Étude analytique du cercle :</strong> équation cartésienne d\'un cercle défini par son centre et son rayon ou par un diamètre [AB] via MA · MB = 0.',
                    ],
                    'tips' => [
                        '<strong>Repère orthonormé indispensable :</strong> l\'expression analytique xx\' + yy\' et la formule de distance point-droite ne sont valables que dans un repère orthonormé.',
                        '<strong>Nature de x² + y² + ax + by + c = 0 :</strong> mettre sous forme canonique (x - x₀)² + (y - y₀)² = K et vérifier le signe de K avant d\'affirmer qu\'il s\'agit d\'un cercle.',
                    ],
                ];

            case 'droite_repere':
                return [
                    'focus' => $is1AC
                        ? 'Il initie l\'élève de 1AC au repérage sur une droite graduée et dans un repère orthogonal du plan (lecture et placement d\'abscisses et d\'ordonnées).'
                        : 'Il traite le repérage cartésien dans le plan : coordonnées d\'un vecteur, milieu, distance entre deux points et équations de droites (parallélisme et perpendicularité).',
                    'notions' => $is1AC
                        ? [
                            '<strong>Abscisse sur une droite graduée :</strong> lecture de l\'abscisse d\'un point et calcul de la distance entre deux points sur un axe orienté.',
                            '<strong>Repère orthogonal du plan :</strong> identification de l\'origine, de l\'axe des abscisses (horizontal) et de l\'axe des ordonnées (vertical).',
                            '<strong>Coordonnées d\'un point M(x ; y) :</strong> placement précis d\'un point à partir de son couple de coordonnées relatives dans les quatre quadrants.',
                            '<strong>Lecture de figures dans un repère :</strong> repérage des sommets de figures géométriques et observation des coordonnées de points symétriques.',
                        ]
                        : [
                            '<strong>Coordonnées de vecteur et milieu :</strong> calcul des composantes de AB(xB - xA ; yB - yA), des coordonnées du milieu I et de la distance AB en repère orthonormé.',
                            '<strong>Équation d\'une droite :</strong> détermination de l\'équation réduite y = mx + p (coefficient directeur m) ou d\'une représentation cartésienne et paramétrique.',
                            '<strong>Droites parallèles :</strong> caractérisation du parallélisme de deux droites par l\'égalité de leurs pentes m = m\' ou la colinéarité de leurs vecteurs directeurs.',
                            '<strong>Droites perpendiculaires :</strong> dans un repère orthonormé, condition d\'orthogonalité m × m\' = -1 entre les coefficients directeurs de deux droites.',
                        ],
                    'tips' => [
                        '<strong>Ordre immuable (abscisse ; ordonnée) :</strong> toujours écrire la coordonnée horizontale x en premier et la coordonnée verticale y en second.',
                        $is1AC
                            ? '<strong>Respect de l\'unité de graduation :</strong> conserver rigoureusement le même pas d\'unité tout le long d\'un même axe gradué.'
                            : '<strong>Cas des droites verticales :</strong> une droite parallèle à l\'axe des ordonnées a une équation de la forme x = k et ne possède pas de coefficient directeur.',
                    ],
                ];

            case 'geometrie_espace':
                if ($is1AC) {
                    return [
                        'focus' => 'Il explore en 1AC les solides usuels de l\'espace : description, représentation en perspective cavalière, patrons et volumes du prisme droit et du cylindre.',
                        'notions' => [
                            '<strong>Prisme droit :</strong> identification des deux bases polygonales parallèles superposables, des faces latérales rectangulaires et des arêtes latérales.',
                            '<strong>Cylindre de révolution :</strong> génération par rotation d\'un rectangle, disques de base de rayon R et hauteur h du cylindre.',
                            '<strong>Patrons de construction :</strong> tracé à plat en vraie grandeur du patron d\'un prisme droit et d\'un cylindre (longueur du rectangle égale à 2πR).',
                            '<strong>Aire latérale et volume :</strong> application des formules Aire latérale = Périmètre de base × hauteur et Volume = Aire de base × hauteur.',
                        ],
                        'tips' => [
                            '<strong>Arêtes cachées en perspective :</strong> tracer systématiquement en pointillés les arêtes non visibles sur une représentation en perspective cavalière.',
                            '<strong>Conversion d\'unités de volume :</strong> se rappeler que 1 dm³ = 1 litre et qu\'un décalage d\'une unité linéaire décale de trois rangs en volume (1 m³ = 1000 dm³).',
                        ],
                    ];
                }
                if ($is2AC || $is3AC) {
                    return [
                        'focus' => 'Il étudie au collège la géométrie dans l\'espace : pyramide, cône de révolution, orthogonalité droite-plan, théorème de Pythagore dans l\'espace et agrandissement-réduction.',
                        'notions' => [
                            '<strong>Pyramide et cône de révolution :</strong> hauteur issue du sommet, génératrice du cône et formule du volume V = (1/3) × Aire de base × hauteur.',
                            '<strong>Orthogonalité dans l\'espace :</strong> une droite perpendiculaire à un plan en un point est orthogonale à toutes les droites contenues dans ce plan.',
                            '<strong>Calculs de longueurs dans les solides :</strong> extraction d\'un triangle rectangle dans un plan de section pour appliquer les théorèmes de Pythagore ou de Thalès.',
                            '<strong>Agrandissement et réduction :</strong> lorsqu\'on multiplie les longueurs par k > 0, les aires sont multipliées par k² et les volumes sont multipliés par k³.',
                        ],
                        'tips' => [
                            '<strong>Perspective trompeuse sur les angles :</strong> un angle droit dans l\'espace ne paraît pas toujours droit sur le dessin ; se fier aux propriétés d\'orthogonalité droite-plan.',
                            '<strong>Facteur k³ sur les volumes :</strong> ne pas multiplier un volume par k lors d\'une réduction, mais bien par le cube k³ du rapport de réduction.',
                        ],
                    ];
                }

                return [
                    'focus' => 'Il traite la géométrie analytique et vectorielle dans l\'espace au lycée : droites, plans, produit scalaire, produit vectoriel et étude complète de la sphère.',
                    'notions' => [
                        '<strong>Vecteurs de l\'espace :</strong> colinéarité, coplanarité de trois vecteurs et repérage cartésien (x, y, z) dans une base orthonormée directe.',
                        '<strong>Droites et plans :</strong> représentation paramétrique d\'une droite, équation cartésienne ax + by + cz + d = 0 d\'un plan à partir d\'un vecteur normal.',
                        '<strong>Produit scalaire et vectoriel :</strong> calcul de la distance d\'un point à un plan ou à une droite, aire d\'un triangle et orthogonalité dans l\'espace.',
                        '<strong>Étude de la sphère :</strong> équation cartésienne, positions relatives d\'une sphère et d\'un plan (plan tangent, cercle d\'intersection) ou d\'une droite.',
                    ],
                    'tips' => [
                        '<strong>Intersection sphère-plan :</strong> comparer la distance d(Ω, P) du centre Ω au plan P avec le rayon R ; si d < R, le rayon du cercle section vaut √(R² - d²).',
                        '<strong>Droite dans l\'espace :</strong> une droite de l\'espace est définie par un système paramétrique ou par deux plans sécants, jamais par une seule équation cartésienne.',
                    ],
                ];

            default:
                return [
                    'focus' => "Il synthétise les définitions essentielles, propriétés clés et méthodes de résolution inscrites au programme officiel de mathématiques de {$levelName} ({$levelCode}).",
                    'notions' => [
                        "<strong>Définitions et propriétés du cours :</strong> rappel structuré des résultats fondamentaux du chapitre <strong>{$chapter}</strong> conformes au référentiel BIOF.",
                        '<strong>Méthodes types de résolution :</strong> étapes détaillées permettant de traiter les questions classiques posées en contrôle continu.',
                        '<strong>Techniques de calcul et de démonstration :</strong> enchaînement logique des justifications algébriques ou géométriques adaptées au niveau.',
                        '<strong>Exercices d\'application progressive :</strong> mise en pratique graduée pour consolider les automatismes avant les évaluations écrites.',
                    ],
                    'tips' => [
                        '<strong>Soigner les justifications :</strong> citer clairement la propriété ou la règle utilisée à chaque étape clé de votre raisonnement sur la copie.',
                        '<strong>Relire et contrôler les signes :</strong> consacrer quelques minutes en fin d\'exercice à vérifier les calculs intermédiaires et la cohérence du résultat.',
                    ],
                ];
        }
    }
}
