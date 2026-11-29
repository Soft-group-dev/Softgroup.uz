<?php

namespace App\Http\Controllers\PortfolioAdmin;

use App\Enums\PortfolioHomeSection;
use App\Enums\PortfolioLocale;
use App\Enums\PortfolioSection;
use App\Enums\ProjectApplicationPlatform;
use App\Http\Requests\PortfolioAdmin\SaveEntryRequest;
use App\Models\PortfolioEntry;
use App\Models\PortfolioProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class EntryController
{
    public function index(PortfolioSection $section): View
    {
        return view('portfolio-admin.entries', [
            'section' => $section,
            'showPublicSkillLink' => $section === PortfolioSection::Skills
                && PortfolioProfile::findOrNew(PortfolioProfile::SINGLETON_ID)->sectionVisible(PortfolioHomeSection::Expertise),
            'entries' => PortfolioEntry::query()->current()->where('section', $section)->ordered()->simplePaginate(25),
        ]);
    }

    public function create(PortfolioSection $section): View
    {
        return $this->form($section, new PortfolioEntry([
            'position' => (int) PortfolioEntry::query()->current()->where('section', $section)->max('position') + 10,
        ]));
    }

    public function store(SaveEntryRequest $request, PortfolioSection $section): RedirectResponse
    {
        $this->save($request, new PortfolioEntry(['section' => $section]));

        return $this->indexRedirect($section, __('admin.saved'));
    }

    public function edit(PortfolioSection $section, PortfolioEntry $entry): View
    {
        abort_unless($section === $entry->section && ! isset($entry->details['archived_from_portfolio']), 404);

        return $this->form($section, $entry);
    }

    public function update(SaveEntryRequest $request, PortfolioSection $section, PortfolioEntry $entry): RedirectResponse
    {
        abort_unless($section === $entry->section && ! isset($entry->details['archived_from_portfolio']), 404);

        $this->save($request, $entry);

        return $this->indexRedirect($section, __('admin.saved'));
    }

    public function updateVisibility(Request $request, PortfolioSection $section, PortfolioEntry $entry): RedirectResponse
    {
        abort_unless($section === $entry->section && ! isset($entry->details['archived_from_portfolio']), 404);

        $entry->update($request->validate(['is_active' => ['required', 'boolean']], attributes: ['is_active' => __('admin.visibility')]));

        return $this->indexRedirect($section, __('admin.saved'), $request->integer('page', 1));
    }

    public function destroyImage(Request $request, PortfolioEntry $entry): RedirectResponse
    {
        abort_unless($entry->section === PortfolioSection::Projects, 404);

        $reference = $request->validate(['image' => ['required', 'string', 'max:2048']], attributes: ['image' => __('admin.remove_image')])['image'];

        $removed = DB::transaction(function () use ($entry, $reference): array {
            $project = PortfolioEntry::query()->lockForUpdate()->findOrFail($entry->id);

            return $this->saveGallery($project, [], [], [$reference]);
        }, 3);

        Storage::disk('public')->delete($removed);

        return to_route('portfolio-admin.entries.edit', ['section' => PortfolioSection::Projects, 'entry' => $entry])
            ->with('status', __('admin.image_deleted'));
    }

    public function destroy(PortfolioSection $section, PortfolioEntry $entry): RedirectResponse
    {
        abort_unless($section === $entry->section && ! isset($entry->details['archived_from_portfolio']), 404);

        $paths = DB::transaction(function () use ($entry): array {
            $entry = PortfolioEntry::query()->lockForUpdate()->findOrFail($entry->id);
            $applications = array_filter(array_map(
                fn (ProjectApplicationPlatform $platform) => $entry->application($platform)['path'],
                ProjectApplicationPlatform::cases(),
            ));
            $entry->delete();

            return ['images' => $entry->imagePaths(), 'applications' => $applications];
        }, 3);

        Storage::disk('public')->delete($paths['images']);
        Storage::disk('local')->delete($paths['applications']);

        return $this->indexRedirect($section, __('admin.deleted'));
    }

    private function save(SaveEntryRequest $request, PortfolioEntry $entry): void
    {
        $attributes = $request->safe()->only(['slug', 'position', 'is_active', 'translations', 'details']) + ['details' => []];

        if ($entry->section !== PortfolioSection::Projects) {
            $entry->fill($attributes)->save();

            return;
        }

        /** @var list<UploadedFile> $images */
        $images = $request->validated('image_uploads', []);
        /** @var list<string> $requestedRemovals */
        $requestedRemovals = $request->validated('remove_images', []);
        /** @var array<string, UploadedFile|null> $applicationFiles */
        $applicationFiles = $request->validated('application_files', []);
        /** @var array<string, string|null> $applicationUrls */
        $applicationUrls = $request->validated('application_urls', []);
        /** @var array<string, bool|int|string> $applicationRemovals */
        $applicationRemovals = $request->validated('remove_application_files', []);
        $sectionVisibility = array_map(static fn ($visible): bool => (bool) $visible, $request->validated('section_visibility', []));

        $disk = Storage::disk('public');
        $applicationDisk = Storage::disk('local');
        $entryId = $entry->exists ? $entry->id : null;
        $uploads = [];
        $applicationUploads = [];
        try {
            foreach ($images as $image) {
                $path = $image->store('portfolio/projects', 'public');
                if ($path === false) {
                    throw ValidationException::withMessages([
                        'image_uploads' => __('validation.uploaded', ['attribute' => __('admin.field.image_uploads')]),
                    ]);
                }
                $uploads[] = $path;
            }

            foreach ($applicationFiles as $key => $file) {
                if ($file === null) {
                    continue;
                }
                $extension = strtolower($file->getClientOriginalExtension());
                $path = $file->storeAs('portfolio/applications', Str::uuid().'.'.$extension, 'local');
                if ($path === false) {
                    $platform = ProjectApplicationPlatform::from($key);
                    throw ValidationException::withMessages([
                        'application_files.'.$key => __('validation.uploaded', ['attribute' => $platform->label()]),
                    ]);
                }
                $applicationUploads[$key] = ['path' => $path, 'name' => Str::limit($file->getClientOriginalName(), 180)];
            }

            $removed = DB::transaction(function () use (
                $entryId, $attributes, $uploads, $requestedRemovals, $sectionVisibility, $applicationUploads, $applicationUrls, $applicationRemovals
            ): array {
                $project = $entryId === null
                    ? new PortfolioEntry(['section' => PortfolioSection::Projects])
                    : PortfolioEntry::query()->lockForUpdate()->findOrFail($entryId);

                $attributes['slug'] ??= $project->slug ?? $this->projectSlug($attributes['translations']);

                $visibility = array_replace($project->projectSectionVisibility(), $sectionVisibility);
                if ($visibility !== []) {
                    $attributes['details']['section_visibility'] = $visibility;
                }

                [$applicationDetails, $removedApplications] = $this->updateApplications($project, $applicationUploads, $applicationUrls, $applicationRemovals);
                $attributes['details'] += $applicationDetails;

                return [
                    'images' => $this->saveGallery($project, $attributes, $uploads, $requestedRemovals),
                    'applications' => $removedApplications,
                ];
            }, 3);
        } catch (Throwable $exception) {
            $disk->delete($uploads);
            $applicationDisk->delete(array_column($applicationUploads, 'path'));

            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'slug' => __('validation.unique', ['attribute' => __('admin.field.slug')]),
                ]);
            }

            throw $exception;
        }

        $disk->delete($removed['images']);
        $applicationDisk->delete($removed['applications']);
    }

    /** @param array<string, array<string, mixed>> $translations */
    private function projectSlug(array $translations): string
    {
        $base = 'project';
        foreach (PortfolioLocale::cases() as $locale) {
            $title = $translations[$locale->value]['name'] ?? '';
            $candidate = is_string($title) ? rtrim(substr(Str::slug($title), 0, 100), '-') : '';
            if ($candidate !== '') {
                $base = $candidate;
                break;
            }
        }

        $slug = $base;
        for ($suffix = 2; PortfolioEntry::query()->where('slug', $slug)->exists(); $suffix++) {
            $ending = '-'.$suffix;
            $slug = rtrim(substr($base, 0, 100 - strlen($ending)), '-').$ending;
        }

        return $slug;
    }

    /**
     * @param  array<string, array{path: string, name: string}>  $uploads
     * @param  array<string, string|null>  $urls
     * @param  array<string, bool|int|string>  $removals
     * @return array{array<string, string>, list<string>}
     */
    private function updateApplications(PortfolioEntry $project, array $uploads, array $urls, array $removals): array
    {
        $details = [];
        $removed = [];

        foreach (ProjectApplicationPlatform::cases() as $platform) {
            $key = $platform->value;
            $application = $project->application($platform);
            if (isset($uploads[$key]) || ($removals[$key] ?? false)) {
                if ($application['path'] !== null) {
                    $removed[] = $application['path'];
                }
                $application['path'] = $uploads[$key]['path'] ?? null;
                $application['name'] = $uploads[$key]['name'] ?? null;
            }
            if (array_key_exists($key, $urls)) {
                $application['url'] = $urls[$key];
            }
            foreach ($application as $field => $value) {
                if ($value !== null) {
                    $details[$platform->detailKey($field)] = $value;
                }
            }
        }

        return [$details, $removed];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $uploads
     * @param  list<string>  $references
     * @return array<int, string>
     */
    private function saveGallery(PortfolioEntry $project, array $attributes, array $uploads, array $references): array
    {
        $paths = $project->imagePaths();
        $removed = array_intersect($paths, $references);
        $details = ($attributes['details'] ?? $project->details) + ['images' => $project->imageUrls()];
        $details['images'] = array_values(array_diff((array) $details['images'], $references));
        $details['image_paths'] = [...array_diff($paths, $removed), ...$uploads];
        $project->fill(array_replace($attributes, ['details' => $details]))->save();

        return $removed;
    }

    private function form(PortfolioSection $section, PortfolioEntry $entry): View
    {
        return view('portfolio-admin.entry', compact('section', 'entry'));
    }

    private function indexRedirect(PortfolioSection $section, string $message, int $page = 1): RedirectResponse
    {
        return to_route('portfolio-admin.entries.index', ['section' => $section, 'page' => $page > 1 ? $page : null])
            ->with('status', $message);
    }
}
