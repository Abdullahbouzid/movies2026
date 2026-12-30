<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_expose_theme_and_language_controls(): void
    {
        $this->get('/movies')
            ->assertOk()
            ->assertSee('data-theme-set="light"', false)
            ->assertSee('data-theme-set="dark"', false)
            ->assertSee(route('locale.switch', ['locale' => 'en']), false);
    }

    public function test_switching_locale_renders_english_chrome_left_to_right(): void
    {
        $this->get('/locale/en?to='.url('/tv'))
            ->assertRedirect(url('/tv'));

        $this->get('/tv')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Night')
            ->assertSee('Local time');
    }

    public function test_locale_switch_rejects_unsupported_languages(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_locale_switch_ignores_off_site_redirects(): void
    {
        $this->get('/locale/en?to=https://evil.example.com')
            ->assertRedirect(url('/'));
    }

    public function test_admin_panel_is_bilingual_and_theme_aware(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('data-theme-set="dark"', false)
            ->assertSee('لوحة التحكم')
            ->assertSee('AR');

        $this->get('/locale/en?to='.url('/admin'));

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Dashboard')
            ->assertSee('QR check-in')
            ->assertSee('Treasury');
    }

    public function test_login_page_is_translated_and_theme_aware(): void
    {
        $this->get('/locale/en?to='.url('/admin/login'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee('Email')
            ->assertSee('data-theme-set="light"', false);
    }

    public function test_club_and_cafe_pages_include_the_theme_layer(): void
    {
        foreach (['/club', '/cafe'] as $url) {
            $this->get($url)->assertOk();
        }

        foreach (['club', 'cafe'] as $page) {
            $html = file_get_contents(public_path("site/{$page}.html"));

            $this->assertStringContainsString('cp-shell.js', $html);
            $this->assertStringContainsString('data-theme-set="dark"', $html);
            $this->assertStringContainsString('/locale/en', $html);
        }
    }
}
