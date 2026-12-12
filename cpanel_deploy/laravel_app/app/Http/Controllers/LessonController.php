<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\Level;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LessonController extends Controller
{
    /**
     * Show single lesson with canonical URL and safe fallbacks for legacy/unslugified URLs.
     */
    public function show(string $slug)
    {
        $decodedSlug = trim(rawurldecode($slug));

        // 1. Attempt exact match by slug or raw decoded slug
        $lesson = Lesson::with('level')
            ->where('slug', $slug)
            ->orWhere('slug', $decodedSlug)
            ->first();

        // 2. If not found, resolve legacy URLs from Search Console with 301 permanent redirect
        if (! $lesson) {
            $legacyRedirectMap = [
                'la-proportionnalite' => '/niveau/1ac',
                'dm-03-semestre-2' => '/niveau/1ac',
                'les-fractions' => '/niveau/1ac',
                'puissance-dun-nombre-relatif' => '/niveau/1ac',
                'notion-de-geometrie' => '/niveau/1ac',
                'nombres-relatifs-produit-et-quotient' => '/niveau/1ac',
                'operations-sur-les-nombres-entiers-et-decimaux-steinmaths' => '/niveau/1ac',
                'operations-sur-les-nombres-entiers-et-decimaux-steinmath' => '/niveau/1ac',
                'operations-sur-les-nombres-entiers-et-decimaux' => '/niveau/1ac',
                'nombres-relatifs-addition-et-soustractionnombres-relatifs-addition-et-soustraction' => '/niveau/1ac',
                'nombres-relatifs-addition-et-soustraction' => '/niveau/1ac',
            ];

            $normalizedKey = Str::slug($decodedSlug);

            if (isset($legacyRedirectMap[$normalizedKey])) {
                return redirect()->to(url($legacyRedirectMap[$normalizedKey]), 301);
            }

            if (isset($legacyRedirectMap[$slug])) {
                return redirect()->to(url($legacyRedirectMap[$slug]), 301);
            }

            // Fuzzy lookup by title or slug
            $fuzzy = Lesson::where('title', 'like', "%{$normalizedKey}%")
                ->orWhere('slug', 'like', "%{$normalizedKey}%")
                ->first();

            if ($fuzzy) {
                return redirect()->to(route('lessons.show', $fuzzy->slug), 301);
            }

            // Fallback: 301 redirect to levels archive instead of 404
            return redirect()->to(route('niveaux'), 301);
        }

        // 3. Increment views count safely
        rescue(fn () => $lesson->incrementViews(), null, false);

        // 4. Retrieve related lessons safely
        $relatedLessons = Lesson::where('level_id', $lesson->level_id)
            ->where('id', '!=', $lesson->id)
            ->orderBy('order', 'asc')
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->get();

        $canonicalUrl = route('lessons.show', $lesson->slug);

        return view('lessons.show', compact('lesson', 'relatedLessons', 'canonicalUrl'));
    }

    /**
     * Browse lessons for a level with clean canonical URL and safe chapter filtering.
     */
    public function byLevel(string $slug, Request $request)
    {
        $cleanSlug = trim(strtolower(strip_tags($slug)));

        $level = Level::where('slug', $cleanSlug)
            ->orWhere('code', strtoupper($cleanSlug))
            ->orWhere('slug', Str::slug($cleanSlug))
            ->first();

        if (! $level) {
            return redirect()->to(route('niveaux'), 301);
        }

        $query = Lesson::where('level_id', $level->id)->with('level');

        // Sanitize and validate chapter filter
        $rawChapter = $request->query('chapitre');
        if (is_array($rawChapter)) {
            $rawChapter = reset($rawChapter);
        }
        $chapter = is_string($rawChapter) ? trim(strip_tags($rawChapter)) : null;

        if (! empty($chapter)) {
            // Check if this chapter exists for this level
            $chapterExists = Lesson::where('level_id', $level->id)
                ->where('chapter', $chapter)
                ->exists();

            if (! $chapterExists) {
                // If chapter is corrupted or nonexistent (e.g. "10 4"), 301 redirect to clean level URL
                return redirect()->to(route('lessons.level', $level->slug), 301);
            }

            $query->where('chapter', $chapter);
        }

        // Sanitize search keyword
        $rawQ = $request->query('q');
        if (is_array($rawQ)) {
            $rawQ = reset($rawQ);
        }
        $term = is_string($rawQ) ? trim(strip_tags($rawQ)) : '';
        $term = mb_substr($term, 0, 100);

        if (! empty($term)) {
            $escapedTerm = str_replace(['%', '_'], ['\%', '\_'], $term);
            $query->where(function ($q) use ($escapedTerm) {
                $q->where('title', 'like', "%{$escapedTerm}%")
                  ->orWhere('chapter', 'like', "%{$escapedTerm}%")
                  ->orWhere('description', 'like', "%{$escapedTerm}%");
            });
        }

        $lessons = $query->orderBy('order', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        // Build distinct chapter filter items with automatic Cours/Exercices disambiguation
        $allLevelLessons = Lesson::where('level_id', $level->id)
            ->whereNotNull('chapter')
            ->where('chapter', '!=', '')
            ->orderBy('order', 'asc')
            ->get(['id', 'title', 'chapter', 'slug']);

        $chapters = $allLevelLessons->pluck('chapter')->unique()->values();
        $chapterFilters = $this->buildDistinctChapterFilters($allLevelLessons, $level);

        $allLevels = Level::orderBy('order')->get()->groupBy('cycle');

        // Strictly clean canonical URL pointing to base level URL without query parameters
        $canonicalUrl = route('lessons.level', $level->slug);

        return view('lessons.level', compact('level', 'lessons', 'chapters', 'chapterFilters', 'allLevels', 'canonicalUrl'));
    }

    /**
     * Build deduplicated/disambiguated chapter filter pills (e.g. Cours vs Exercices) so labels never collide.
     */
    protected function buildDistinctChapterFilters($allLevelLessons, Level $level): array
    {
        $grouped = $allLevelLessons->groupBy('chapter');
        $rawItems = [];
        $labelFrequency = [];

        foreach ($grouped as $rawChapter => $group) {
            $rawChapterStr = (string) $rawChapter;
            $baseLabel = $this->cleanFilterLabel($rawChapterStr, $level->name ?? '');

            // Determine category (Cours vs Exercices vs Devoir/Examen) from raw chapter & grouped lesson titles
            $combinedTitles = $rawChapterStr . ' ' . $group->pluck('title')->implode(' ');
            $allAreExercises = $group->every(fn ($l) => (bool) preg_match('/(exercice|exo|\bserie\b|s[eé]rie)/iu', $l->title . ' ' . $l->chapter));
            $anyExerciseInChapterName = (bool) preg_match('/(exercice|exo|\bserie\b|s[eé]rie)/iu', $rawChapterStr);
            $anyCoursInChapterName = (bool) preg_match('/\bcours\b/iu', $rawChapterStr);

            if (preg_match('/(examen.*national|(?:SM|SX|SE|PC|SVT|ECO)[\.\s\-_]*\d{4})/iu', $combinedTitles)) {
                $category = 'Examen';
            } elseif (preg_match('/(examen.*r[eé]gional|^ER[\s\-_]*0?\d+)/iu', $rawChapterStr)) {
                $category = 'Régional';
            } elseif (preg_match('/(examen.*local|^EL[\s\-_]*0?\d+)/iu', $rawChapterStr)) {
                $category = 'Local';
            } elseif (preg_match('/(devoir.*libre|^DM[\s\-_]*0?\d+|^D\.?L)/iu', $rawChapterStr)) {
                $category = 'DM';
            } elseif (preg_match('/(devoir|contr[oô]le|^DS[\s\-_]*0?\d+|^D\.?S)/iu', $rawChapterStr)) {
                $category = 'Devoir';
            } elseif ($anyExerciseInChapterName || $allAreExercises) {
                $category = 'Exercices';
            } elseif ($anyCoursInChapterName) {
                $category = 'Cours';
            } else {
                $hasExo = $group->contains(fn ($l) => (bool) preg_match('/(exercice|exo|\bserie\b|s[eé]rie)/iu', $l->title));
                $hasCours = $group->contains(fn ($l) => ! preg_match('/(exercice|exo|\bserie\b|s[eé]rie|devoir|examen|^DS|^DM|^ER|^EL)/iu', $l->title));
                $category = ($hasExo && ! $hasCours) ? 'Exercices' : (($hasCours && ! $hasExo) ? 'Cours' : 'Support');
            }

            $hadStrippedPrefix = $anyExerciseInChapterName || $anyCoursInChapterName;
            $normKey = mb_strtolower($baseLabel);
            $labelFrequency[$normKey] = ($labelFrequency[$normKey] ?? 0) + 1;

            $rawItems[] = [
                'raw' => $rawChapterStr,
                'base_label' => $baseLabel,
                'norm_key' => $normKey,
                'category' => $category,
                'had_stripped_prefix' => $hadStrippedPrefix,
                'count' => $group->count(),
            ];
        }

        $seenComposite = [];
        $final = [];

        foreach ($rawItems as $item) {
            $needsBadge = ($labelFrequency[$item['norm_key']] ?? 0) > 1
                || ($item['had_stripped_prefix'] && ! preg_match('/^(Série|Devoir|Examen)/iu', $item['base_label']));

            $badge = $needsBadge ? $item['category'] : null;
            $compositeKey = ($badge ? mb_strtolower($badge) . ':' : '') . $item['norm_key'];

            if (isset($seenComposite[$compositeKey])) {
                $seenComposite[$compositeKey]++;
                $displayLabel = $item['base_label'] . ' (' . $seenComposite[$compositeKey] . ')';
            } else {
                $seenComposite[$compositeKey] = 1;
                $displayLabel = $item['base_label'];
            }

            $final[] = [
                'raw' => $item['raw'],
                'label' => $displayLabel,
                'badge' => $badge,
                'count' => $item['count'],
            ];
        }

        return $final;
    }

    /**
     * Clean raw chapter name into a human-friendly French label.
     */
    protected function cleanFilterLabel(string $rawChapter, string $fallback = ''): string
    {
        $s = preg_replace('/(www\.steinmaths?\.com_?|_?steinma+ths?|_?-?copie)/iu', '', $rawChapter);
        $s = str_replace(['_', '.'], [' ', ' '], $s);

        $typos = [
            '/\bles\s+suite\s+numeriques?\b/iu' => 'Les suites numériques',
            '/\bsuite\s+numeriques?\b/iu' => 'Suites numériques',
            '/\bsuites\s+numeriques\b/iu' => 'Suites numériques',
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
        $s = trim(preg_replace('/\s+/u', ' ', str_replace('-', ' ', $s)));
        $s = preg_replace('/^\d+\s+/', '', $s);

        if (preg_match('/^s[eé]rie\s*:?\s*0?(\d+)$/iu', $s, $m)) {
            return "Série d'Exercices N°" . $m[1];
        }
        if (preg_match('/^(?:ds|devoirs?\s+surveill[eé]s?)\s*:?\s*0?(\d+)(?:\s*(?:s|semestre)\s*([12]))?/iu', $s, $m)) {
            $sem = ! empty($m[2]) ? ' S' . $m[2] : '';
            return 'Devoir Surveillé N°' . $m[1] . $sem;
        }
        if (preg_match('/^(?:dm|d\s*m)\s*:?\s*0?(\d+)(?:\s*(?:s|semestre)\s*([12]))?/iu', $s, $m)) {
            $sem = ! empty($m[2]) ? ' S' . $m[2] : '';
            return 'Devoir Libre N°' . $m[1] . $sem;
        }

        $stripped = preg_replace('/^(cours|exercices?|exo|s[eé]rie)\s*:?\s*/iu', '', $s);
        $stripped = preg_replace('/\s+(cours|exercices?|exo|s[eé]rie)$/iu', '', $stripped);
        $stripped = trim(preg_replace('/\s+/u', ' ', $stripped));

        $result = $stripped !== '' ? $stripped : ($s !== '' ? $s : $fallback);

        return mb_strtoupper(mb_substr($result, 0, 1)) . mb_substr($result, 1);
    }

    /**
     * Download pedagogical file directly or redirect to clean lesson page.
     */
    public function download(string $slug, Request $request)
    {
        $robotsHeaders = [
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        $decodedSlug = trim(rawurldecode($slug));

        $lesson = Lesson::where('slug', $slug)
            ->orWhere('slug', $decodedSlug)
            ->orWhere('id', is_numeric($slug) ? (int) $slug : 0)
            ->first();

        if (! $lesson) {
            return redirect()->to(url('/niveau/1ac'), 301, $robotsHeaders);
        }

        $preferredType = $request->query('type');
        $filePath = $lesson->getDownloadableFilePath($preferredType);

        if (! $lesson->is_downloadable || empty($filePath) || ! Storage::disk('public')->exists($filePath)) {
            return redirect()->to(route('lessons.show', $lesson->slug), 301, $robotsHeaders);
        }

        try {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION) ?: 'pdf');
            $mime = match ($ext) {
                'pdf'         => 'application/pdf',
                'png'         => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'webp'        => 'image/webp',
                default       => 'application/octet-stream',
            };

            $fileName = Str::slug($lesson->title) . '-steinmath.' . $ext;

            return Storage::disk('public')->download($filePath, $fileName, [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        } catch (\Throwable $e) {
            return redirect()->to(route('lessons.show', $lesson->slug), 301, $robotsHeaders);
        }
    }

    /**
     * Stream inline PDF preview.
     */
    public function previewPdf(Lesson $lesson)
    {
        if (! $lesson->pdf_path || ! Storage::disk('public')->exists($lesson->pdf_path)) {
            abort(404, 'Fichier PDF non trouvé.');
        }

        $path = Storage::disk('public')->path($lesson->pdf_path);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . Str::slug($lesson->title) . '.pdf"',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    /**
     * Search lessons across all levels.
     */
    public function search(Request $request)
    {
        $rawTerm = (string) $request->input('q', '');
        $term = trim(strip_tags($rawTerm));
        $term = mb_substr($term, 0, 100);

        if (empty($term)) {
            return redirect()->route('home');
        }

        $escapedTerm = str_replace(['%', '_'], ['\%', '\_'], $term);

        $lessons = Lesson::with('level')
            ->where(function ($q) use ($escapedTerm) {
                $q->where('title', 'like', "%{$escapedTerm}%")
                  ->orWhere('chapter', 'like', "%{$escapedTerm}%")
                  ->orWhere('description', 'like', "%{$escapedTerm}%");
            })
            ->orderBy('order', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        $canonicalUrl = route('lessons.search');

        return view('lessons.search', compact('lessons', 'term', 'canonicalUrl'));
    }
}
