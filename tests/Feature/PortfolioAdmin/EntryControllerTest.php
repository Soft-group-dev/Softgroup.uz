<?php

use App\Enums\PortfolioSection;
use App\Models\PortfolioEntry;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('redirects guests to the shared sign-in', function () {
    $this->get('/admin/projects')->assertRedirect(route('login'));
});

test('returns an administrator to a portfolio management page as a full browser visit after signing in', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $url = route('portfolio-admin.entries.index', ['section' => PortfolioSection::Skills, 'lang' => 'en']);

    $this->get($url)->assertRedirect(route('login'));
    $login = $this->get(route('login'))->inertiaPage();
    $inertia = ['X-Inertia' => 'true', 'X-Inertia-Version' => $login['version']];
    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'], $inertia)
        ->assertRedirect($url);

    $this->get($url, $inertia)->assertConflict()->assertHeader('X-Inertia-Location', $url);
    $this->get($url)->assertOk()->assertSee('href="'.route('dashboard').'"', false)->assertSeeText('Technologies');
});

test('forbids a signed-in user without the administrator role from saving entries', function () {
    $user = User::factory()->create();
    $dashboard = $this->actingAs($user)->get(route('dashboard'))->inertiaPage();

    $this->get('/admin/projects', ['X-Inertia' => 'true', 'X-Inertia-Version' => $dashboard['version']])->assertForbidden();
    $this->post('/admin/projects')->assertForbidden();

    $this->assertDatabaseMissing('portfolio_entries', ['section' => 'projects']);
});

test('edits the existing company services and updates their links on the public homepage', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $service = PortfolioEntry::query()->where('slug', 'softgroup-service-automation')->sole();
    $url = '/admin/services/'.$service->id;
    $anchor = 'service-'.$service->id;

    $this->get('/admin/services')->assertOk()->assertSeeText('Avtomatlashtirish va integratsiya');
    $this->put($url, [
        'position' => 5,
        'translations' => [
            'uz' => ['name' => 'Jarayon integratsiyasi'],
            'en' => ['name' => 'Workflow integration', 'text' => ['html' => '<p>Connect <strong>your systems</strong>.</p>']],
            'ru' => ['name' => 'Интеграция процессов'],
        ],
    ])->assertRedirect('/admin/services')->assertSessionHasNoErrors();

    $this->get('/en')->assertOk()
        ->assertSee('href="#'.$anchor.'"', false)
        ->assertSee('id="'.$anchor.'"', false)
        ->assertSeeText('Workflow integration')
        ->assertSee('<strong>your systems</strong>', false);

    $this->patch($url.'/visibility', ['is_active' => false])->assertRedirect('/admin/services');
    $this->get('/en')->assertOk()->assertDontSee($anchor)->assertDontSeeText('Workflow integration');
});

test('publishes an administrator’s project edits in all three languages', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);

    $payload = [
        'slug' => 'sample-project',
        'position' => 10,
        'translations' => [
            'uz' => ['name' => 'Namuna', 'about' => 'Loyihaning qisqa tavsifi', 'architecture' => "Birinchi\n\n Ikkinchi"],
            'en' => ['name' => 'Sample', 'about' => 'Short project description'],
            'ru' => ['name' => 'Пример'],
        ],
        'details' => ['stack' => "Laravel\nSQLite"],
    ];
    $this->post('/admin/projects', $payload)->assertRedirect('/admin/projects');
    $entry = PortfolioEntry::where('slug', 'sample-project')->firstOrFail();
    expect($entry->translations['uz']['architecture'])->toBe(['Birinchi', 'Ikkinchi']);
    $this->get('/admin/projects')->assertOk()->assertSee('/work/sample-project');
    $this->get('/admin/projects/'.$entry->id.'/edit')->assertOk()->assertSee('Loyihaning qisqa tavsifi');

    $payload['translations']['ru']['name'] = 'Новый пример';
    $payload['translations']['en']['about'] = 'Updated project description';
    $this->put('/admin/projects/'.$entry->id, $payload)->assertRedirect('/admin/projects');

    $this->get('/')->assertOk()->assertSee('data-project-card', false)->assertSeeText('Loyihaning qisqa tavsifi')->assertSeeText('SQLite');
    $this->get('/work/sample-project')->assertOk()->assertSeeText('Namuna')->assertSeeText('Loyihaning qisqa tavsifi')->assertSeeText('SQLite');
    $this->get('/en')->assertOk()->assertSeeText('Updated project description');
    $this->get('/en/work/sample-project')->assertOk()->assertSeeText('Sample')->assertSeeText('Updated project description');
    $this->get('/ru/work/sample-project')->assertOk()->assertSeeText('Новый пример');

    $this->delete('/admin/projects/'.$entry->id)->assertRedirect('/admin/projects');
    $this->assertModelMissing($entry);
    $this->get('/work/sample-project')->assertNotFound();
});

