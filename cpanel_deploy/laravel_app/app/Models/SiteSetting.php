<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        // Identity
        'site_logo',
        'site_favicon',
        // Hero & Slider
        'hero_title',
        'hero_subtitle',
        'hero_cta_text',
        'hero_cta_link',
        'slider_images',
        // Contact
        'contact_email',
        'contact_phone',
        'contact_whatsapp',
        'contact_address',
        'address',
        // About page
        'about_title',
        'about_subtitle',
        'about_content',
        'about_image',
        'about_stats',
        // Footer
        'footer_description',
        'footer_copyright',
        // Social media
        'social_facebook',
        'social_youtube',
        'social_instagram',
        'social_tiktok',
        'social_telegram',
        // SEO, Analytics & AdSense
        'google_analytics_id',
        'google_site_verification',
        'custom_head_scripts',
    ];

    protected $casts = [
        'slider_images' => 'array',
        'about_stats'   => 'array',
    ];

    /**
     * Always use the first (singleton) record, normalized for public compliance.
     */
    public static function getSettings(): self
    {
        $totalCountLabel = Lesson::cachedTotalCount() . '+';

        $defaults = [
            'hero_title'          => 'Maîtrisez les Mathématiques',
            'hero_subtitle'       => 'Des cours structurés par chapitre, des résumés méthodologiques et des séries d\'exercices PDF gratuites à télécharger, conformes au programme marocain BIOF.',
            'hero_cta_text'       => 'Explorer les Cours',
            'hero_cta_link'       => '/niveaux',
            'contact_email'       => 'contact@steinmath.com',
            'contact_phone'       => '+212 662-139336',
            'contact_whatsapp'    => '+212 662-139336',
            'contact_address'     => 'Marrakech, Royaume du Maroc',
            'address'             => 'Marrakech, Royaume du Maroc',
            'about_title'         => 'À Propos de SteinMath',
            'about_subtitle'      => 'Projet éducatif marocain indépendant dédié à la simplification des mathématiques du Collège au Baccalauréat',
            'about_content'       => "SteinMath est un projet éducatif marocain indépendant conçu pour accompagner les élèves tout au long de leur parcours secondaire en mathématiques (cursus international BIOF).\n\nDu Collège au Baccalauréat (Tronc Commun, 1ère Bac et 2ème Bac toutes filières confondues), nous rassemblons, structurons et mettons à disposition des cours complets, des résumés de chapitres, des séries d'exercices progressifs et des sujets d'évaluation au format PDF.\n\nNotre mission est d'offrir à chaque élève des repères méthodologiques clairs et rigoureux pour consolider ses acquis, maîtriser la rédaction mathématique et préparer sereinement ses devoirs surveillés ainsi que les examens régionaux et nationaux.\n\nL'ensemble des ressources publiées sur SteinMath est accessible librement et gratuitement, sans inscription obligatoire.",
            'about_stats'         => [
                ['number' => '100%', 'label' => 'Gratuit & Sans Inscription'],
                ['number' => '13', 'label' => 'Niveaux & Filières BIOF'],
                ['number' => $totalCountLabel, 'label' => 'Ressources & Supports PDF'],
                ['number' => '24/7', 'label' => 'Accès Libre en Ligne'],
            ],
            'footer_description'  => 'SteinMath est un projet éducatif marocain indépendant dédié aux mathématiques (Collège, Tronc Commun et Baccalauréat BIOF) : cours structurés, résumés et séries d\'exercices en PDF.',
            'footer_copyright'    => '© ' . date('Y') . ' SteinMath.com — Tous droits réservés.',
            'social_facebook'     => 'https://facebook.com/steinmath',
            'social_youtube'      => 'https://youtube.com/@steinmath',
            'social_instagram'    => 'https://instagram.com/steinmath',
            'social_tiktok'       => 'https://tiktok.com/@steinmath',
            'social_telegram'     => 'https://t.me/steinmath',
        ];

        try {
            $settings = static::firstOrCreate([], $defaults);
        } catch (\Throwable $e) {
            $settings = new static($defaults);
        }

        // Normalize public email
        if (empty($settings->contact_email)) {
            $settings->contact_email = 'contact@steinmath.com';
        }

        // Strip dummy Search Console placeholder token
        if (! empty($settings->google_site_verification) && preg_match('/(google-site-verification|verification-token|placeholder)/i', (string) $settings->google_site_verification)) {
            $settings->google_site_verification = null;
        }

        // Clean legacy video or unverified "exercices corrigés" claims in text settings
        if (! empty($settings->hero_subtitle)) {
            $settings->hero_subtitle = preg_replace('/,?\s*des explications vid[eé]os? d[eé]taill[eé]es\s*(et)?/iu', ', ', (string) $settings->hero_subtitle);
            $settings->hero_subtitle = preg_replace('/\bexercices corrig[eé]s\b/iu', 'séries d\'exercices', (string) $settings->hero_subtitle);
        }

        if (! empty($settings->footer_description)) {
            $settings->footer_description = preg_replace('/,?\s*(et\s+)?(des\s+)?vid[eé]os? explicatives(\s+pas\s+à\s+pas)?/iu', '', (string) $settings->footer_description);
            $settings->footer_description = preg_replace('/\bexercices corrig[eé]s\b/iu', 'séries d\'exercices', (string) $settings->footer_description);
        }

        if (! empty($settings->about_content)) {
            $cleanedAbout = preg_replace('/,?\s*(et\s+)?des vid[eé]os? explicatives(\s+pas\s+à\s+pas)?/iu', ' et des sujets d\'évaluation en PDF', (string) $settings->about_content);
            $cleanedAbout = preg_replace('/\bdes exercices corrig[eé]s\b/iu', 'des séries d\'exercices progressifs', (string) $cleanedAbout);
            $settings->about_content = $cleanedAbout;
        }

        // Unify dynamic lesson count inside about_stats
        $stats = is_array($settings->about_stats) && ! empty($settings->about_stats)
            ? $settings->about_stats
            : $defaults['about_stats'];

        foreach ($stats as $idx => $stat) {
            $num = (string) ($stat['number'] ?? '');
            $lbl = (string) ($stat['label'] ?? '');
            if (preg_match('/vid[eé]o/iu', $lbl)) {
                unset($stats[$idx]);
                continue;
            }
            if (preg_match('/(cours|ressources|fiches|pdf)/iu', $lbl) || preg_match('/^\d{3,}\+?$/', trim($num))) {
                $stats[$idx]['number'] = $totalCountLabel;
                $stats[$idx]['label'] = 'Ressources & Supports PDF';
            }
        }
        $settings->about_stats = array_values($stats);

        return $settings;
    }
}
