<?php

namespace App\Console\Commands;

use App\Models\Lesson;
use App\Models\PageSeo;
use App\Models\SiteSetting;
use App\Support\BiofSummaryBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class GenerateSummariesCommand extends Command
{
    protected $signature = 'steinmath:generate-summaries {--force : Regenerate summaries for all lessons regardless of existing length}';

    protected $description = 'Self-contained Moroccan BIOF curriculum summary generator (180–250 words HTML) for lessons with generic or short descriptions';

    public function handle(): int
    {
        $this->info('=== STEINMATH CURRICULUM SUMMARY GENERATOR (BIOF) ===');

        $force = (bool) $this->option('force');
        $builder = new BiofSummaryBuilder();

        // 1. Clean legacy DB settings & PageSeo records for 100% AdSense/SEO consistency
        $this->cleanDatabaseMetadata();

        // 2. Scan and update target lessons
        $lessons = Lesson::with('level')->orderBy('id', 'asc')->get();
        $totalLessons = $lessons->count();
        $updatedCount = 0;
        $skippedCount = 0;
        $minWords = PHP_INT_MAX;
        $maxWords = 0;

        foreach ($lessons as $lesson) {
            $rawDesc = trim((string) ($lesson->description ?? ''));
            $plainDesc = trim(strip_tags($rawDesc));
            $plainLen = mb_strlen($plainDesc);
            $isBoilerplate = $rawDesc === ''
                || $plainLen < 300
                || (bool) preg_match('/^Consultez le cours\/document de math/iu', $plainDesc)
                || (bool) preg_match('/^Consultez le cours\/document/iu', $plainDesc);

            if (! $force && ! $isBoilerplate) {
                $skippedCount++;
                continue;
            }

            $summaryHtml = $builder->generate($lesson);
            $words = count(preg_split('/\s+/u', trim(strip_tags($summaryHtml))));
            $minWords = min($minWords, $words);
            $maxWords = max($maxWords, $words);

            $lesson->description = $summaryHtml;
            $lesson->save();
            $updatedCount++;
        }

        rescue(fn () => Cache::forget(Lesson::TOTAL_COUNT_CACHE_KEY), null, false);

        $this->line("Total des leçons en base : {$totalLessons}");
        $this->line("Résumés pédagogiques HTML générés / mis à jour : {$updatedCount}");
        $this->line("Leçons déjà dotées d'un résumé unique (>= 300 car.) conservées : {$skippedCount}");
        if ($updatedCount > 0) {
            $this->line("Calibrage longueur des résumés générés : {$minWords} à {$maxWords} mots (balises <p>, <ul>, <li>, <strong> uniquement).");
        }
        $this->info('Génération des résumés BIOF terminée avec succès.');

        return self::SUCCESS;
    }

    protected function cleanDatabaseMetadata(): void
    {
        try {
            $totalCountLabel = Lesson::count() . '+';
            $settings = SiteSetting::first();
            if ($settings) {
                $dirty = false;

                if (empty($settings->contact_email)) {
                    $settings->contact_email = 'contact@steinmath.com';
                    $dirty = true;
                }

                if (! empty($settings->google_site_verification) && preg_match('/(google-site-verification|verification-token|placeholder)/i', (string) $settings->google_site_verification)) {
                    $settings->google_site_verification = null;
                    $dirty = true;
                }

                if (! empty($settings->about_content) && preg_match('/(vid[eé]os? explicatives|exercices corrig[eé]s)/iu', (string) $settings->about_content)) {
                    $settings->about_content = "SteinMath est un projet éducatif marocain indépendant conçu pour accompagner les élèves tout au long de leur parcours secondaire en mathématiques (cursus international BIOF).\n\nDu Collège au Baccalauréat (Tronc Commun, 1ère Bac et 2ème Bac toutes filières confondues), nous rassemblons, structurons et mettons à disposition des cours complets, des résumés de chapitres, des séries d'exercices progressifs et des sujets d'évaluation au format PDF.\n\nNotre mission est d'offrir à chaque élève des repères méthodologiques clairs et rigoureux pour consolider ses acquis et préparer sereinement ses devoirs surveillés ainsi que les examens régionaux et nationaux.\n\nToutes nos ressources sont accessibles librement et gratuitement, sans inscription obligatoire.";
                    $dirty = true;
                }

                if (! empty($settings->footer_description) && preg_match('/(vid[eé]os?|exercices corrig[eé]s)/iu', (string) $settings->footer_description)) {
                    $settings->footer_description = 'SteinMath est un projet éducatif marocain indépendant dédié aux mathématiques (Collège, Tronc Commun et Baccalauréat BIOF) : cours structurés, résumés et séries d\'exercices en PDF.';
                    $dirty = true;
                }

                $settings->about_stats = [
                    ['number' => $totalCountLabel, 'label' => 'Ressources & Supports PDF'],
                    ['number' => '13', 'label' => 'Niveaux & Filières BIOF'],
                    ['number' => '100%', 'label' => 'Gratuit & Sans Inscription'],
                    ['number' => '24/7', 'label' => 'Accès Libre en Ligne'],
                ];
                $dirty = true;

                if ($dirty) {
                    $settings->save();
                    $this->line('Paramètres globaux (site_settings) mis à jour : contact@steinmath.com, compteur dynamique et retrait du jeton factice.');
                }
            }

            $seos = PageSeo::all();
            foreach ($seos as $seo) {
                $seoDirty = false;
                if (! empty($seo->meta_title) && preg_match('/(Exercices Corrig[eé]s|vid[eé]os?)/iu', $seo->meta_title)) {
                    $seo->meta_title = preg_replace('/\bExercices Corrig[eé]s\b/iu', 'Séries d\'Exercices', $seo->meta_title);
                    $seo->meta_title = trim(preg_replace('/,?\s*(et\s+)?vid[eé]os?/iu', '', $seo->meta_title));
                    $seoDirty = true;
                }
                if (! empty($seo->meta_description) && preg_match('/(exercices corrig[eé]s|exercices r[eé]solus|vid[eé]os?)/iu', $seo->meta_description)) {
                    $seo->meta_description = preg_replace('/\bexercices (corrig[eé]s|r[eé]solus)\b/iu', 'séries d\'exercices PDF', $seo->meta_description);
                    $seo->meta_description = trim(preg_replace('/,?\s*(et\s+)?(des\s+)?vid[eé]os?(\s+explicatives)?/iu', '', $seo->meta_description));
                    $seoDirty = true;
                }
                if (! empty($seo->meta_keywords) && preg_match('/exercices corrig[eé]s/iu', $seo->meta_keywords)) {
                    $seo->meta_keywords = preg_replace('/\bexercices corrig[eé]s\b/iu', 'séries exercices pdf', $seo->meta_keywords);
                    $seoDirty = true;
                }
                if ($seoDirty) {
                    $seo->save();
                }
            }
        } catch (\Throwable $e) {
            // Non-blocking if optional tables are unavailable in test environments
        }
    }
}