test('generates unique project URLs from the title and keeps saved URLs during edits', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $data = [
        'position' => 10,
        'translations' => [
            'uz' => ['name' => 'O‘zbekcha yangi loyiha!'],
            'en' => ['name' => 'New project'],
            'ru' => ['name' => 'Новый проект'],
        ],
    ];

    $this->post('/admin/projects', $data)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();
    $this->post('/admin/projects', $data)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();
    $entry = PortfolioEntry::where('slug', 'ozbekcha-yangi-loyiha')->sole();
    $this->get('/work/ozbekcha-yangi-loyiha-2')->assertOk();

    $data['translations']['uz']['name'] = 'O‘zgartirilgan nom';
    $this->put('/admin/projects/'.$entry->getKey(), $data)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();
    $this->get('/work/ozbekcha-yangi-loyiha')->assertOk()->assertSeeText('O‘zgartirilgan nom');
});

test('publishes and removes skill groups managed by an administrator', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);

    $this->get('/admin/skills/create')->assertOk()
        ->assertSee('name="translations[uz][established]"', false)
        ->assertSee('name="translations[uz][learning]"', false);

    $payload = [
        'position' => 10,
        'translations' => [
            'uz' => ['name' => 'Dasturlash', 'established' => "PHP\nLaravel", 'learning' => 'Rust'],
            'en' => ['name' => 'Programming'],
            'ru' => ['name' => 'Программирование'],
        ],
    ];

    $this->post('/admin/skills', $payload)->assertRedirect('/admin/skills');

    $skill = PortfolioEntry::where('section', PortfolioSection::Skills)->sole();
    $anchor = 'skill-'.$skill->getKey();

    $this->get('/admin/skills')->assertOk()->assertSeeText('Dasturlash')->assertSee('#'.$anchor);
    $this->get('/admin/skills/'.$skill->getKey().'/edit')->assertOk()->assertSeeText('Rust');
    $this->get('/')->assertOk()->assertSee('id="'.$anchor.'"', false)->assertSeeText('Laravel')->assertSeeText('Rust');

    $payload['translations']['uz']['learning'] = 'Elixir';
    $this->put('/admin/skills/'.$skill->getKey(), $payload)->assertRedirect('/admin/skills');

    $this->get('/')->assertOk()->assertSeeText('Elixir')->assertDontSeeText('Rust');
    $this->get('/en')->assertOk()->assertSeeText('Programming');
    $this->get('/ru')->assertOk()->assertSeeText('Программирование');

    $this->delete('/admin/skills/'.$skill->getKey())->assertRedirect('/admin/skills');

    $this->assertModelMissing($skill);
    $this->get('/')->assertOk()->assertDontSee($anchor)->assertDontSeeText('Elixir');
});

test('publishes formatted project text and renders its details in one panel', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));

    $this->post('/admin/projects', [
        'slug' => 'formatted-project',
        'position' => 10,
        'translations' => [
            'uz' => [
                'name' => 'Formatted project',
                'about' => ['html' => '<p>Family &amp; <strong>history</strong></p>'],
                'problem' => ['html' => '<p style="color:red">Safe text</p><script>unsafe content</script>'],
                'solution' => ['html' => '<ul><li><em>Search</em></li></ul>'],
                'architecture' => "First\nSecond",
                'docs' => ['html' => '<h3>Getting started</h3><ol><li><strong>Open the app</strong></li></ol>'],
            ],
            'en' => ['name' => 'English project'],
            'ru' => ['name' => 'Русский проект'],
        ],
        'details' => ['stack' => 'Laravel'],
    ])->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

    $project = PortfolioEntry::where('slug', 'formatted-project')->firstOrFail();
    expect($project->translations['uz']['problem'])->toBe(['html' => '<p>Safe text</p>']);
    $this->get('/admin/projects/'.$project->getKey().'/edit')->assertOk()
        ->assertSee('name="translations[uz][about][html]"', false)
        ->assertSee('name="translations[uz][docs][html]"', false)
        ->assertSee('data-ckeditor="rich"', false);
    $this->get('/work/formatted-project')->assertOk()
        ->assertSee('content="Family &amp; history"', false)
        ->assertSee('<strong>history</strong>', false)
        ->assertSee('role="tablist"', false)
        ->assertSee('aria-controls="project-architecture"', false)
        ->assertSee('aria-controls="project-docs"', false)
        ->assertSeeInOrder(['studio-project-details studio-glass', 'project-stack', 'project-problem', 'project-solution', 'project-architecture'], false)
        ->assertSee('<ol><li><strong>Open the app</strong></li></ol>', false)
        ->assertDontSee('studio-project-download', false)
        ->assertSee('<em>Search</em>', false)
        ->assertDontSee('unsafe content')
        ->assertDontSee('style="color:red"', false);
});

