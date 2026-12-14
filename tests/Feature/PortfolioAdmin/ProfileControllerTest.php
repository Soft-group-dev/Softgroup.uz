<?php

use App\Enums\PortfolioHomeSection;
use App\Models\PortfolioProfile;
use App\Models\User;
use Database\Seeders\PortfolioSeeder;

test('publishes shared settings and the selected translation', function () {
    $this->seed(PortfolioSeeder::class);
    $admin = User::factory()->create(['is_admin' => true]);
    $profile = PortfolioProfile::findOrFail(PortfolioProfile::SINGLETON_ID);
    $resumePath = 'portfolio/resumes/current.pdf';
    $profile->update(['details' => array_replace($profile->details, ['resume_path' => $resumePath])]);
    $details = array_replace($profile->details, ['email' => 'contact@example.test', 'telegram_url' => 'https://t.me/example_company']);
    $translations = $profile->translations;
    $translations['ru']['hero_cta'] = 'Обсудим детали проекта';
    $translations['ru']['location'] = 'Андижан';
    $translations['ru']['about_first'] = ['html' => '<p><em>Описание компании</em></p>'];

    $this->actingAs($admin)->get(route('portfolio-admin.profile.edit'))->assertOk()->assertDontSee('name="details[resume]"', false);
    $this->put(route('portfolio-admin.profile.update', ['lang' => 'ru']), compact('details', 'translations'))
        ->assertRedirect(route('portfolio-admin.profile.edit'))
        ->assertSessionHas('status', 'Изменения сохранены.');

    expect($profile->fresh()->details['email'])->toBe('contact@example.test');
    expect($profile->fresh()->resumePath())->toBe($resumePath);
    $this->get('/ru')->assertOk()->assertSeeText('Андижан')->assertSee('mailto:contact@example.test')
        ->assertSee('<em>Описание компании</em>', false)
        ->assertSeeText('Обсудим детали проекта')
        ->assertSee('https://t.me/example_company');
    $this->get('/en')->assertOk()->assertSeeText('Based in Uzbekistan.');
});

test('lets administrators hide and restore every home section independently', function () {
    $this->seed(PortfolioSeeder::class);
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $settings = route('portfolio-admin.profile.edit');
    $url = fn (PortfolioHomeSection $section) => route('portfolio-admin.profile.sections.update', ['section' => $section]);
    $home = $this->get('/en')->assertOk();
    $form = $this->get($settings)->assertOk();

    foreach (PortfolioHomeSection::cases() as $section) {
        $home->assertSee('id="'.$section->value.'"', false);
        $form->assertSee('action="'.$url($section).'"', false);
    }

    $this->patch($url(PortfolioHomeSection::About), ['visible' => '0'])->assertRedirect($settings.'#section-visibility');
    $this->get('/ru')->assertOk()->assertDontSee('id="about"', false)
        ->assertSee('id="expertise"', false)->assertSee('id="principles"', false);

    foreach (PortfolioHomeSection::cases() as $section) {
        $this->patch($url($section), ['visible' => '0'])->assertRedirect($settings.'#section-visibility');
    }

    $home = $this->get('/en')->assertOk()
        ->assertDontSee('href="#service-2"', false)
        ->assertSee('href="#top"', false);

    foreach (PortfolioHomeSection::cases() as $section) {
        $home->assertDontSee('id="'.$section->value.'"', false)
            ->assertDontSee('href="#'.$section->value.'"', false);
    }

    $this->get('/en/work/grantform')->assertOk()->assertDontSee('href="'.route('en.home').'#work"', false);
    $this->patch($url(PortfolioHomeSection::Work), ['visible' => '1'])->assertRedirect($settings.'#section-visibility');
    $this->get('/en')->assertOk()->assertSee('id="work"', false)->assertSee('href="#work"', false);
});

test('protects section visibility updates and validates the section and state', function () {
    $url = route('portfolio-admin.profile.sections.update', ['section' => PortfolioHomeSection::Work]);
    $settings = route('portfolio-admin.profile.edit');

    $this->patch($url, ['visible' => '0'])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->patch($url, ['visible' => '0'])->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->from($settings)->patch($url, ['visible' => '2'])
        ->assertRedirect($settings)->assertSessionHasErrors('visible');
    $this->patch('/admin/profile/sections/invalid', ['visible' => '0'])->assertNotFound();
    $this->assertDatabaseCount('portfolio_profiles', 0);
});
