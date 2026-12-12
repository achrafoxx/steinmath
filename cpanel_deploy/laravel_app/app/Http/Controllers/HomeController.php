<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\PageSeo;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::getSettings();
        $seo = PageSeo::forPage('home');

        $latestLessons = Lesson::with('level')
            ->orderBy('order', 'asc')
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        $levels = Level::orderBy('order')->get()->groupBy('cycle');

        $totalLessons = Lesson::cachedTotalCount();
        $totalDownloads = Lesson::where('is_downloadable', true)->whereNotNull('pdf_path')->count();

        return view('home', compact(
            'settings',
            'seo',
            'latestLessons',
            'levels',
            'totalLessons',
            'totalDownloads'
        ));
    }
}
