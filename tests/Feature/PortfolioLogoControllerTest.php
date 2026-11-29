<?php

use App\Models\PortfolioProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('manages the logo shown in the portfolio header and footer', function () {
    $disk = Storage::fake('local');
    $profile = PortfolioProfile::create([
        'id' => PortfolioProfile::SINGLETON_ID,
        'details' => ['short' => 'PORTFOLIO.', 'about_photo_visible' => false],
    ]);
    $admin = User::factory()->create(['is_admin' => true]);
    $settings = route('portfolio-admin.profile.edit');
    $update = route('portfolio-admin.profile.logo.update');
    $destroy = route('portfolio-admin.profile.logo.destroy');
    $logoUrl = route('portfolio.logo.show');
    $defaultLogo = 'src="'.asset('softgroup-logo.png').'"';

    $this->get($logoUrl)->assertNotFound();
    $this->actingAs($admin)->get($settings)->assertOk()->assertSee('name="logo" type="file"', false);

    $this->post($update, ['_method' => 'PUT', 'logo' => UploadedFile::fake()->image('logo.png')])
        ->assertRedirect($settings);

    $original = $profile->refresh()->logoPath();
    $disk->assertExists($original);
    $this->get($settings)->assertOk()->assertSee('src="'.$logoUrl.'"', false);
    $this->get('/en')->assertOk()->assertSeeInOrder([
        '<header', 'src="'.$logoUrl.'"', '<footer', 'src="'.$logoUrl.'"',
    ], false);
    $image = $this->get($logoUrl)->assertOk()->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($image->headers->hasCacheControlDirective('no-store'))->toBeTrue();

    $this->post($update, ['_method' => 'PUT', 'logo' => UploadedFile::fake()->image('replacement.jpg')])
        ->assertRedirect($settings);

    $replacement = $profile->refresh()->logoPath();
    $disk->assertMissing($original);
    $disk->assertExists($replacement);
    $this->get($logoUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

    $this->delete($destroy)->assertRedirect($settings);

    $disk->assertMissing($replacement);
    expect($profile->refresh()->details)->toBe(['short' => 'PORTFOLIO.', 'about_photo_visible' => false]);
    $this->get($logoUrl)->assertNotFound();
    $this->get('/en')->assertOk()->assertDontSee($logoUrl)->assertSeeText('PORTFOLIO.')
        ->assertSeeInOrder(['<header', $defaultLogo, '<footer', $defaultLogo], false);
    $this->get($settings)->assertOk()->assertDontSee('src="'.$logoUrl.'"', false)
        ->assertSee('class="site-logo-preview" '.$defaultLogo, false);
});

test('rejects a non-image upload submitted as a logo', function () {
    $disk = Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    $settings = route('portfolio-admin.profile.edit');

    $this->actingAs($admin)->from($settings)->post(route('portfolio-admin.profile.logo.update'), [
        '_method' => 'PUT',
        'logo' => UploadedFile::fake()->createWithContent('logo.png', 'plain text'),
    ])->assertRedirect($settings)->assertSessionHasErrors('logo');

    expect($disk->allFiles())->toBeEmpty();
    $this->get(route('portfolio.logo.show'))->assertNotFound();
});

test('restricts logo updates and deletion to portfolio administrators', function () {
    $update = route('portfolio-admin.profile.logo.update');
    $destroy = route('portfolio-admin.profile.logo.destroy');

    $this->put($update)->assertRedirect(route('login'));
    $this->delete($destroy)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->put($update)->assertForbidden();
    $this->delete($destroy)->assertForbidden();
});
