<?php

use App\Models\PortfolioProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('manages a single downloadable resume file', function () {
    $disk = Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    $editUrl = route('portfolio-admin.resume.edit');
    $downloadUrl = route('portfolio.resume.download');
    $original = "%PDF-1.4\nOriginal resume\n%%EOF";
    $replacement = "%PDF-1.4\nUpdated resume\n%%EOF";

    $this->get($downloadUrl)->assertNotFound();
    $this->actingAs($admin)->get($editUrl)->assertOk()->assertSee('name="resume" type="file"', false);

    $this->post($editUrl, ['_method' => 'PUT', 'resume' => UploadedFile::fake()->createWithContent('original.pdf', $original)])
        ->assertRedirect($editUrl);

    $profile = PortfolioProfile::findOrFail(PortfolioProfile::SINGLETON_ID);
    $originalPath = $profile->resumePath();
    $disk->assertExists($originalPath);
    $this->get('/')->assertOk()
        ->assertSeeInOrder(['id="home"', 'href="'.$downloadUrl.'" download', 'Kompaniya profilini yuklab olish', 'id="about"'], false);
    $this->get('/en')->assertOk()->assertSeeText('Download company profile');
    $this->get('/ru')->assertOk()->assertSeeText('Скачать профиль компании');
    $this->get($downloadUrl)->assertDownload('resume.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->post($editUrl, ['_method' => 'PUT', 'resume' => UploadedFile::fake()->createWithContent('updated.pdf', $replacement)])
        ->assertRedirect($editUrl);

    $updatedPath = $profile->refresh()->resumePath();
    $disk->assertMissing($originalPath);
    $disk->assertExists($updatedPath);
    expect($this->get($downloadUrl)->assertDownload('resume.pdf')->streamedContent())->toBe($replacement);

    $this->delete($editUrl)->assertRedirect($editUrl);

    $disk->assertMissing($updatedPath);
    $this->get($downloadUrl)->assertNotFound();
    $this->get('/')->assertOk()->assertDontSee($downloadUrl)->assertDontSeeText('Kompaniya profilini yuklab olish');
});

test('rejects an unsupported resume upload', function () {
    $disk = Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    $editUrl = route('portfolio-admin.resume.edit');

    $this->actingAs($admin)->from($editUrl)->post($editUrl, [
        '_method' => 'PUT',
        'resume' => UploadedFile::fake()->createWithContent('resume.html', '<p>Resume</p>'),
    ])->assertRedirect($editUrl)->assertSessionHasErrors('resume');

    expect($disk->allFiles())->toBeEmpty();
    $this->get(route('portfolio.resume.download'))->assertNotFound();
});

test('hides the public resume without removing the administrator download', function () {
    $disk = Storage::fake('local');
    $path = 'portfolio/resumes/current.pdf';
    $disk->put($path, "%PDF-1.4\nResume\n%%EOF");
    PortfolioProfile::create(['id' => PortfolioProfile::SINGLETON_ID, 'details' => ['resume_path' => $path]]);
    $editUrl = route('portfolio-admin.resume.edit');
    $visibilityUrl = route('portfolio-admin.resume.visibility.update');
    $publicUrl = route('portfolio.resume.download');
    $adminUrl = route('portfolio-admin.resume.download');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->get('/en')->assertOk()->assertSee('href="'.$publicUrl.'" download', false);
    $this->actingAs($admin)->get($editUrl)->assertOk()
        ->assertSee('role="switch"', false)->assertSee($visibilityUrl);

    $this->post($visibilityUrl, ['_method' => 'PATCH', 'visible' => '0'])->assertRedirect($editUrl);

    $this->get('/en')->assertOk()->assertDontSee($publicUrl);
    $this->get($publicUrl)->assertNotFound();
    $this->get($editUrl)->assertOk()->assertSee('href="'.$adminUrl.'"', false);
    $this->get($adminUrl)->assertDownload('resume.pdf');
    $disk->assertExists($path);

    $this->post($visibilityUrl, ['_method' => 'PATCH', 'visible' => '1'])->assertRedirect($editUrl);

    $this->get('/en')->assertOk()->assertSee('href="'.$publicUrl.'" download', false);
    $this->get($publicUrl)->assertDownload('resume.pdf');
});

test('applies resume visibility to an existing external resume link', function () {
    $link = 'https://example.test/resume.pdf';
    PortfolioProfile::create(['id' => PortfolioProfile::SINGLETON_ID, 'details' => ['resume' => $link]]);
    $editUrl = route('portfolio-admin.resume.edit');
    $visibilityUrl = route('portfolio-admin.resume.visibility.update');

    $this->get('/en')->assertOk()->assertSee($link);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch($visibilityUrl, ['visible' => '0'])->assertRedirect($editUrl);

    $this->get('/en')->assertOk()->assertDontSee($link);
    $this->get($editUrl)->assertOk()->assertSee($link);
});

test('forbids members from changing the resume', function () {
    $member = User::factory()->create();
    $editUrl = route('portfolio-admin.resume.edit');
    $this->actingAs($member);

    $this->get($editUrl)->assertForbidden();
    $this->put($editUrl)->assertForbidden();
    $this->delete($editUrl)->assertForbidden();
    $this->patch(route('portfolio-admin.resume.visibility.update'), ['visible' => '0'])->assertForbidden();
    $this->get(route('portfolio-admin.resume.download'))->assertForbidden();
});