test('controls the visibility of each project detail without discarding its content', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $payload = [
        'slug' => 'section-visibility',
        'position' => 10,
        'translations' => [
            'uz' => ['name' => 'Loyiha', 'problem' => 'Retained problem', 'docs' => 'Private instructions'],
            'en' => ['name' => 'Project'],
            'ru' => ['name' => 'Проект'],
        ],
        'details' => ['stack' => 'Section stack', 'github' => 'https://example.test/source'],
        'section_visibility' => ['problem' => '0', 'links' => '0', 'docs' => '0'],
    ];
    $this->post('/admin/projects', $payload)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();

    $project = PortfolioEntry::where('slug', 'section-visibility')->firstOrFail();
    $edit = '/admin/projects/'.$project->getKey();
    $public = '/work/section-visibility';
    $form = $this->get($edit.'/edit')->assertOk();
    foreach (PortfolioEntry::PROJECT_SECTIONS as $block) {
        $form->assertSee('name="section_visibility['.$block.']"', false);
    }
    $this->get($public)->assertOk()->assertSee('id="project-stack"', false)
        ->assertDontSee('Retained problem')->assertDontSee('id="project-links"', false)
        ->assertDontSee('Private instructions')->assertDontSee('id="project-docs"', false);
    $this->get('/')->assertOk()->assertDontSee('https://example.test/source');

    $payload['section_visibility'] = ['stack' => '0'];
    $this->put($edit, $payload)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();
    $this->get($public)->assertOk()->assertDontSee('studio-project-details', false);
    expect($project->refresh()->translations['uz']['problem'])->toBe('Retained problem');

    $payload['section_visibility'] = ['problem' => '1'];
    $this->put($edit, $payload)->assertRedirect('/admin/projects')->assertSessionHasNoErrors();
    $this->get($public)->assertOk()->assertSee('Retained problem')->assertDontSee('id="project-stack"', false);
});

test('administrators control public visibility in every entry section', function (PortfolioSection $section) {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);

    $index = '/admin/'.$section->value;
    $name = 'Sinov yozuvi';
    $payload = [
        'position' => 10,
        'is_active' => '0',
        'translations' => ['uz' => ['name' => $name], 'en' => ['name' => 'Test entry'], 'ru' => ['name' => 'Тестовая запись']],
    ];
    if ($section === PortfolioSection::Projects) {
        $payload['slug'] = 'test-entry';
    }

    $this->get($index.'/create')->assertOk()->assertSee('role="switch"', false);
    $this->post($index, $payload)->assertRedirect($index);

    $entry = PortfolioEntry::query()->where('section', $section)->where('translations->uz->name', $name)->sole();
    $editUrl = $index.'/'.$entry->getKey();
    $visibilityUrl = $editUrl.'/visibility';
    expect($entry->is_active)->toBeFalse();
    $this->get($index)->assertOk()->assertSeeText($name)->assertSee($visibilityUrl);
    $this->get('/')->assertOk()->assertDontSeeText($name);

    $this->patch($visibilityUrl, ['is_active' => '1'])->assertRedirect($index);

    expect($entry->refresh()->is_active)->toBeTrue();
    $this->get('/')->assertOk()->assertSeeText($name);
    $this->get($editUrl.'/edit')->assertOk()->assertSee('role="switch"', false);

    $this->put($editUrl, $payload)->assertRedirect($index);

    expect($entry->refresh()->is_active)->toBeFalse();
    $this->get('/')->assertOk()->assertDontSeeText($name);
})->with(PortfolioSection::cases());

