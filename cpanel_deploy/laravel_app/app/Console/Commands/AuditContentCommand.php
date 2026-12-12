<?php

namespace App\Console\Commands;

use App\Models\Lesson;
use Illuminate\Console\Command;

class AuditContentCommand extends Command
{
    protected $signature = 'steinmath:audit-content';

    protected $description = 'Read-only scan of lessons to flag level mismatches, unverified corrigé claims, and display title typos into storage/app/audit_report.csv';

    public function handle(): int
    {
        $this->info('=== STEINMATH CONTENT & CURRICULUM AUDIT (READ-ONLY) ===');

        $lessons = Lesson::with('level')
            ->orderBy('level_id', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $totalScanned = $lessons->count();
        $flaggedRows = [];
        $countsByFlag = [
            'LEVEL_MISMATCH' => 0,
            'PROMISES_CORRIGE' => 0,
            'TITLE_TYPO' => 0,
        ];

        foreach ($lessons as $lesson) {
            $levelCode = strtoupper(trim((string) ($lesson->level?->code ?? 'UNKNOWN')));
            $levelName = trim((string) ($lesson->level?->name ?? 'Inconnu'));
            $title = (string) ($lesson->title ?? '');
            $chapter = (string) ($lesson->chapter ?? '');
            $description = strip_tags((string) ($lesson->description ?? ''));
            $slug = (string) ($lesson->slug ?? '');

            $flags = [];
            $details = [];

            // 1. Check potential level mismatches
            $mismatchReasons = $this->detectLevelMismatches($levelCode, $title, $chapter);
            if (! empty($mismatchReasons)) {
                $flags[] = 'LEVEL_MISMATCH';
                $countsByFlag['LEVEL_MISMATCH']++;
                $details[] = 'Décalage programme (' . $levelCode . ') : ' . implode(', ', $mismatchReasons);
            }

            // 2. Check records where title/chapter/description promises "corrigé" or "corrigés"
            if (preg_match('/(\bcor\b|corrig[eé]s?|correction|r[eé]solus?)/iu', $title . ' ' . $chapter . ' ' . $description, $cm)) {
                $flags[] = 'PROMISES_CORRIGE';
                $countsByFlag['PROMISES_CORRIGE']++;
                $details[] = 'Mention de corrigé détectée (« ' . $cm[0] . ' ») — vérifier que le PDF inclut bien la solution';
            }

            // 3. Check common typos & raw uncleaned display titles (without altering slugs)
            $typoReasons = $this->detectTitleTypos($title, $chapter);
            if (! empty($typoReasons)) {
                $flags[] = 'TITLE_TYPO';
                $countsByFlag['TITLE_TYPO']++;
                $details[] = 'Orthographe / formatage titre : ' . implode(', ', $typoReasons);
            }

            if (! empty($flags)) {
                $flaggedRows[] = [
                    'lesson_id' => $lesson->id,
                    'level_code' => $levelCode,
                    'level_name' => $levelName,
                    'title' => $title,
                    'chapter' => $chapter,
                    'slug' => $slug,
                    'url' => rtrim(config('app.url', 'https://steinmath.com'), '/') . '/cours/' . rawurlencode($slug),
                    'flag_categories' => implode(' | ', $flags),
                    'flag_details' => implode(' ; ', $details),
                ];
            }
        }

        $csvPath = storage_path('app/audit_report.csv');
        $dir = dirname($csvPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $fp = fopen($csvPath, 'wb');
        if ($fp === false) {
            $this->error("Impossible d'écrire le fichier : {$csvPath}");
            return self::FAILURE;
        }

        // UTF-8 BOM for clean French accents in Excel / LibreOffice
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, [
            'lesson_id',
            'level_code',
            'level_name',
            'title',
            'chapter',
            'slug',
            'url',
            'flag_categories',
            'flag_details',
        ]);

        foreach ($flaggedRows as $row) {
            fputcsv($fp, array_values($row));
        }
        fclose($fp);

        $this->line("Total des cours analysés : {$totalScanned}");
        $this->line('Total des fiches signalées : ' . count($flaggedRows));
        $this->line('  - Décalages potentiels de niveau (LEVEL_MISMATCH) : ' . $countsByFlag['LEVEL_MISMATCH']);
        $this->line('  - Mentions de corrigé à vérifier (PROMISES_CORRIGE) : ' . $countsByFlag['PROMISES_CORRIGE']);
        $this->line('  - Coquilles / titres bruts à relire (TITLE_TYPO) : ' . $countsByFlag['TITLE_TYPO']);
        $this->info("Rapport CSV exporté avec succès : {$csvPath}");

        return self::SUCCESS;
    }

    protected function detectLevelMismatches(string $levelCode, string $title, string $chapter): array
    {
        $text = $title . ' ' . $chapter;
        $reasons = [];

        $forbiddenByLevel = [
            '2BACSHL' => [
                '/\blimites?\b/iu' => 'limites (vérifier adéquation filière lettres)',
                '/\bhomographiques?\b/iu' => 'homographique',
                '/\blogarithmes?\b/iu' => 'logarithme (vérifier programme SHL)',
                '/\bint[eé]grales?\b|\bprimitives?\b/iu' => 'intégrale / primitive (filière scientifique)',
                '/\bcomplexes?\b/iu' => 'nombres complexes (filière scientifique)',
                '/\bbarycentres?\b|\bproduit\s+vectoriel\b|\barithm[eé]tiques?\b|\bmatrices?\b|\btrigonom[eé]tr/iu' => 'notion exclusive sciences',
                '/\b(SM|SX|PC|SVT)[\s\-_]*\d{4}/i' => 'code examen filière scientifique',
            ],
            '1BACSHL' => [
                '/\blogarithmes?\b|\bexponentielles?\b|\bint[eé]grales?\b|\bprimitives?\b|\bcomplexes?\b/iu' => 'programme 2ème Bac / Sciences',
                '/\bhomographiques?\b|\bbarycentres?\b|\bproduit\s+scalaire\b|\brotation\b|\barithm[eé]tiques?\b/iu' => 'programme filière scientifique',
                '/\blimites?\b/iu' => 'limites (vérifier adéquation 1BACSHL)',
            ],
            'TCL' => [
                '/\blimites?\b|\bd[eé]riv[eé]e?s?\b|\bd[eé]rivation\b|\blogarithmes?\b|\bexponentielles?\b|\bint[eé]grales?\b|\bcomplexes?\b/iu' => 'analyse cycle Bac',
                '/\bbarycentres?\b|\bproduit\s+scalaire\b|\bhomographiques?\b|\bsuites?\b/iu' => 'hors programme Tronc Commun Lettres',
            ],
            '1AC' => [
                '/\bracines?\s+carr[eé]e?s?\b|\bidentit[eé]s?\s+remarquables?\b|\bthal[eè]s\b|\bpythagore\b/iu' => 'programme 2AC / 3AC',
                '/\bcosinus\b|\bsinus\b|\btrigonom[eé]tr|\bvecteurs?\b|\btranslations?\b|\bin[eé]quations?\b|\bfonctions?\b/iu' => 'hors programme 1AC',
                '/\blimites?\b|\bd[eé]riv|\blogarithm|\bcomplexes?\b|\bsuites?\b|\bint[eé]gral/iu' => 'programme Lycée',
            ],
            '2AC' => [
                '/\bracines?\s+carr[eé]e?s?\b|\bthal[eè]s\b|\bsinus\b|\btangentes?\b|\bfonctions?\s+affines?\b/iu' => 'programme 3AC',
                '/\blimites?\b|\bd[eé]riv|\blogarithm|\bcomplexes?\b|\bsuites?\b|\bint[eé]gral/iu' => 'programme Lycée',
            ],
            '3AC' => [
                '/\blimites?\b|\bcontinuit[eé]\b|\bd[eé]riv|\blogarithm|\bexponentiel|\bcomplexes?\b|\bsuites?\b|\bint[eé]gral|\bbarycentres?\b|\bproduit\s+scalaire\b/iu' => 'programme Lycée',
            ],
        ];

        if (isset($forbiddenByLevel[$levelCode])) {
            foreach ($forbiddenByLevel[$levelCode] as $pattern => $label) {
                if (preg_match($pattern, $text)) {
                    $reasons[] = $label;
                }
            }
        }

        // Cross-level code embedded in title (e.g. "1BSX" inside 2BACSM)
        $codePatterns = [
            '1AC' => '/\b1\s*AC\b/i',
            '2AC' => '/\b2\s*AC\b/i',
            '3AC' => '/\b3\s*AC\b/i',
            'TCS' => '/\bTC\s*S\b/i',
            '1BACSM' => '/\b1\s*B(?:AC)?\s*SM\b/i',
            '1BACSX' => '/\b1\s*B(?:AC)?\s*SX\b/i',
            '2BACSM' => '/\b2\s*B(?:AC)?\s*SM\b/i',
            '2BACSX' => '/\b2\s*B(?:AC)?\s*SX\b/i',
            '2BACSHL' => '/\b2\s*B(?:AC)?\s*SHL\b/i',
        ];
        foreach ($codePatterns as $otherCode => $regex) {
            if ($otherCode !== $levelCode && preg_match($regex, $text)) {
                $reasons[] = "mention du code {$otherCode} dans un cours {$levelCode}";
            }
        }

        return array_values(array_unique($reasons));
    }

    protected function detectTitleTypos(string $title, string $chapter): array
    {
        $combined = $title . ' | ' . $chapter;
        $typos = [];

        $patterns = [
            '/\bles\s+suite\b/iu' => '« Les suite » (accord pluriel manquant)',
            '/\bnumeriques?\b/u' => '« numerique(s) » (accent aigu manquant)',
            '/\bprobabilites?\b/iu' => '« Probabilites » (accent manquant)',
            '/\b(2BSHL|1BSHL|1BSX|1BSM|2BSM|2BSX)\b/i' => 'abréviation brute de filière dans le titre',
            '/\b(intgrale|ntion|cacul|vecteures|exercies|examan|contole|logarithmiqes|introducton)\b/iu' => 'faute de frappe détectée',
            '/\b(derivation|continuite|geometrie|symetrie|theoreme|generalite)\b/u' => 'accent français manquant',
            '/\b(equation|inequation)s?\b/u' => 'accent initial manquant sur Équation/Inéquation',
            '/steinmaths?/iu' => 'mention « steinmath » résiduelle dans le titre brut',
            '/_|--/' => 'underscores ou doubles tirets bruts',
            '/([A-Za-zÀ-ÿ]{5,})\1/u' => 'mot dupliqué collé dans le titre',
        ];

        foreach ($patterns as $regex => $reason) {
            if (preg_match($regex, $combined)) {
                $typos[] = $reason;
            }
        }

        return $typos;
    }
}
