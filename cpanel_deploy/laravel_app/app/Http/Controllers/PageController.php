<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\PageSeo;
use App\Models\SiteSetting;

class PageController extends Controller
{
    public function about()
    {
        $seo = PageSeo::forPage('about');
        $settings = SiteSetting::getSettings();
        $totalLessons = Lesson::cachedTotalCount();

        return view('pages.about', compact('seo', 'settings', 'totalLessons'));
    }

    public function niveaux()
    {
        $seo = PageSeo::forPage('levels_archive');
        $settings = SiteSetting::getSettings();
        $levels = Level::withCount('lessons')->orderBy('order')->get()->groupBy('cycle');
        $totalLessons = Lesson::cachedTotalCount();

        return view('pages.niveaux', compact('seo', 'settings', 'levels', 'totalLessons'));
    }

    public function privacy()
    {
        $seo = (object) [
            'meta_title' => 'Politique de Confidentialité — SteinMath Maroc',
            'meta_description' => 'Politique de confidentialité, cookies Google AdSense et protection des données personnelles sur SteinMath conformément à la loi marocaine n° 09-08.',
            'meta_keywords' => 'confidentialité, données personnelles, cndp, loi 09-08 maroc, steinmath',
            'og_image' => null,
        ];
        $settings = SiteSetting::getSettings();

        return view('pages.privacy', compact('seo', 'settings'));
    }

    public function terms()
    {
        $seo = (object) [
            'meta_title' => 'Conditions Générales d\'Utilisation (CGU) — SteinMath Maroc',
            'meta_description' => 'Conditions Générales d\'Utilisation (CGU) de SteinMath Maroc : cadre d\'usage pédagogique des ressources PDF, respect des droits d\'auteur et signalement.',
            'meta_keywords' => 'cgu, conditions utilisation, propriété intellectuelle, droits auteur, cours maths maroc, fiches pdf, steinmath',
            'og_image' => null,
        ];
        $settings = SiteSetting::getSettings();

        return view('pages.terms', compact('seo', 'settings'));
    }
}
