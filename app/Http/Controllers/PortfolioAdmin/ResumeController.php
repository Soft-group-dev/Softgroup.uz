<?php

namespace App\Http\Controllers\PortfolioAdmin;

use App\Models\PortfolioProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ResumeController
{
    public function edit(): View
    {
        $profile = PortfolioProfile::findOrNew(PortfolioProfile::SINGLETON_ID);

        return view('portfolio-admin.resume', [
            'resumeUrl' => $profile->resumePath() !== null ? route('portfolio-admin.resume.download') : $profile->resumeUrl(),
            'resumeVisible' => $profile->resumeVisible(),
        ]);
    }

    public function downloadPublic(): StreamedResponse
    {
        $profile = PortfolioProfile::findOrFail(PortfolioProfile::SINGLETON_ID);
        abort_unless($profile->resumeVisible(), 404);

        return $this->downloadFile($profile);
    }

    public function download(): StreamedResponse
    {
        return $this->downloadFile(PortfolioProfile::findOrFail(PortfolioProfile::SINGLETON_ID));
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var UploadedFile $file */
        $file = $request->validate([
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'extensions:pdf,doc,docx', 'max:10240'],
        ], attributes: ['resume' => __('admin.resume_file')])['resume'];

        $disk = Storage::disk('local');
        $path = $file->store('portfolio/resumes', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['resume' => __('validation.uploaded', ['attribute' => __('admin.resume_file')])]);
        }

        try {
            PortfolioProfile::firstOrCreate(['id' => PortfolioProfile::SINGLETON_ID]);
            $previous = $this->replaceResume($path);
        } catch (Throwable $error) {
            $disk->delete($path);

            throw $error;
        }

        if ($previous !== null) {
            $disk->delete($previous);
        }

        return to_route('portfolio-admin.resume.edit')->with('status', __('admin.saved'));
    }

    public function updateVisibility(Request $request): RedirectResponse
    {
        $request->validate(['visible' => ['required', 'boolean']], attributes: ['visible' => __('admin.visibility')]);
        $profile = PortfolioProfile::firstOrCreate(['id' => PortfolioProfile::SINGLETON_ID]);
        $visible = $request->boolean('visible');

        DB::transaction(function () use ($profile, $visible): void {
            $lockedProfile = PortfolioProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $lockedProfile->update(['details' => array_replace($lockedProfile->details, ['resume_visible' => $visible])]);
        }, 3);

        return to_route('portfolio-admin.resume.edit')->with('status', __('admin.saved'));
    }

    public function destroy(): RedirectResponse
    {
        $previous = $this->replaceResume(null);
        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }

        return to_route('portfolio-admin.resume.edit')->with('status', __('admin.deleted'));
    }

    private function downloadFile(PortfolioProfile $profile): StreamedResponse
    {
        $path = $profile->resumePath();
        $disk = Storage::disk('local');

        abort_unless($path !== null && $disk->exists($path), 404);

        return $disk->download($path, 'resume.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function replaceResume(?string $path): ?string
    {
        return DB::transaction(function () use ($path): ?string {
            $profile = PortfolioProfile::query()->lockForUpdate()->find(PortfolioProfile::SINGLETON_ID);
            if ($profile === null) {
                return null;
            }

            $previous = $profile->resumePath();
            $details = Arr::except($profile->details, ['resume', 'resume_path']);
            if ($path !== null) {
                $details['resume_path'] = $path;
            }
            $profile->update(['details' => $details]);

            return $previous;
        }, 3);
    }
}
