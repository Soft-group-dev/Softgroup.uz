<?php

use App\Models\PortfolioEntry;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('publishes desktop and mobile applications and replaces and deletes their files', function () {
    $private = Storage::fake('local');
    $public = Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $archive = "PK\x05\x06".str_repeat("\x00", 18);
    $data = [
        'slug' => 'sample-app',
        'position' => 10,
        'translations' => [
            'uz' => ['name' => 'Namuna'],
            'en' => ['name' => 'Sample'],
            'ru' => ['name' => 'Пример'],
        ],
    ];
    $mobileUrl = 'https://apps.example.test/mobile';
    $desktopDownload = '/work/sample-app/download/desktop';
    $mobileDownload = '/work/sample-app/download/mobile';

    $this->actingAs($admin)->get('/admin/projects/create')->assertOk()
        ->assertSee('name="application_files[desktop]"', false)
        ->assertSee('name="application_urls[mobile]"', false);
    $this->post('/admin/projects', $data + [
        'application_files' => [
            'desktop' => UploadedFile::fake()->createWithContent('desktop.zip', $archive),
            'mobile' => UploadedFile::fake()->createWithContent('mobile.apk', $archive),
        ],
        'application_urls' => ['mobile' => $mobileUrl],
    ])->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

    $entry = PortfolioEntry::where('slug', 'sample-app')->sole();
    $edit = '/admin/projects/'.$entry->getKey();
    $desktop = $entry->details['application_desktop_path'];
    $mobile = $entry->details['application_mobile_path'];
    $private->assertExists([$desktop, $mobile]);
    $public->assertMissing([$desktop, $mobile]);
    $this->get($edit.'/edit')->assertOk()->assertSeeText('desktop.zip')->assertSeeText('mobile.apk');
    auth()->logout();

    $this->get('/en/work/sample-app')->assertOk()
        ->assertSee('id="project-downloads"', false)
        ->assertSeeInOrder(['studio-project-download', 'href="#project-downloads"'], false)
        ->assertSee($desktopDownload)->assertSee($mobileDownload)->assertSee($mobileUrl);
    $response = $this->get($desktopDownload)->assertOk()->assertDownload('sample-app-desktop.zip')
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->streamedContent())->toBe($archive);
    $this->get($mobileDownload)->assertDownload('sample-app-mobile.apk');
    $this->get('/work/sample-app/download/unknown')->assertNotFound();

    $this->actingAs($admin)->put($edit, $data + [
        'application_files' => ['desktop' => UploadedFile::fake()->createWithContent('replacement.zip', $archive)],
        'remove_application_files' => ['mobile' => '1'],
        'section_visibility' => ['downloads' => '0'],
    ])->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

    $replacement = $entry->refresh()->details['application_desktop_path'];
    $private->assertMissing([$desktop, $mobile]);
    $private->assertExists($replacement);
    $this->get('/work/sample-app')->assertOk()->assertDontSee('id="project-downloads"', false)
        ->assertDontSee('studio-project-download', false)->assertDontSee($mobileUrl);
    $this->get($desktopDownload)->assertNotFound();

    $this->put($edit, $data + [
        'section_visibility' => ['downloads' => '1'],
    ])->assertRedirect('/admin/projects')->assertSessionHasNoErrors();
    $this->get('/work/sample-app')->assertOk()->assertSee($mobileUrl)->assertDontSee($mobileDownload);
    $this->get($mobileDownload)->assertNotFound();
    $this->get($desktopDownload)->assertDownload('sample-app-desktop.zip');

    $this->put($edit, $data + ['application_urls' => ['mobile' => null]])
        ->assertRedirect('/admin/projects')->assertSessionHasNoErrors();
    $this->get('/work/sample-app')->assertOk()->assertDontSee($mobileUrl)
        ->assertSeeInOrder(['studio-project-download', 'href="'.url($desktopDownload).'"'], false);

    $this->patch($edit.'/visibility', ['is_active' => '0'])->assertRedirect('/admin/projects');
    $this->get($desktopDownload)->assertNotFound();
    $this->delete($edit)->assertRedirect('/admin/projects');
    $private->assertMissing($replacement);
});

test('rejects unsafe application input and limits project uploads to administrators', function () {
    $private = Storage::fake('local');
    $route = '/admin/projects';
    $data = [
        'slug' => 'invalid-app',
        'position' => 10,
        'translations' => [
            'uz' => ['name' => 'Namuna'],
            'en' => ['name' => 'Sample'],
            'ru' => ['name' => 'Пример'],
        ],
    ];
    $text = UploadedFile::fake()->createWithContent('plain.txt', 'This is a plain text file.');
    $renamed = new UploadedFile($text->getPathname(), 'renamed.apk', 'application/vnd.android.package-archive', test: true);

    $this->post($route, $data)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post($route, $data)->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->post($route, $data + [
        'application_files' => [
            'desktop' => UploadedFile::fake()->create('mobile.apk'),
            'mobile' => $renamed,
        ],
        'application_urls' => ['mobile' => 'javascript:void(0)', 'other' => 'https://apps.example.test/other'],
    ])->assertSessionHasErrors(['application_files.desktop', 'application_files.mobile', 'application_urls', 'application_urls.mobile']);

    expect($private->allFiles())->toBeEmpty();
    $this->assertDatabaseMissing('portfolio_entries', ['section' => 'projects']);
});