test('requires the three project titles and rejects unsafe gallery URLs', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post('/admin/projects?lang=en', [
        'slug' => 'sample-project',
        'position' => 10,
        'translations' => ['uz' => ['name' => 'Namuna']],
        'details' => ['images' => 'ftp://example.test/image.png'],
    ])->assertSessionHasErrors(['translations.en.name', 'translations.ru.name', 'details.images.0']);

    $this->assertDatabaseMissing('portfolio_entries', ['section' => 'projects']);
});

test('publishes project links and galleries and removes uploaded images on edit and delete', function () {
    $disk = Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    $cover = 'https://images.example.test/cover.png';
    $payload = [
        'slug' => 'gallery-project',
        'position' => 10,
        'translations' => ['uz' => ['name' => 'Galereya'], 'en' => ['name' => 'Gallery'], 'ru' => ['name' => 'Галерея']],
        'details' => [
            'github' => 'https://git.example.test/gallery',
            'live' => 'gallery.example.test',
            'images' => $cover,
        ],
    ];

    $this->actingAs($admin)->get('/admin/projects/create')->assertOk()
        ->assertSeeInOrder(['id="project-import"', 'id="project-applications-title"', '<details', 'id="project-visibility-title"'], false)
        ->assertSee('download="project.txt"', false)
        ->assertSee('id="translation-review"  hidden', false)
        ->assertSee('type="file" name="image_uploads[]" multiple', false)
        ->assertDontSee('name="details[images]"', false);

    $this->post('/admin/projects', $payload + [
        'image_uploads' => [
            UploadedFile::fake()->createWithContent('first.gif', $gif),
            UploadedFile::fake()->createWithContent('second.gif', $gif),
        ],
    ])->assertRedirect('/admin/projects');

    $entry = PortfolioEntry::where('slug', 'gallery-project')->firstOrFail();
    [$first, $second] = $entry->details['image_paths'];
    $disk->assertExists([$first, $second]);
    $editUrl = '/admin/projects/'.$entry->id.'/edit';
    $imageUrl = '/admin/projects/'.$entry->id.'/images';
    $this->get($editUrl)->assertOk()
        ->assertSee($imageUrl)
        ->assertSee('name="image" value="'.$cover.'"', false)
        ->assertDontSee('name="details[images]"', false);
    $this->get('/en')->assertOk()
        ->assertSee('data-gallery-track', false)
        ->assertSeeInOrder(['/storage/'.$first, '/storage/'.$second, $cover])
        ->assertSee('href="https://git.example.test/gallery"', false)
        ->assertSee('href="https://gallery.example.test"', false);
    $this->get('/en/work/gallery-project')->assertOk()->assertSee('data-gallery-track', false);

    $this->delete($imageUrl, ['image' => $first])->assertRedirect($editUrl);

    $disk->assertMissing($first);
    $disk->assertExists($second);
    $this->get('/en')->assertOk()->assertSee($cover)->assertSee('data-gallery-track', false);

    $this->delete($imageUrl, ['image' => $cover])->assertRedirect($editUrl);
    $this->get('/en')->assertOk()
        ->assertSee('/storage/'.$second)->assertDontSee($cover)->assertDontSee('data-gallery-track', false)
        ->assertSee('href="https://git.example.test/gallery"', false);

    $this->delete('/admin/projects/'.$entry->id)->assertRedirect('/admin/projects');

    $disk->assertMissing($second);
    $this->assertModelMissing($entry);
});

test('rejects a non-image upload without saving the project', function () {
    $disk = Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post('/admin/projects', [
        'slug' => 'invalid-image',
        'position' => 10,
        'translations' => ['uz' => ['name' => 'Loyiha'], 'en' => ['name' => 'Project'], 'ru' => ['name' => 'Проект']],
        'image_uploads' => [UploadedFile::fake()->createWithContent('fake.png', 'not an image')],
    ])->assertSessionHasErrors('image_uploads.0');

    expect($disk->allFiles())->toBeEmpty();
    $this->assertDatabaseMissing('portfolio_entries', ['section' => 'projects']);
});

test('rejects a record belonging to a different portfolio section', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $entry = PortfolioEntry::create([
        'section' => 'principles',
        'translations' => ['uz' => ['name' => 'Maqsad']],
    ]);

    $this->actingAs($admin)->delete('/admin/skills/'.$entry->id)->assertNotFound();
    $this->patch('/admin/skills/'.$entry->id.'/visibility', ['is_active' => '0'])->assertNotFound();
    $this->delete('/admin/projects/'.$entry->id.'/images', ['image' => 'portfolio/projects/image.png'])->assertNotFound();

    $this->assertModelExists($entry);
});
