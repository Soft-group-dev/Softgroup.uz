<?php

use App\Enums\PortfolioSection;
use App\Models\PortfolioEntry;
use App\Models\PortfolioProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('legacy portfolio entry points redirect to the shared login and dashboard', function () {
    $this->get('/admin/login')->assertRedirect(route('login'));
    $this->get('/admin')->assertRedirect(route('dashboard'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->where('logoUrl', asset('softgroup-logo.png'))
        ->where('portfolioAdmin', null)
        ->missing('activeEntries'));
});

test('administrators see the portfolio management sections on the dashboard', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    PortfolioProfile::create(['id' => PortfolioProfile::SINGLETON_ID, 'details' => ['name' => 'Softgroup Studio']]);
    PortfolioEntry::create(['section' => PortfolioSection::Projects]);
    PortfolioEntry::create(['section' => PortfolioSection::Projects, 'is_active' => false]);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('siteName', 'Softgroup Studio')
            ->where('activeEntries.services', 4)
            ->where('publishedContent', 5)
            ->where('visibleSections', 8)
            ->where('activeEntries.projects', 1)
            ->where('portfolioAdmin.profile', 'Sayt sozlamalari')
            ->where('portfolioAdmin.resume', 'Kompaniya profili')
            ->where('portfolioAdmin.sections', [
                ['id' => 'services', 'title' => 'Xizmatlar'],
                ['id' => 'projects', 'title' => 'Loyihalar'],
                ['id' => 'skills', 'title' => 'Texnologiyalar'],
                ['id' => 'journey', 'title' => 'Ish jarayoni'],
                ['id' => 'principles', 'title' => 'Tamoyillar'],
            ]));
});

test('the dashboard and portfolio administration share the appearance preference', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $settings = route('portfolio-admin.profile.edit');

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('class="dark"', false);
    $this->get($settings)->assertOk()->assertSee('class="dark"', false)->assertSee('admin-mobile-nav', false);

    $this->withUnencryptedCookie('appearance', 'light')->get($settings)
        ->assertOk()->assertDontSee('class="dark"', false);
    $this->get(route('dashboard'))->assertOk()->assertDontSee('class="dark"', false);
});
