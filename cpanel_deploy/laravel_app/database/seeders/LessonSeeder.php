<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Level;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LessonSeeder extends Seeder
{
    public function run(): void
    {
        $sampleLessons = [
            [
                'level_code' => '2BACSM',
                'title' => 'Les Suites Numériques',
                'chapter' => 'Analyse',
                'description' => 'Étude complète des suites arithmétiques, géométriques et récurrentes. Ce cours couvre les définitions, les propriétés fondamentales et les méthodes de calcul de la limite d\'une suite.',
                'video_type' => 'youtube',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_downloadable' => true,
            ],
            [
                'level_code' => '2BACSM',
                'title' => 'Continuité et Dérivabilité',
                'chapter' => 'Analyse',
                'description' => 'Cours complet sur la continuité et la dérivabilité des fonctions. Théorèmes fondamentaux et applications.',
                'video_type' => 'youtube',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_downloadable' => true,
            ],
            [
                'level_code' => '2BACSM',
                'title' => 'Calcul Intégral',
                'chapter' => 'Analyse',
                'description' => 'Introduction au calcul intégral : primitives, intégrale de Riemann, théorème fondamental du calcul intégral.',
                'video_type' => 'none',
                'video_url' => null,
                'is_downloadable' => true,
            ],
            [
                'level_code' => '1BACSM',
                'title' => 'Trigonométrie',
                'chapter' => 'Analyse',
                'description' => 'Étude des fonctions trigonométriques : sin, cos, tan. Formules d\'addition et de duplication.',
                'video_type' => 'youtube',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_downloadable' => true,
            ],
            [
                'level_code' => '1BACSM',
                'title' => 'Logarithme Népérien',
                'chapter' => 'Analyse',
                'description' => 'La fonction logarithme népérien : définition, propriétés algébriques, étude et représentation graphique.',
                'video_type' => 'none',
                'video_url' => null,
                'is_downloadable' => false,
            ],
            [
                'level_code' => 'TCS',
                'title' => 'Vecteurs et Repérage',
                'chapter' => 'Géométrie',
                'description' => 'Introduction aux vecteurs dans le plan : définition, opérations, repérage cartésien.',
                'video_type' => 'youtube',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_downloadable' => true,
            ],
            [
                'level_code' => '3AC',
                'title' => 'Les Équations du Premier Degré',
                'chapter' => 'Algèbre',
                'description' => 'Résolution des équations et inéquations du premier degré à une inconnue.',
                'video_type' => 'youtube',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_downloadable' => true,
            ],
            [
                'level_code' => '3AC',
                'title' => 'Statistiques Descriptives',
                'chapter' => 'Statistiques',
                'description' => 'Collecte, organisation et représentation graphique des données statistiques. Moyennes et mesures de dispersion.',
                'video_type' => 'none',
                'video_url' => null,
                'is_downloadable' => true,
            ],
        ];

        foreach ($sampleLessons as $index => $data) {
            $level = Level::where('code', $data['level_code'])->first();
            if (!$level) {
                continue;
            }

            $title = $data['title'];
            $slug = Str::slug($title . '-' . $data['level_code']);
            $counter = 1;
            $baseSlug = $slug;
            while (Lesson::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            $seedPdf = 'lessons/pdfs/cours-mathematiques-steinmath.pdf';

            Lesson::updateOrCreate(
                ['slug' => $slug],
                [
                    'level_id' => $level->id,
                    'title' => $title,
                    'slug' => $slug,
                    'chapter' => $data['chapter'],
                    'description' => $data['description'],
                    'pdf_path' => $data['is_downloadable'] ? $seedPdf : null,
                    'video_type' => $data['video_type'],
                    'video_url' => $data['video_url'],
                    'video_path' => null,
                    'is_downloadable' => $data['is_downloadable'],
                    'views_count' => rand(50, 500),
                    'order' => $index + 1,
                ]
            );
        }
    }
}
