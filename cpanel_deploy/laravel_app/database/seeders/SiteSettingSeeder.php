<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::updateOrCreate(
            ['id' => 1],
            [
                'hero_title'          => 'Maîtrisez les Mathématiques',
                'hero_subtitle'       => 'Des cours de qualité pour les élèves marocains du Collège au Baccalauréat — gratuits et accessibles partout.',
                'hero_cta_text'       => 'Explorer les Cours',
                'hero_cta_link'       => '/niveaux',
                'slider_images'       => [
                    ['image' => null, 'caption' => 'Cours de Mathématiques - Collège', 'subtitle' => '1AC, 2AC, 3AC'],
                    ['image' => null, 'caption' => 'Tronc Commun Sciences & Lettres',   'subtitle' => 'TCS, TCL'],
                    ['image' => null, 'caption' => 'Baccalauréat - 1ère & 2ème Année', 'subtitle' => 'SM, SX, ECO, SHL'],
                ],
                'contact_email'       => 'contact@steinmath.com',
                'contact_phone'       => '+212 662-139336',
                'contact_whatsapp'    => '+212 662-139336',
                'contact_address'     => 'Marrakech, Royaume du Maroc',
                'address'             => 'Marrakech, Royaume du Maroc',
                'about_title'         => 'À Propos de SteinMath',
                'about_subtitle'      => 'Projet éducatif marocain indépendant dédié à la simplification des mathématiques du Collège au Baccalauréat',
                'about_content'       => "SteinMath est un projet éducatif marocain indépendant conçu pour accompagner les élèves tout au long de leur parcours secondaire en mathématiques (cursus international BIOF).\n\nDu Collège au Baccalauréat (Tronc Commun, 1ère Bac et 2ème Bac toutes filières confondues), nous rassemblons, structurons et mettons à disposition des cours complets, des résumés de chapitres, des séries d'exercices progressifs et des sujets d'évaluation au format PDF.\n\nNotre mission est d'offrir à chaque élève des repères méthodologiques clairs et rigoureux pour consolider ses acquis et préparer sereinement ses devoirs surveillés ainsi que les examens régionaux et nationaux.\n\nToutes nos ressources sont accessibles librement et gratuitement, sans inscription obligatoire.",
                'about_stats'         => [
                    ['number' => '100%', 'label' => 'Gratuit & Sans Inscription'],
                    ['number' => '13', 'label' => 'Niveaux & Séries Marocaines'],
                    ['number' => '500+', 'label' => 'Ressources & Cours PDF'],
                    ['number' => '24/7', 'label' => 'Accès Illimité'],
                ],
                'footer_description'  => 'SteinMath est la plateforme pédagogique gratuite dédiée aux mathématiques pour le cursus marocain, du Collège au Baccalauréat.',
                'footer_copyright'    => '© ' . date('Y') . ' SteinMath.com — Tous droits réservés.',
                'social_facebook'     => 'https://facebook.com/steinmath',
                'social_youtube'      => 'https://youtube.com/@steinmath',
                'social_instagram'    => 'https://instagram.com/steinmath',
                'social_tiktok'       => 'https://tiktok.com/@steinmath',
                'social_telegram'     => 'https://t.me/steinmath',
            ]
        );
    }
}
