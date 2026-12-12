<?php

namespace Database\Seeders;

use App\Models\PageSeo;
use Illuminate\Database\Seeder;

class PageSeoSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'page_name' => 'home',
                'meta_title' => 'Cours de Mathématiques Maroc PDF, Séries d\'Exercices & Résumés — SteinMath',
                'meta_description' => 'Projet éducatif marocain de mathématiques du Collège au Baccalauréat (BIOF). Cours en PDF, résumés de chapitres, séries d\'exercices et sujets d\'examens.',
                'meta_keywords' => 'cours de mathématiques maroc pdf, séries exercices maths maroc, cours maths collège 1AC 2AC 3AC, tronc commun sciences maths pdf, 1ère bac maths, 2ème bac maths examens nationaux, steinmath',
                'og_image' => null,
            ],
            [
                'page_name' => 'about',
                'meta_title' => 'À Propos de SteinMath — Projet Éducatif Marocain de Mathématiques (BIOF)',
                'meta_description' => 'Découvrez la démarche pédagogique de SteinMath : cours de maths gratuits en PDF, résumés et séries d\'exercices du Collège au Baccalauréat au Maroc.',
                'meta_keywords' => 'steinmath maroc, mathématiques maroc, cours maths bac maroc, soutien scolaire maths maroc, séries exercices maths maroc, programme officiel biof',
                'og_image' => null,
            ],
            [
                'page_name' => 'contact',
                'meta_title' => 'Contactez SteinMath — Assistance Pédagogique & Informations',
                'meta_description' => 'Contactez l\'équipe pédagogique de SteinMath (contact@steinmath.com) pour toute question sur nos cours, séries d\'exercices et ressources mathématiques.',
                'meta_keywords' => 'contact steinmath, mathématiques maroc, assistance pédagogique maths, cours mathématiques biof',
                'og_image' => null,
            ],
            [
                'page_name' => 'levels_archive',
                'meta_title' => 'Tous les Niveaux de Mathématiques au Maroc (Collège, Tronc Commun, Bac) | SteinMath',
                'meta_description' => 'Accédez aux cours de maths par niveau : 1AC, 2AC, 3AC, Tronc Commun, 1ère Bac et 2ème Bac (SM, PC, SVT, Éco, Lettres). Résumés et séries d\'exercices PDF.',
                'meta_keywords' => 'cours maths collège maroc, tronc commun maths pdf, 1ere bac maths maroc, 2eme bac sciences maths pc svt, examens nationaux maths maroc, fiches maths pdf',
                'og_image' => null,
            ],
        ];

        foreach ($pages as $page) {
            PageSeo::updateOrCreate(
                ['page_name' => $page['page_name']],
                $page
            );
        }
    }
}
