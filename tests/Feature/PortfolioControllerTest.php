<?php

use App\Enums\PortfolioSection;
use App\Models\PortfolioEntry;
use App\Models\PortfolioProfile;
use App\Models\User;
use Database\Seeders\PortfolioSeeder;
use Database\Seeders\SoftgroupSeeder;

test('renders the Softgroup company website in the requested language', function (string $url, string $language, string $heading, string $workUrl) {
    $this->seed(PortfolioSeeder::class);

    $this->get($url)->assertOk()
        ->assertSee('lang="'.$language.'"', false)
        ->assertSeeText($heading)
        ->assertSee($workUrl)
        ->assertSee('data-src="'.asset('media/softgroup-layers.mp4').'"', false)
        ->assertSee('href="#service-2"', false)
        ->assertSee('id="service-2"', false)
        ->assertSeeInOrder([
            '<li data-hero-lift>PHP</li>',
            '<li data-hero-lift>Laravel</li>',
            '<li data-hero-lift>PostgreSQL</li>',
            '<li data-hero-lift>Vue</li>',
            '<li data-hero-lift>Python</li>',
        ], false)
        ->assertSee('https://t.me/azimov_Yusuf')
        ->assertSee('"@type":"Organization"', false)
        ->assertDontSee('src="'.route('portfolio.photo.show').'"', false);
})->with([
    'default Uzbek' => ['/', 'uz', 'Biznes uchun', '/work/grantform'],
    'English' => ['/en', 'en', 'Software built', '/en/work/grantform'],
    'Russian' => ['/ru', 'ru', 'ИТ-решения', '/ru/work/grantform'],
]);

test('rebrands an existing site while retaining its projects and uploaded files', function () {
    $profile = PortfolioProfile::create([
        'id' => PortfolioProfile::SINGLETON_ID,
        'details' => [
            'name' => 'Old site',
            'email' => 'contact@example.test',
            'logo_path' => 'portfolio/logos/custom.png',
            'resume_path' => 'portfolio/resumes/current.pdf',
            'about_photo_path' => 'portfolio/profile-photos/current.jpg',
        ],
    ]);
    $project = PortfolioEntry::create([
        'section' => PortfolioSection::Projects,
        'slug' => 'my-project',
        'translations' => ['en' => ['name' => 'My project']],
    ]);
    $milestone = PortfolioEntry::create([
        'section' => PortfolioSection::Journey,
        'translations' => ['en' => ['name' => 'Personal milestone']],
    ]);

    $this->seed(SoftgroupSeeder::class);
    $this->seed(SoftgroupSeeder::class);

    $profile->refresh();
    expect($profile->details)->toMatchArray([
        'name' => 'Softgroup',
        'email' => 'contact@example.test',
        'logo_path' => 'portfolio/logos/custom.png',
        'resume_path' => 'portfolio/resumes/current.pdf',
        'about_photo_path' => 'portfolio/profile-photos/current.jpg',
        'resume_visible' => false,
        'about_photo_visible' => false,
    ]);
    expect($project->refresh()->is_active)->toBeTrue();
    expect($milestone->refresh()->is_active)->toBeFalse();
    expect(PortfolioEntry::query()->where('section', PortfolioSection::Journey)->active()->count())->toBe(4);
    $this->get('/en')->assertOk()->assertSeeText('Discovery')->assertDontSeeText('Personal milestone');
    $this->get('/en/work/my-project')->assertOk()->assertSeeText('My project · Softgroup');
});

test('removes old milestones from a previously rebranded admin without removing company entries', function () {
    $this->seed(PortfolioSeeder::class);
    $profile = PortfolioProfile::findOrFail(PortfolioProfile::SINGLETON_ID);
    $profile->update(['details' => array_replace($profile->details, ['github' => 'https://github.com/Tabascoussef'])]);
    $milestone = PortfolioEntry::create([
        'section' => PortfolioSection::Journey,
        'is_active' => false,
        'details' => [],
        'translations' => ['uz' => ['name' => 'Kompyuter injiniringi'], 'en' => ['name' => 'Computer Engineering']],
    ]);

    $this->seed(SoftgroupSeeder::class);
    $this->seed(SoftgroupSeeder::class);

    $this->assertModelExists($milestone);
    expect($profile->refresh()->details['github'])->toBe('https://github.com/Soft-group-dev');
    expect(PortfolioEntry::query()->where('section', PortfolioSection::Journey)->active()->count())->toBe(4);
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin/journey')->assertOk()
        ->assertSeeText('Vazifani aniqlash')->assertDontSeeText('Kompyuter injiniringi');
    $this->get('/admin/journey/'.$milestone->id.'/edit')->assertNotFound();
});

test('keeps the project slug when changing languages', function () {
    $this->seed(PortfolioSeeder::class);

    $this->get('/ru/work/grantform')->assertOk()
        ->assertSeeText('Приложение для обработки заявок')
        ->assertSee('href="'.route('ru.home').'#work"', false)
        ->assertSee('class="studio-nav" data-studio-nav', false)
        ->assertSee('class="studio-footer"', false)
        ->assertSee('https://t.me/azimov_Yusuf')
        ->assertSee('/en/work/grantform')
        ->assertSee('/ru/work/gentree');
});

test('returns a not found page for an unknown project', function () {
    $this->get('/en/work/unknown-project')->assertNotFound();
});

test('skips hidden projects in detail pages and the sitemap', function () {
    foreach (['first-project' => true, 'hidden-project' => false, 'next-project' => true] as $slug => $active) {
        PortfolioEntry::create([
            'section' => PortfolioSection::Projects,
            'slug' => $slug,
            'is_active' => $active,
            'translations' => ['en' => ['name' => $slug]],
        ]);
    }

    $this->get('/en/work/hidden-project')->assertNotFound();
    $this->get('/en/work/first-project')->assertOk()->assertSee('/en/work/next-project')->assertDontSee('hidden-project');
    $this->get('/sitemap.xml')->assertOk()->assertSee('/en/work/next-project')->assertDontSee('hidden-project');
});
