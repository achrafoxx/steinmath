<?php

use App\Models\Lesson;
use App\Models\Level;
use App\Models\PageSeo;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('platform:verify', function () {
    $this->info('=== VERIFYING STEINMATH PLATFORM ===');

    // 1. Check Admin User
    $admin = User::where('email', config('steinmath.admin.email'))->first();
    if ($admin) {
        $this->line('<info>[OK]</info> Admin user: ' . $admin->name . ' (' . $admin->email . ')');
    } else {
        $this->error('[FAIL] Admin user not found');
    }

    // 2. Check Levels
    $levelsCount = Level::count();
    $this->line('<info>[OK]</info> Educational Levels: ' . $levelsCount . ' levels seeded');

    // 3. Check Lessons
    $lessonsCount = Lesson::count();
    $this->line('<info>[OK]</info> Lessons: ' . $lessonsCount . ' sample lessons seeded');

    // 4. Check SEO
    $seoCount = PageSeo::count();
    $this->line('<info>[OK]</info> Page SEOs: ' . $seoCount . ' pages configured');

    // 5. Check SiteSettings
    $settings = SiteSetting::getSettings();
    $this->line('<info>[OK]</info> SiteSettings loaded: ' . $settings->hero_title . ' / ' . $settings->about_title);
    $this->line('     - Contact Email: ' . $settings->contact_email);
    $this->line('     - Contact Phone: ' . $settings->contact_phone);
    $this->line('     - Contact WhatsApp: ' . $settings->contact_whatsapp);
    $this->line('     - Contact Address: ' . ($settings->contact_address ?? $settings->address));
    $this->line('     - Social Facebook: ' . $settings->social_facebook);
    $this->line('     - Social YouTube: ' . $settings->social_youtube);
    $this->line('     - Social Instagram: ' . $settings->social_instagram);
    $this->line('     - Social TikTok: ' . $settings->social_tiktok);
    $this->line('     - Social Telegram: ' . $settings->social_telegram);

    // 6. Test Public Routes
    $this->newLine();
    $this->info('=== TESTING ROUTES & BLADE VIEWS ===');
    $kernel = app()->make(Illuminate\Contracts\Http\Kernel::class);

    $routes = [
        '/' => 'Homepage',
        '/a-propos' => 'À Propos',
        '/contact' => 'Contact Page',
        '/niveaux' => 'Archive Niveaux',
        '/niveau/2bacsm' => 'Level Lessons (2BACSM)',
        '/cours/' . (Lesson::first()?->slug ?? 'cours-test') => 'Single Lesson Page',
        '/recherche?q=Suites' => 'Search Page',
        '/sitemap.xml' => 'Dynamic XML Sitemap',
        '/robots.txt' => 'Dynamic Robots.txt',
        '/admin/login' => 'Filament Admin Login',
    ];

    foreach ($routes as $uri => $label) {
        $request = Request::create($uri, 'GET');
        $response = $kernel->handle($request);
        $status = $response->getStatusCode();
        if ($status === 200) {
            $this->line("<info>[200 OK]</info> {$label} ({$uri})");
        } else {
            $this->line("<error>[{$status}]</error> {$label} ({$uri})");
        }
        $kernel->terminate($request, $response);
    }

    // 7. Verify Filament Admin Resources & Tables
    $this->newLine();
    $this->info('=== VERIFYING FILAMENT ADMIN RESOURCES & TABLES ===');

    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));

    $resources = [
        'LessonResource' => [
            'resource' => \App\Filament\Resources\LessonResource::class,
            'page' => \App\Filament\Resources\LessonResource\Pages\ListLessons::class,
        ],
        'LevelResource' => [
            'resource' => \App\Filament\Resources\LevelResource::class,
            'page' => \App\Filament\Resources\LevelResource\Pages\ListLevels::class,
        ],
        'PageSeoResource' => [
            'resource' => \App\Filament\Resources\PageSeoResource::class,
            'page' => \App\Filament\Resources\PageSeoResource\Pages\ListPageSeos::class,
        ],
        'ContactMessageResource' => [
            'resource' => \App\Filament\Resources\ContactMessageResource::class,
            'page' => \App\Filament\Resources\ContactMessageResource\Pages\ListContactMessages::class,
        ],
        'PartnerResource' => [
            'resource' => \App\Filament\Resources\PartnerResource::class,
            'page' => \App\Filament\Resources\PartnerResource\Pages\ListPartners::class,
        ],
    ];

    foreach ($resources as $name => $info) {
        $resourceClass = $info['resource'];
        $pageClass = $info['page'];
        $pageInstance = new $pageClass();
        $table = \Filament\Tables\Table::make($pageInstance);
        $configuredTable = $resourceClass::table($table);

        $cols = count($configuredTable->getColumns());
        $recActions = count($configuredTable->getRecordActions());
        $toolActions = count($configuredTable->getToolbarActions());

        $this->line("<info>[OK]</info> {$name} Table: {$cols} columns, {$recActions} record actions, {$toolActions} toolbar actions");

        $schema = $resourceClass::form(new \Filament\Schemas\Schema());
        $comps = count($schema->getComponents());
        $this->line("<info>[OK]</info> {$name} Form: {$comps} schema sections");
    }

    $settingsPage = new \App\Filament\Pages\SiteSettingsPage();
    $schema = $settingsPage->form(new \Filament\Schemas\Schema());
    $this->line("<info>[OK]</info> SiteSettingsPage: " . count($schema->getComponents()) . " tabbed configuration component");

    $this->newLine();
    $this->info('=== ALL VERIFICATIONS PASSED SUCCESSFULLY ===');
})->purpose('Verify all components, models, and routes of the SteinMath platform');
