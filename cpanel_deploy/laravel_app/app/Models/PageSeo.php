<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageSeo extends Model
{
    protected $table = 'page_seos';

    protected $fillable = [
        'page_name',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_image',
    ];

    public static function forPage(string $pageName): ?self
    {
        $record = rescue(fn () => static::where('page_name', $pageName)->first(), null, false);

        if ($record) {
            if (! empty($record->meta_title)) {
                $record->meta_title = preg_replace('/\bExercices Corrig[eé]s\b/iu', 'Séries d\'Exercices', $record->meta_title);
                $record->meta_title = preg_replace('/,?\s*(et\s+)?vid[eé]os?/iu', '', $record->meta_title);
            }
            if (! empty($record->meta_description)) {
                $record->meta_description = preg_replace('/\bexercices corrig[eé]s\b/iu', 'séries d\'exercices PDF', $record->meta_description);
                $record->meta_description = preg_replace('/\bexercices r[eé]solus\b/iu', 'séries d\'exercices', $record->meta_description);
                $record->meta_description = preg_replace('/,?\s*(et\s+)?(des\s+)?vid[eé]os?(\s+explicatives)?/iu', '', $record->meta_description);
            }
            if (! empty($record->meta_keywords)) {
                $record->meta_keywords = preg_replace('/\bexercices corrig[eé]s\b/iu', 'séries exercices pdf', $record->meta_keywords);
            }
        }

        return $record;
    }

    public static function getPageNames(): array
    {
        return [
            'home' => 'Accueil',
            'about' => 'À Propos',
            'contact' => 'Contact',
            'levels_archive' => 'Archive des Niveaux',
        ];
    }
}
