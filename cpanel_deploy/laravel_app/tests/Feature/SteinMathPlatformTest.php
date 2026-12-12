<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SteinMathPlatformTest extends TestCase
{
    public function test_homepage_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('SteinMath');
    }

    public function test_about_page_loads_with_dynamic_settings(): void
    {
        $response = $this->get('/a-propos');
        $response->assertStatus(200);
        $response->assertSee('À Propos de SteinMath');
    }

    public function test_levels_archive_page_loads(): void
    {
        $response = $this->get('/niveaux');
        $response->assertStatus(200);
        $response->assertSee('Collège');
        $response->assertSee('Tronc Commun');
        $response->assertSee('1ère Bac');
        $response->assertSee('2ème Bac');
    }

    public function test_single_level_page_loads(): void
    {
        $level = Level::where('code', '2BACSM')->first();
        $this->assertNotNull($level);

        $response = $this->get('/niveau/' . $level->slug);
        $response->assertStatus(200);
        $response->assertSee($level->name);
    }

    public function test_single_lesson_page_loads(): void
    {
        $lesson = Lesson::first();
        $this->assertNotNull($lesson);

        $response = $this->get('/cours/' . $lesson->slug);
        $response->assertStatus(200);
        $response->assertSee($lesson->title);
    }

    public function test_contact_page_loads_with_social_links(): void
    {
        $response = $this->get('/contact');
        $response->assertStatus(200);
        $response->assertSee("Contactez l'Équipe SteinMath", false);
        $response->assertSee('contact@steinmath.com');
    }

    public function test_contact_form_submits_successfully(): void
    {
        $response = $this->post('/contact', [
            'name' => 'Karim Alami',
            'email' => 'karim@example.com',
            'subject' => 'Question Mathématiques',
            'message' => 'Bonjour, merci pour cette excellente plateforme de mathématiques.',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('contact_messages', [
            'email' => 'karim@example.com',
        ]);
    }

    public function test_search_page_works(): void
    {
        $response = $this->get('/recherche?q=Suites');
        $response->assertStatus(200);
        $response->assertSee('Résultats de recherche');
    }

    public function test_filament_admin_login_loads(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
    }

    public function test_sitemap_xml_returns_valid_xml(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $response->assertSee('<urlset', false);
    }

    public function test_robots_txt_returns_text_content(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/plain', $response->headers->get('Content-Type'));
        $response->assertSee('User-agent: *');
        $response->assertSee('Disallow: /admin');
    }

    public function test_lesson_page_includes_schema_org_json_ld(): void
    {
        $lesson = Lesson::first();
        $this->assertNotNull($lesson);

        $response = $this->get('/cours/' . $lesson->slug);
        $response->assertStatus(200);
        $response->assertSee('https://schema.org', false);
        $response->assertSee('LearningResource', false);
        $response->assertSee('BreadcrumbList', false);
    }
}
