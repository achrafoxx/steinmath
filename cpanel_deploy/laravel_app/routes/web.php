<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

// SEO & Indexing
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Home
Route::get('/', [HomeController::class, 'index'])->name('home');

// Search
Route::get('/recherche', [LessonController::class, 'search'])->name('lessons.search');

// Niveaux archive
Route::get('/niveaux', [PageController::class, 'niveaux'])->name('niveaux');

// Level lessons
Route::get('/niveau/{slug}', [LessonController::class, 'byLevel'])->name('lessons.level');

// Explicit 301 Permanent Redirects for Legacy / Unslugified URLs reported in Search Console
Route::redirect('/cours/la-proportionnalite', '/niveau/1ac', 301);
Route::redirect('/cours/dm-03-semestre-2', '/niveau/1ac', 301);
Route::redirect('/cours/operations-sur-les-nombres-entiers-et-decimaux-steinmaths', '/niveau/1ac', 301);
Route::redirect('/cours/operations-sur-les-nombres-entiers-et-decimaux-steinmath', '/niveau/1ac', 301);
Route::redirect('/cours/nombres-relatifs-addition-et-soustractionnombres-relatifs-addition-et-soustraction', '/niveau/1ac', 301);

// Single lesson
Route::get('/cours/{slug}', [LessonController::class, 'show'])->name('lessons.show');

// Download PDF directly (with rate limiting)
Route::get('/cours/{slug}/telecharger', [LessonController::class, 'download'])
    ->where('slug', '.*')
    ->name('lessons.download')
    ->middleware('throttle:20,1');

// Inline PDF preview stream
Route::get('/cours/{lesson:slug}/apercu-pdf', [LessonController::class, 'previewPdf'])
    ->name('lessons.preview-pdf');

// Public Storage File Delivery (guarantees local preview iframe & storage link compatibility)
Route::get('/storage/{path}', function (string $path) {
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    
    $storageRoot = realpath($disk->path(''));
    $filePath = $disk->path($path);
    $realPath = realpath($filePath);

    if ($realPath === false || !str_starts_with($realPath, $storageRoot) || !file_exists($realPath)) {
        abort(404);
    }

    $mime = mime_content_type($realPath) ?: 'application/octet-stream';
    if (strtolower(pathinfo($realPath, PATHINFO_EXTENSION)) === 'pdf') {
        $mime = 'application/pdf';
    }

    return response()->file($realPath, [
        'Content-Type' => $mime,
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
    ]);
})->where('path', '.*')->name('storage.local');

// About
Route::get('/a-propos', [PageController::class, 'about'])->name('about');

// Contact
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'send'])
    ->name('contact.send')
    ->middleware('throttle:5,1');

// Pages Légales (Politique de Confidentialité & Conditions d'Utilisation)
Route::get('/politique-de-confidentialite', [PageController::class, 'privacy'])->name('privacy');
Route::get('/conditions-utilisation', [PageController::class, 'terms'])->name('terms');


